<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'location_name', 'location_address',
        'starts_at', 'ends_at', 'registration_opens_at', 'registration_closes_at',
        'status', 'registration_enabled', 'short_name', 'map_url', 'organizer_name', 'capacity',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime', 'ends_at' => 'datetime',
            'registration_opens_at' => 'datetime', 'registration_closes_at' => 'datetime',
            'registration_enabled' => 'boolean',
        ];
    }

    public function competitions(): HasMany
    {
        return $this->hasMany(Competition::class)->orderBy('sort_order');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(RegistrationOrder::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function formFields(): HasMany { return $this->hasMany(FormField::class)->orderBy('scope')->orderBy('sort_order'); }

    public function isOpen(): bool
    {
        return $this->status === 'published'
            && $this->registration_enabled
            && (! $this->registration_opens_at || now()->greaterThanOrEqualTo($this->registration_opens_at))
            && (! $this->registration_closes_at || now()->lessThanOrEqualTo($this->registration_closes_at));
    }

    public function legalDocuments(): HasMany { return $this->hasMany(LegalDocument::class); }

    public function isCancelled(): bool { return $this->status === 'cancelled'; }
}
