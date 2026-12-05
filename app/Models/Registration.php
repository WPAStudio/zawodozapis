<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Registration extends Model
{
    protected $fillable = ['order_id', 'event_id', 'first_name', 'last_name', 'club_name', 'status'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(RegistrationOrder::class, 'order_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CompetitionEntry::class);
    }

    public function answers(): HasMany { return $this->hasMany(FormAnswer::class); }
    public function changeLogs(): HasMany { return $this->hasMany(RegistrationChangeLog::class); }

    public const STATUS_LABELS = ['pending' => 'Oczekuje', 'confirmed' => 'Potwierdzony', 'cancelled' => 'Anulowany', 'expired' => 'Wygasły'];

    public function statusLabel(): string { return self::STATUS_LABELS[$this->status] ?? $this->status; }
}
