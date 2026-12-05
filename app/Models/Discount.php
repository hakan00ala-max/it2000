<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Discount extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = [
        'value' => 'integer', 'max_discount_amount' => 'integer', 'min_order_amount' => 'integer',
        'usage_limit' => 'integer', 'usage_limit_per_customer' => 'integer', 'used_count' => 'integer',
        'is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime',
    ];

    public function targets() { return $this->hasMany(DiscountTarget::class); }
    public function usages() { return $this->hasMany(DiscountUsage::class); }
    public function creator() { return $this->belongsTo(StaffUser::class, 'created_by'); }

    public function scopeUsable($q)
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(fn ($w) => $w->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    /** Toman amount this discount takes off a given subtotal. */
    public function amountFor(int $subtotal): int
    {
        if ($this->min_order_amount && $subtotal < $this->min_order_amount) {
            return 0;
        }
        $amount = $this->type === 'percent' ? intdiv($subtotal * $this->value, 100) : $this->value;
        if ($this->max_discount_amount) {
            $amount = min($amount, $this->max_discount_amount);
        }

        return min($amount, $subtotal);
    }
}
