<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class License extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes;
    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'boolean', 'issued_at' => 'date', 'expires_at' => 'date'];
}
