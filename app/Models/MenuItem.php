<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_visible' => 'boolean'];
    public function scopeVisible($q) { return $q->where('is_visible', true)->orderBy('sort_order'); }
}
