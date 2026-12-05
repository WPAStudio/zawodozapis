<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormField extends Model
{
    protected $fillable = ['event_id', 'scope', 'key', 'label', 'type', 'help_text', 'default_value', 'validation_rules', 'is_system', 'is_active', 'is_required', 'sort_order'];
    protected function casts(): array { return ['validation_rules' => 'array', 'is_system' => 'boolean', 'is_active' => 'boolean', 'is_required' => 'boolean']; }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function options(): HasMany { return $this->hasMany(FormFieldOption::class)->orderBy('sort_order'); }
    public function answers(): HasMany { return $this->hasMany(FormAnswer::class); }
}
