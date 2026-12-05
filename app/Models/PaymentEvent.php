<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PaymentEvent extends Model
{
    public $timestamps = false;
    protected $fillable = ['payment_id', 'event_key', 'payload', 'received_at'];
    protected function casts(): array { return ['payload' => 'array', 'received_at' => 'datetime']; }
}
