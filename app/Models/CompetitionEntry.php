<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionEntry extends Model
{
    protected $fillable = ['registration_id', 'competition_id', 'start_slot_id', 'price_minor', 'status', 'hold_expires_at', 'confirmed_at', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'refund_due_minor'];

    protected function casts(): array
    {
        return ['hold_expires_at' => 'datetime', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function startSlot(): BelongsTo { return $this->belongsTo(StartSlot::class); }

    public const STATUS_LABELS = ['held' => 'Rezerwacja', 'confirmed' => 'Potwierdzony', 'cancelled' => 'Anulowany', 'expired' => 'Wygasły'];

    public function statusLabel(): string { return self::STATUS_LABELS[$this->status] ?? $this->status; }
}
