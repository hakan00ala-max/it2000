<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'boolean', 'is_default' => 'boolean', 'credentials' => 'encrypted:array', 'last_check_at' => 'datetime'];
}
