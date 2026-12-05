<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderConsent extends Model
{
    protected $fillable = ['order_id', 'legal_document_id', 'document_type', 'document_version', 'document_title', 'content_hash', 'accepted', 'decided_at', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return ['accepted' => 'boolean', 'decided_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RegistrationOrder::class, 'order_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(LegalDocument::class, 'legal_document_id');
    }
}
