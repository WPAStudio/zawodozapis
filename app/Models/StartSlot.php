<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StartSlot extends Model
{
    protected $fillable = ['competition_id', 'starts_at', 'ends_at', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }
    public function entries(): HasMany { return $this->hasMany(CompetitionEntry::class); }

    public function occupied(): int
    {
        return $this->entries()->where(fn ($q) => $q->where('status', 'confirmed')
            ->orWhere(fn ($q) => $q->where('status', 'held')->where('hold_expires_at', '>', now())))->count();
    }

    public function occupiedForUpdate(): int
    {
        return $this->entries()->where(fn ($q) => $q->where('status', 'confirmed')
            ->orWhere(fn ($q) => $q->where('status', 'held')->where('hold_expires_at', '>', now())))
            ->lockForUpdate()->get(['id'])->count();
    }
}
