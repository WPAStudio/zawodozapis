<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegistrationOrder extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'public_id', 'event_id', 'payer_name', 'payer_email', 'payer_phone',
        'total_minor', 'currency', 'payment_method', 'status', 'expires_at', 'paid_at', 'anonymized_at',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'paid_at' => 'datetime', 'anonymized_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function answers(): HasMany { return $this->hasMany(FormAnswer::class, 'order_id'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class, 'order_id'); }
    public function consents(): HasMany { return $this->hasMany(OrderConsent::class, 'order_id'); }
    public function statusHistory(): HasMany { return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('id'); }

    public const STATUS_LABELS = [
        'pending_payment' => 'Oczekuje na wpłatę',
        'paid' => 'Opłacone / potwierdzone',
        'cancelled' => 'Anulowane',
        'expired' => 'Wygasłe',
        'requires_intervention' => 'Wymaga interwencji',
    ];

    public function statusLabel(): string { return self::STATUS_LABELS[$this->status] ?? $this->status; }

    public function hasActiveOnlinePayment(): bool
    {
        return $this->payments()->whereIn('status', ['started', 'initiated', 'requires_verification'])->exists();
    }
}
