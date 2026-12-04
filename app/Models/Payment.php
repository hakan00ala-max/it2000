<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['paid_at' => 'datetime', 'verified_at' => 'datetime', 'created_at' => 'datetime'];
    public function order() { return $this->belongsTo(Order::class); }
    public function gateway() { return $this->belongsTo(PaymentGateway::class, 'gateway_id'); }
}
