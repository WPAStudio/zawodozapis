<?php

namespace App\Services;

use App\Mail\WaitlistMail;
use App\Models\Competition;
use App\Models\LegalDocument;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Waiting list per competition. A freed place is offered to the first waiting person and stays
 * reserved (counted in Competition::occupied*) until the offer is accepted, withdrawn or expires.
 * Lock order: competition → waitlist entries (never the reverse).
 */
class WaitlistService
{
    public function join(Competition $competition, array $data, ?string $ip = null): WaitlistEntry
    {
        return DB::transaction(function () use ($competition, $data, $ip) {
            $competition = Competition::whereKey($competition->id)->lockForUpdate()->firstOrFail();
            $event = $competition->event;
            if (! $competition->waitlist_enabled || ! $competition->is_active || ! $event->isOpen()) {
                throw ValidationException::withMessages(['waitlist' => 'Lista rezerwowa dla tej konkurencji nie jest dostępna.']);
            }
            if ($competition->capacity === null) {
                throw ValidationException::withMessages(['waitlist' => 'Ta konkurencja nie ma limitu miejsc — zapisz się normalnie.']);
            }
            $someoneWaiting = $competition->waitlistEntries()->where('status', 'waiting')->exists();
            if (! $someoneWaiting && $competition->occupiedForUpdate() < $competition->capacity) {
                throw ValidationException::withMessages(['waitlist' => 'W tej konkurencji są wolne miejsca — zapisz się przez formularz zgłoszenia.']);
            }
            $duplicate = $competition->waitlistEntries()->whereIn('status', ['waiting', 'offered'])
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])
                ->whereRaw('LOWER(first_name) = ?', [mb_strtolower($data['first_name'])])
                ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($data['last_name'])])
                ->lockForUpdate()->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['waitlist' => 'Ta osoba jest już na liście rezerwowej tej konkurencji.']);
            }
            $privacy = LegalDocument::current()->whereNull('event_id')->where('type', 'privacy')->first();
            if ($privacy && ! in_array((string) ($data['accept_privacy'] ?? ''), ['1', 'on'], true)) {
                throw ValidationException::withMessages(['accept_privacy' => 'Zapoznaj się z polityką prywatności i potwierdź jej akceptację.']);
            }
            $entry = WaitlistEntry::create([
                'public_id' => (string) Str::uuid(), 'event_id' => $event->id, 'competition_id' => $competition->id,
                'first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'club_name' => $data['club_name'] ?? null,
                'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'status' => 'waiting',
                'privacy_document_id' => $privacy?->id, 'ip_address' => $ip,
            ]);
            DB::afterCommit(fn () => $this->notify($entry, 'joined'));

            return $entry;
        }, 3);
    }

    /** Expires stale offers and offers every free place to the next people in line. Safe to run concurrently. */
    public function process(?Competition $only = null): int
    {
        $this->expireOffers($only);
        $offered = 0;
        $competitionIds = WaitlistEntry::where('status', 'waiting')
            ->when($only, fn ($q) => $q->where('competition_id', $only->id))
            ->distinct()->pluck('competition_id');
        foreach ($competitionIds as $competitionId) {
            $offered += $this->offerFreePlaces($competitionId);
        }

        return $offered;
    }

    private function expireOffers(?Competition $only): void
    {
        // After the event, nobody can get a place any more: close the list without e-mails.
        WaitlistEntry::whereIn('status', ['waiting', 'offered'])
            ->whereHas('event', fn ($q) => $q->where('ends_at', '<', now()))
            ->when($only, fn ($q) => $q->where('competition_id', $only->id))
            ->update(['status' => 'expired', 'updated_at' => now()]);

        $stale = WaitlistEntry::where('status', 'offered')->where('offer_expires_at', '<=', now())
            ->when($only, fn ($q) => $q->where('competition_id', $only->id))->pluck('id');
        foreach ($stale as $id) {
            DB::transaction(function () use ($id) {
                $entry = WaitlistEntry::whereKey($id)->lockForUpdate()->first();
                if ($entry && $entry->status === 'offered' && $entry->offer_expires_at->isPast()) {
                    $entry->update(['status' => 'expired']);
                    DB::afterCommit(fn () => $this->notify($entry, 'expired'));
                }
            }, 3);
        }
    }

    private function offerFreePlaces(int $competitionId): int
    {
        return DB::transaction(function () use ($competitionId) {
            $competition = Competition::whereKey($competitionId)->lockForUpdate()->first();
            if (! $competition || ! $competition->waitlist_enabled || ! $competition->is_active || $competition->capacity === null) {
                return 0;
            }
            $event = $competition->event;
            if (! $event->isOpen()) {
                return 0;
            }
            $free = $competition->capacity - $competition->occupiedForUpdate();
            if ($event->capacity !== null) {
                $people = $event->registrations()->whereIn('status', ['pending', 'confirmed'])->count()
                    + WaitlistEntry::where('event_id', $event->id)->activeOffer()->count();
                $free = min($free, $event->capacity - $people);
            }
            if ($free <= 0) {
                return 0;
            }
            $expires = now()->addHours(max(1, (int) config('zawodozapis.waitlist_offer_hours', 24)));
            if ($event->registration_closes_at && $event->registration_closes_at->lt($expires)) {
                $expires = $event->registration_closes_at->copy();
            }
            $next = $competition->waitlistEntries()->where('status', 'waiting')->orderBy('id')->limit($free)->lockForUpdate()->get();
            foreach ($next as $entry) {
                $entry->update(['status' => 'offered', 'offered_at' => now(), 'offer_expires_at' => $expires, 'offers_count' => $entry->offers_count + 1]);
                DB::afterCommit(fn () => $this->notify($entry, 'offered'));
            }

            return $next->count();
        }, 3);
    }

    public function withdraw(WaitlistEntry $entry): void
    {
        $this->close($entry, 'withdrawn');
    }

    public function remove(WaitlistEntry $entry): void
    {
        $this->close($entry, 'removed');
    }

    private function close(WaitlistEntry $entry, string $status): void
    {
        $wasOffered = DB::transaction(function () use ($entry, $status) {
            Competition::whereKey($entry->competition_id)->lockForUpdate()->first();
            $locked = WaitlistEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['waiting', 'offered'], true)) {
                throw ValidationException::withMessages(['waitlist' => 'Ten wpis nie jest już aktywny.']);
            }
            $previous = $locked->status;
            $locked->update(['status' => $status]);

            return $previous === 'offered';
        }, 3);
        if ($wasOffered) {
            $this->process($entry->competition);
        }
    }

    /** Call after anything that may free places (cancellation, expiry, capacity increase). */
    public function processAfterCommit(?Competition $only = null): void
    {
        DB::afterCommit(function () use ($only) {
            try {
                $this->process($only);
            } catch (\Throwable $e) {
                // The scheduler retries every minute; never fail the operation that freed the place.
                Log::warning('Nie udało się przetworzyć listy rezerwowej', ['error' => $e->getMessage()]);
            }
        });
    }

    private function notify(WaitlistEntry $entry, string $kind): void
    {
        try {
            Mail::to($entry->email)->queue(new WaitlistMail($entry->id, $kind));
        } catch (\Throwable $e) {
            Log::error('Nie udało się zakolejkować wiadomości listy rezerwowej', ['entry_id' => $entry->id, 'error' => $e->getMessage()]);
        }
    }
}
