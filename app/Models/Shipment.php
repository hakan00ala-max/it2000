<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['shipped_at' => 'datetime', 'delivered_at' => 'datetime', 'pickup_at' => 'datetime'];
}
