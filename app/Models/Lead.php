<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    public const STAGES = ['new', 'contacted', 'qualified', 'won', 'lost'];

    protected $fillable = ['source_type', 'source_id', 'user_id', 'city_id', 'name', 'email', 'phone', 'stage', 'owner_id', 'follow_up_on', 'notes', 'converted_customer_id', 'converted_order_id'];
}
