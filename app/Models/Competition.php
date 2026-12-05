<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competition extends Model
{
    protected $fillable = ['event_id', 'name', 'code', 'description', 'rules', 'price_minor', 'capacity', 'allows_multiple_starts', 'start_time_required', 'waitlist_enabled', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'allows_multiple_starts' => 'boolean', 'start_time_required' => 'boolean', 'waitlist_enabled' => 'boolean'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CompetitionEntry::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(StartSlot::class);
    }

    public function occupiedForUpdate(?int $excludeWaitlistEntryId = null): int
    {
        // MySQL REPEATABLE READ: locking read, not a potentially stale snapshot.
        // The parent competition row is also locked by the caller.
        return $this->entries()->where(function ($query) {
            $query->where('status', 'confirmed')
                ->orWhere(fn ($q) => $q->where('status', 'held')->where('hold_expires_at', '>', now()));
        })->lockForUpdate()->get(['id'])->count() + $this->activeOffersCount($excludeWaitlistEntryId, true);
    }

    public function occupied(): int
    {
        return $this->entries()->where(function ($query) {
            $query->where('status', 'confirmed')
                ->orWhere(fn ($q) => $q->where('status', 'held')->where('hold_expires_at', '>', now()));
        })->count() + $this->activeOffersCount();
    }

    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(WaitlistEntry::class);
    }

    /** Places reserved for people from the waiting list who were offered a seat. */
    public function activeOffersCount(?int $excludeWaitlistEntryId = null, bool $lock = false): int
    {
        $query = $this->waitlistEntries()->activeOffer()->when($excludeWaitlistEntryId, fn ($q) => $q->whereKeyNot($excludeWaitlistEntryId));

        return $lock ? $query->lockForUpdate()->get(['id'])->count() : $query->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->occupied() >= $this->capacity;
    }
}
