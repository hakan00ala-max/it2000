<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Customers never have a password: they sign in with a one-time SMS code. */
class Customer extends Authenticatable
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = ['mobile_verified_at' => 'datetime', 'last_activity_at' => 'datetime'];

    public function addresses() { return $this->hasMany(Address::class); }
    public function orders() { return $this->hasMany(Order::class); }
}
