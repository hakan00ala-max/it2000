<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['last_activity_at' => 'datetime'];
    public function items() { return $this->hasMany(CartItem::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
}
