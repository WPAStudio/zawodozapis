<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationChangeLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['registration_id', 'user_id', 'changes', 'created_at'];
    protected function casts(): array { return ['changes' => 'array', 'created_at' => 'datetime']; }
}
