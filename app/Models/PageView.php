<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['confirmed' => 'boolean'];

    /** Views confirmed by a real browser (see TrackPageView): the only ones that count in stats. */
    public function scopeHuman(Builder $q): Builder
    {
        return $q->where('confirmed', true);
    }
}
