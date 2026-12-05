<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PaymentSetting extends Model
{
    protected $fillable = ['provider', 'enabled', 'environment', 'merchant_id', 'pos_id', 'service_id', 'hash_algorithm', 'crc_encrypted', 'secret_encrypted'];
    protected function casts(): array { return ['enabled' => 'boolean']; }
}
