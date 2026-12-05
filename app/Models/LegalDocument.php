<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LegalDocument extends Model
{
    public const TYPES = [
        'terms' => 'Regulamin serwisu zapisów',
        'privacy' => 'Polityka prywatności i klauzula informacyjna RODO',
        'event_rules' => 'Regulamin zawodów',
        'image_consent' => 'Zgoda na publikację wizerunku i wyników',
        'marketing' => 'Zgoda marketingowa',
    ];

    protected $fillable = ['type', 'event_id', 'version', 'title', 'body', 'is_required', 'published_at', 'superseded_at', 'created_by'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'published_at' => 'datetime', 'superseded_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // A published version is evidence of what people accepted; it must never change.
        static::updating(function (LegalDocument $document) {
            if ($document->getOriginal('published_at') !== null && $document->isDirty(['title', 'body', 'type', 'event_id', 'version', 'is_required'])) {
                throw new LogicException('Opublikowanej wersji dokumentu nie można edytować. Utwórz nową wersję.');
            }
        });
        static::deleting(function (LegalDocument $document) {
            if ($document->published_at !== null) {
                throw new LogicException('Opublikowanego dokumentu nie można usunąć.');
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->whereNull('superseded_at');
    }

    public function contentHash(): string
    {
        return hash('sha256', $this->type."\n".$this->version."\n".$this->title."\n".$this->body);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
