<?php

namespace App\Services;

use App\Models\FormAnswer;
use App\Models\OrderStatusHistory;
use App\Models\RegistrationOrder;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Removes personal data while keeping financial and capacity history intact (RODO art. 17 / retention).
 * Amounts, statuses, competitions and the consent evidence (version + hash) are preserved.
 */
class AnonymizationService
{
    public const BLOCKING_STATUSES = ['pending_payment', 'requires_intervention'];

    public function anonymize(RegistrationOrder $order, ?int $userId = null, string $reason = 'Anonimizacja danych osobowych'): void
    {
        DB::transaction(function () use ($order, $userId, $reason) {
            $order = RegistrationOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->anonymized_at) {
                throw ValidationException::withMessages(['order' => 'Zamówienie zostało już zanonimizowane.']);
            }
            if (in_array($order->status, self::BLOCKING_STATUSES, true)) {
                throw ValidationException::withMessages(['order' => 'Nie można anonimizować zamówienia w trakcie rozliczenia.']);
            }
            $order->update([
                'payer_name' => 'Zanonimizowano', 'payer_email' => "anonim-{$order->id}@example.invalid",
                'payer_phone' => null, 'anonymized_at' => now(),
            ]);
            foreach ($order->registrations as $registration) {
                $registration->update(['first_name' => 'Zanonimizowano', 'last_name' => '#'.$registration->id, 'club_name' => null]);
                $registration->changeLogs()->update(['changes' => json_encode(['anonymized' => true])]);
            }
            FormAnswer::where('order_id', $order->id)->update(['value' => null]);
            $order->consents()->update(['ip_address' => null, 'user_agent' => null]);
            WaitlistEntry::where('order_id', $order->id)->get()->each(fn ($e) => $this->anonymizeWaitlistEntry($e));
            OrderStatusHistory::create([
                'order_id' => $order->id, 'user_id' => $userId, 'from_status' => $order->status,
                'to_status' => $order->status, 'note' => $reason, 'created_at' => now(),
            ]);
        }, 3);
    }

    /** Anonymizes settled orders of events that ended more than $months months ago. */
    public function anonymizeEventsOlderThan(int $months): int
    {
        $count = 0;
        RegistrationOrder::whereNull('anonymized_at')
            ->whereNotIn('status', self::BLOCKING_STATUSES)
            ->whereHas('event', fn ($q) => $q->where('ends_at', '<', now()->subMonths($months)))
            ->orderBy('id')->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    $this->anonymize($order, null, 'Automatyczna anonimizacja po okresie retencji');
                    $count++;
                }
            });

        WaitlistEntry::whereNull('anonymized_at')->whereNotIn('status', ['waiting', 'offered'])
            ->whereHas('event', fn ($q) => $q->where('ends_at', '<', now()->subMonths($months)))
            ->orderBy('id')->chunkById(100, fn ($entries) => $entries->each(fn ($e) => $this->anonymizeWaitlistEntry($e)));

        return $count;
    }

    private function anonymizeWaitlistEntry(WaitlistEntry $entry): void
    {
        $entry->update([
            'first_name' => 'Zanonimizowano', 'last_name' => '#'.$entry->id, 'club_name' => null,
            'email' => "anonim-wl-{$entry->id}@example.invalid", 'phone' => null, 'ip_address' => null, 'anonymized_at' => now(),
        ]);
    }
}
