<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsedItem extends Model
{
    protected $guarded = ['id'];
    use \Illuminate\Database\Eloquent\SoftDeletes;
    protected $casts = ['price' => 'integer', 'sold_at' => 'datetime'];
    public function images() { return $this->hasMany(UsedItemImage::class)->orderBy('sort_order'); }
    public function scopeVisible($q) { return $q->whereIn('status', ['active', 'sold']); }
    public function markSold(): void { $this->update(['status' => 'sold', 'sold_at' => now()]); }
}
