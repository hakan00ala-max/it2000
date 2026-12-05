<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_visible' => 'boolean'];
    public const LOCATIONS = ['header' => 'منوی بالای سایت', 'footer' => 'لینک‌های فوتر (دسترسی سریع)'];

    public function scopeVisible($q) { return $q->where('is_visible', true)->orderBy('sort_order'); }

    public function scopeIn($q, string $location) { return $q->where('location', $location); }
}
