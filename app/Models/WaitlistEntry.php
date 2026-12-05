<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class WaitlistEntry extends Model
{
    public const STATUS_LABELS = [
        'waiting' => 'Oczekuje w kolejce',
        'offered' => 'Zaproponowano miejsce',
        'accepted' => 'Przyjęto miejsce',
        'expired' => 'Oferta wygasła',
        'withdrawn' => 'Rezygnacja',
        'removed' => 'Usunięty przez organizatora',
    ];

    protected $fillable = [
        'public_id', 'event_id', 'competition_id', 'first_name', 'last_name', 'club_name', 'email', 'phone',
        'status', 'offered_at', 'offer_expires_at', 'offers_count', 'order_id', 'privacy_document_id', 'ip_address', 'anonymized_at',
    ];

    protected function casts(): array
    {
        return ['offered_at' => 'datetime', 'offer_expires_at' => 'datetime', 'anonymized_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RegistrationOrder::class, 'order_id');
    }

    /** Offers that currently hold a place in the competition. */
    public function scopeActiveOffer(Builder $query): Builder
    {
        return $query->where('status', 'offered')->where('offer_expires_at', '>', now());
    }

    public function isActiveOffer(): bool
    {
        return $this->status === 'offered' && $this->offer_expires_at?->isFuture();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** 1-based place in the queue among people still waiting, or null when not waiting. */
    public function position(): ?int
    {
        if ($this->status !== 'waiting') {
            return null;
        }

        return self::where('competition_id', $this->competition_id)->where('status', 'waiting')->where('id', '<=', $this->id)->count();
    }

    /** Private signed link for the person on the list; valid until a month after the event. */
    public function signedUrl(string $route = 'waitlist.show'): string
    {
        $event = $this->event ?? Event::find($this->event_id);

        return URL::temporarySignedRoute($route, $event->ends_at->copy()->addDays(30)->max(now()->addDays(7)), ['entry' => $this->public_id]);
    }
}
