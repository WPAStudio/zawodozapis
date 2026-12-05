<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'competition_entry_id', 'description', 'amount_minor', 'created_at'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(RegistrationOrder::class, 'order_id');
    }
}
