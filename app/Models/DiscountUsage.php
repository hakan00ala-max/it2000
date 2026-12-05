<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountUsage extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['amount' => 'integer', 'created_at' => 'datetime'];

    public function discount() { return $this->belongsTo(Discount::class)->withTrashed(); }
    public function order() { return $this->belongsTo(Order::class); }
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
}
