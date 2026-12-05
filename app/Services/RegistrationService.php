<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\CompetitionEntry;
use App\Models\Event;
use App\Models\OrderStatusHistory;
use App\Models\RegistrationOrder;
use App\Models\StartSlot;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    /**
     * Creates a single order for up to ten competitors. All capacity checks are
     * serialized on locked competition rows, and only server-side prices are used.
     */
    public function createManualOrder(Event $event, array $data, ?RegistrationFormService $forms = null, array $context = []): RegistrationOrder
    {
        $forms ??= app(RegistrationFormService::class);
        $legal = app(LegalDocumentService::class);
        $forms->validate($event, $data);

        return DB::transaction(function () use ($event, $data, $forms, $legal, $context) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if (! $event->isOpen()) {
                throw ValidationException::withMessages(['event' => 'Zapisy na te zawody są zamknięte.']);
            }
            // Checked inside the transaction so a version published meanwhile cannot be skipped.
            $legal->validateAcceptance($event, $data['consents'] ?? []);

            $people = $data['participants'];
            $requested = [];
            $requestedSlots = [];
            foreach ($people as $personIndex => $person) {
                $personSlots = $person['slots'] ?? [];
                foreach ($person['competitions'] as $id) {
                    $requested[(int) $id] = ($requested[(int) $id] ?? 0) + 1;
                    $slotId = $personSlots[(int) $id] ?? null;
                    if ($slotId) {
                        $requestedSlots[(int) $slotId] = ($requestedSlots[(int) $slotId] ?? 0) + 1;
                    }
                }
            }

            // Lock all competition rows in a consistent order to prevent overselling.
            $competitions = Competition::query()->where('event_id', $event->id)
                ->whereIn('id', array_keys($requested))
                ->where('is_active', true)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($competitions->count() !== count($requested)) {
                throw ValidationException::withMessages(['participants' => 'Wybrano nieaktywną lub niedostępną konkurencję.']);
            }

            // Accepting a waiting-list offer: the reserved place is excluded from the capacity count.
            $waitlistEntry = null;
            if (! empty($context['waitlist_entry'])) {
                $waitlistEntry = WaitlistEntry::whereKey($context['waitlist_entry']->id)->lockForUpdate()->firstOrFail();
                if (! $waitlistEntry->isActiveOffer() || $waitlistEntry->event_id !== $event->id) {
                    throw ValidationException::withMessages(['waitlist' => 'Oferta miejsca z listy rezerwowej wygasła lub została już wykorzystana.']);
                }
                if (count($people) !== 1 || ! in_array($waitlistEntry->competition_id, array_map('intval', $people[array_key_first($people)]['competitions']), true)) {
                    throw ValidationException::withMessages(['participants' => 'Zgłoszenie z listy rezerwowej obejmuje jednego zawodnika i zaproponowaną konkurencję.']);
                }
            }

            foreach ($people as $personIndex => $person) {
                $counts = array_count_values(array_map('intval', $person['competitions']));
                foreach ($counts as $competitionId => $count) {
                    if ($count > 1 && ! $competitions->get($competitionId)->allows_multiple_starts) {
                        throw ValidationException::withMessages(['participants' => 'Ta konkurencja nie pozwala na wielokrotny start jednego zawodnika.']);
                    }
                }
            }

            foreach ($requested as $competitionId => $count) {
                $competition = $competitions->get($competitionId);
                if ($competition->start_time_required) {
                    foreach ($people as $person) {
                        if (in_array($competitionId, array_map('intval', $person['competitions']), true) && empty(($person['slots'] ?? [])[$competitionId])) {
                            throw ValidationException::withMessages(['participants' => "Wybierz godzinę startu: {$competition->name}."]);
                        }
                    }
                }
                $reservedFor = $waitlistEntry && $waitlistEntry->competition_id === $competitionId ? $waitlistEntry->id : null;
                if ($competition->capacity !== null && $competition->occupiedForUpdate($reservedFor) + $count > $competition->capacity) {
                    throw ValidationException::withMessages([
                        'participants' => "Brak wystarczającej liczby miejsc: {$competition->name}.",
                    ]);
                }
            }

            if ($event->capacity !== null) {
                $occupiedPeople = $event->registrations()->whereIn('status', ['pending', 'confirmed'])->count();
                if ($occupiedPeople + count($people) > $event->capacity) {
                    throw ValidationException::withMessages(['participants' => 'Przekroczono ogólny limit zawodników tych zawodów.']);
                }
            }

            $slots = StartSlot::query()->whereIn('id', array_keys($requestedSlots))->where('is_active', true)
                ->lockForUpdate()->get()->keyBy('id');
            if ($slots->count() !== count($requestedSlots)) {
                throw ValidationException::withMessages(['participants' => 'Wybrano nieaktywny lub niedostępny slot.']);
            }
            foreach ($requestedSlots as $slotId => $count) {
                $slot = $slots->get($slotId);
                if ($slot->occupiedForUpdate() + $count > $slot->capacity) {
                    throw ValidationException::withMessages(['participants' => 'Brak miejsc w wybranym slocie.']);
                }
                if (! $competitions->has($slot->competition_id)) {
                    throw ValidationException::withMessages(['participants' => 'Slot nie należy do wybranej konkurencji.']);
                }
            }

            $hours = max(1, min(168, (int) config('zawodozapis.manual_payment_hours', 48)));
            $deadline = now()->addHours($hours);
            $total = 0;
            foreach ($requested as $id => $count) {
                $total += $competitions->get($id)->price_minor * $count;
            }

            $isFree = ($total === 0);
            $order = RegistrationOrder::create([
                'public_id' => (string) Str::uuid(), 'event_id' => $event->id,
                'payer_name' => $data['payer_name'], 'payer_email' => $data['payer_email'],
                'payer_phone' => $data['payer_phone'] ?? null,
                'total_minor' => $total, 'currency' => 'PLN', 'payment_method' => 'manual',
                'status' => $isFree ? 'paid' : 'pending_payment',
                'expires_at' => $isFree ? null : $deadline, 'paid_at' => $isFree ? now() : null,
            ]);

            foreach ($people as $personIndex => $person) {
                $registration = $order->registrations()->create([
                    'event_id' => $event->id, 'first_name' => $person['first_name'],
                    'last_name' => $person['last_name'], 'club_name' => $person['club_name'] ?? null,
                    'status' => $isFree ? 'confirmed' : 'pending',
                ]);
                $registration->setAttribute('_input_index', $personIndex);
                $forms->storeAnswers($event, $data, $order, $registration);
                foreach ($person['competitions'] as $id) {
                    $competition = $competitions->get((int) $id);
                    $slotId = ($person['slots'] ?? [])[(int) $id] ?? null;
                    $entry = $registration->entries()->create([
                        'competition_id' => $competition->id, 'start_slot_id' => $slotId,
                        'price_minor' => $competition->price_minor,
                        'status' => $isFree ? 'confirmed' : 'held',
                        'hold_expires_at' => $isFree ? null : $deadline,
                        'confirmed_at' => $isFree ? now() : null,
                    ]);
                    $order->items()->create([
                        'competition_entry_id' => $entry->id,
                        'description' => "{$person['first_name']} {$person['last_name']} – {$competition->name}",
                        'amount_minor' => $competition->price_minor, 'created_at' => now(),
                    ]);
                    $forms->storeAnswers($event, $data, $order, $registration, $entry);
                }
            }
            $legal->storeConsents($order, $event, $data['consents'] ?? [], $context['ip'] ?? null, $context['user_agent'] ?? null);
            $waitlistEntry?->update(['status' => 'accepted', 'order_id' => $order->id]);
            OrderStatusHistory::create([
                'order_id' => $order->id, 'from_status' => null,
                'to_status' => $isFree ? 'paid' : 'pending_payment', 'note' => ($isFree ? 'Bezpłatny start' : 'Zgłoszenie przez formularz').($waitlistEntry ? ' (z listy rezerwowej)' : ''), 'created_at' => now(),
            ]);

            return $order;
        }, 3);
    }

    public function confirmManual(RegistrationOrder $order, int $userId): void
    {
        DB::transaction(function () use ($order, $userId) {
            $order = RegistrationOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'pending_payment' || ($order->expires_at && now()->greaterThanOrEqualTo($order->expires_at))) {
                throw ValidationException::withMessages(['order' => 'Nie można potwierdzić wygasłego lub rozliczonego zamówienia.']);
            }

            $order->update(['status' => 'paid', 'paid_at' => now()]);
            $order->registrations()->where('status', 'pending')->update(['status' => 'confirmed']);
            foreach ($order->registrations as $registration) {
                $registration->entries()->where('status', 'held')->update([
                    'status' => 'confirmed', 'confirmed_at' => now(), 'hold_expires_at' => null,
                ]);
            }
            OrderStatusHistory::create([
                'order_id' => $order->id, 'user_id' => $userId,
                'from_status' => 'pending_payment', 'to_status' => 'paid',
                'note' => 'Ręczne potwierdzenie wpłaty', 'created_at' => now(),
            ]);
        }, 3);
    }

    public function cancelPending(RegistrationOrder $order, ?int $userId = null, string $reason = 'Anulowanie'): void
    {
        DB::transaction(function () use ($order, $userId, $reason) {
            $order = RegistrationOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'pending_payment') {
                throw ValidationException::withMessages(['order' => 'Można anulować tylko nieopłacone zgłoszenie.']);
            }
            $order->update(['status' => 'cancelled']);
            $order->registrations()->update(['status' => 'cancelled']);
            foreach ($order->registrations as $registration) {
                $registration->entries()->where('status', 'held')->update(['status' => 'cancelled', 'hold_expires_at' => null]);
            }
            OrderStatusHistory::create([
                'order_id' => $order->id, 'user_id' => $userId,
                'from_status' => 'pending_payment', 'to_status' => 'cancelled',
                'note' => $reason, 'created_at' => now(),
            ]);
            app(WaitlistService::class)->processAfterCommit();
        }, 3);
    }

    public function expireOrders(): int
    {
        $expired = 0;
        RegistrationOrder::where('status', 'pending_payment')->where('expires_at', '<=', now())
            ->orderBy('id')->chunkById(100, function ($orders) use (&$expired) {
                foreach ($orders as $order) {
                    DB::transaction(function () use ($order, &$expired) {
                        $locked = RegistrationOrder::whereKey($order->id)->lockForUpdate()->first();
                        if (! $locked || $locked->status !== 'pending_payment' || $locked->expires_at->isFuture()) {
                            return;
                        }
                        $locked->update(['status' => 'expired']);
                        $locked->registrations()->update(['status' => 'expired']);
                        foreach ($locked->registrations as $registration) {
                            $registration->entries()->where('status', 'held')->update([
                                'status' => 'expired', 'hold_expires_at' => null,
                            ]);
                        }
                        OrderStatusHistory::create([
                            'order_id' => $locked->id, 'from_status' => 'pending_payment',
                            'to_status' => 'expired', 'note' => 'Automatyczne wygaśnięcie', 'created_at' => now(),
                        ]);
                        $expired++;
                    }, 3);
                }
            });

        return $expired;
    }

    /**
     * Cancels a single start. In an unpaid order the amount due is reduced; in a paid order the
     * place is released and the price is recorded as a refund to settle manually.
     */
    public function cancelEntry(CompetitionEntry $entry, int $userId, string $reason): void
    {
        DB::transaction(function () use ($entry, $userId, $reason) {
            $orderId = $entry->registration()->value('order_id');
            $order = RegistrationOrder::whereKey($orderId)->lockForUpdate()->firstOrFail();
            $entry = CompetitionEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            $registration = $entry->registration;
            $label = "{$registration->first_name} {$registration->last_name} – {$entry->competition->name}";
            $money = fn (int $minor) => number_format($minor / 100, 2, ',', ' ').' zł';

            if ($order->status === 'pending_payment') {
                if ($order->expires_at && now()->greaterThanOrEqualTo($order->expires_at)) {
                    throw ValidationException::withMessages(['entry' => 'Zamówienie wygasło.']);
                }
                if ($order->hasActiveOnlinePayment()) {
                    throw ValidationException::withMessages(['entry' => 'Dla zamówienia trwa płatność online. Poczekaj na jej rozliczenie lub odrzucenie.']);
                }
                if ($entry->status !== 'held') {
                    throw ValidationException::withMessages(['entry' => 'Ten start nie jest aktywną rezerwacją.']);
                }
                $entry->update(['status' => 'cancelled', 'hold_expires_at' => null, 'cancelled_at' => now(), 'cancelled_by' => $userId, 'cancel_reason' => $reason]);
                $newTotal = max(0, $order->total_minor - $entry->price_minor);
                $order->update(['total_minor' => $newTotal]);
                $note = "Anulowano start: {$label}. Nowa kwota: {$money($newTotal)}. Powód: {$reason}";
            } elseif ($order->status === 'paid') {
                if ($entry->status !== 'confirmed') {
                    throw ValidationException::withMessages(['entry' => 'Ten start nie jest potwierdzony.']);
                }
                $entry->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $userId, 'cancel_reason' => $reason, 'refund_due_minor' => $entry->price_minor]);
                $note = "Anulowano opłacony start: {$label}. Do zwrotu ręcznego: {$money($entry->price_minor)}. Powód: {$reason}";
            } else {
                throw ValidationException::withMessages(['entry' => 'W tym statusie zamówienia nie można anulować startu.']);
            }

            if (! $registration->entries()->whereIn('status', ['held', 'confirmed'])->exists()) {
                $registration->update(['status' => 'cancelled']);
            }

            $fromStatus = $order->status;
            $remaining = CompetitionEntry::whereIn('registration_id', $order->registrations()->pluck('id'))
                ->whereIn('status', ['held', 'confirmed'])->count();
            if ($fromStatus === 'pending_payment' && $remaining === 0) {
                $order->update(['status' => 'cancelled']);
            } elseif ($fromStatus === 'pending_payment' && $order->total_minor === 0) {
                // Only free starts remain: nothing to pay, confirm them.
                $order->update(['status' => 'paid', 'paid_at' => now(), 'expires_at' => null]);
                $order->registrations()->where('status', 'pending')->update(['status' => 'confirmed']);
                CompetitionEntry::whereIn('registration_id', $order->registrations()->pluck('id'))->where('status', 'held')
                    ->update(['status' => 'confirmed', 'confirmed_at' => now(), 'hold_expires_at' => null]);
            }
            OrderStatusHistory::create([
                'order_id' => $order->id, 'user_id' => $userId, 'from_status' => $fromStatus,
                'to_status' => $order->status, 'note' => mb_substr($note, 0, 255), 'created_at' => now(),
            ]);
            app(WaitlistService::class)->processAfterCommit($entry->competition);
        }, 3);
    }
}
