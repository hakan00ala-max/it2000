<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginAttempt extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['success' => 'boolean', 'created_at' => 'datetime'];
}
