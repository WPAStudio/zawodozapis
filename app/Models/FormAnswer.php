<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormAnswer extends Model
{
    protected $fillable = ['event_id', 'form_field_id', 'order_id', 'registration_id', 'competition_entry_id', 'scope', 'field_key', 'field_label', 'field_type', 'value'];
}
