<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEvent extends Model
{
    public $timestamps = false;

    public const LABELS = [
        'login_succeeded' => 'Logowanie udane',
        'login_failed' => 'Nieudane logowanie',
        'login_blocked' => 'Logowanie na zablokowane konto',
        'logout' => 'Wylogowanie',
        'two_factor_challenge_failed' => 'Błędny kod 2FA',
        'two_factor_recovery_used' => 'Użyto kodu odzyskiwania',
        'two_factor_enabled' => 'Włączono 2FA',
        'two_factor_disabled' => 'Wyłączono 2FA',
        'two_factor_recovery_regenerated' => 'Nowe kody odzyskiwania',
        'password_reset_requested' => 'Prośba o reset hasła',
        'password_reset' => 'Reset hasła',
        'password_changed' => 'Zmiana hasła',
        'user_created' => 'Utworzono konto',
        'user_updated' => 'Zmieniono konto',
        'payment_settings_changed' => 'Zmiana ustawień płatności',
        'legal_document_published' => 'Opublikowano dokument prawny',
        'order_anonymized' => 'Zanonimizowano zamówienie',
    ];

    protected $fillable = ['user_id', 'actor_id', 'type', 'email', 'ip_address', 'user_agent', 'metadata', 'created_at'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function label(): string
    {
        return self::LABELS[$this->type] ?? $this->type;
    }
}
