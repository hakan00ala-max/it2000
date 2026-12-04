<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes;
    protected $guarded = ['id'];
    protected $casts = ['published_at' => 'datetime'];
    public function category() { return $this->belongsTo(ArticleCategory::class, 'category_id'); }
    public function scopePublished($q) { return $q->where('status', 'published')->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now())); }
}
