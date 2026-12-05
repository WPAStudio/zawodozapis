<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Payment extends Model
{
    protected $fillable = ['order_id', 'provider', 'session_id', 'provider_payment_id', 'idempotency_key', 'operator_order_id', 'amount_minor', 'currency', 'status', 'provider_token', 'provider_method_id', 'last_error', 'verified_at'];
    protected function casts(): array { return ['verified_at' => 'datetime']; }
    public function order(): BelongsTo { return $this->belongsTo(RegistrationOrder::class, 'order_id'); }
    public function events(): HasMany { return $this->hasMany(PaymentEvent::class); }
}
