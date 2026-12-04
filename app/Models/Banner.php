<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'show_timer' => 'boolean', 'is_dismissible' => 'boolean', 'is_active' => 'boolean'];
    /** The single promo banner currently visible on the home page (switch on + inside schedule). */
    public static function activePromo(): ?self
    {
        return static::query()->where('type', 'promo')->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->latest('updated_at')->first();
    }
}
