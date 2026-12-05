<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'user_id', 'from_status', 'to_status', 'note', 'created_at'];

    protected function casts(): array { return ['created_at' => 'datetime']; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
