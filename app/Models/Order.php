<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    /** status => [Persian title, badge class] */
    public const STATUSES = [
        'pending_payment' => ['در انتظار پرداخت', 'b-warn'],
        'paid' => ['پرداخت‌شده', 'b-info'],
        'reviewing' => ['در حال بررسی', 'b-info'],
        'preparing' => ['در حال آماده‌سازی', 'b-info'],
        'ready_to_ship' => ['آماده ارسال', 'b-info'],
        'shipped' => ['ارسال‌شده', 'b-info'],
        'ready_for_pickup' => ['آماده تحویل حضوری', 'b-info'],
        'delivered' => ['تحویل‌شده', 'b-ok'],
        'canceled' => ['لغوشده', 'b-bad'],
        'refunded' => ['بازپرداخت‌شده', 'b-bad'],
    ];

    /** statuses staff may set by hand (paid / canceled / refunded have their own flows) */
    public const MANUAL_STATUSES = ['reviewing', 'preparing', 'ready_to_ship', 'shipped', 'ready_for_pickup', 'delivered'];

    protected $guarded = ['id'];
    protected $casts = ['subtotal' => 'integer', 'discount_total' => 'integer', 'tax_total' => 'integer', 'grand_total' => 'integer', 'coupon_amount' => 'integer', 'paid_at' => 'datetime', 'client_info' => 'array'];

    public function items() { return $this->hasMany(OrderItem::class); }
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function shippingMethod() { return $this->belongsTo(ShippingMethod::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function histories() { return $this->hasMany(OrderStatusHistory::class)->orderBy('id'); }
    public function notes() { return $this->hasMany(OrderNote::class)->orderByDesc('id'); }
    public function shipment() { return $this->hasOne(Shipment::class); }
    public function refunds() { return $this->hasMany(Refund::class); }
    public function assignedStaff() { return $this->belongsTo(StaffUser::class, 'assigned_staff_id'); }
    public function discount() { return $this->belongsTo(Discount::class)->withTrashed(); }
    public function discountUsages() { return $this->hasMany(DiscountUsage::class); }

    public function statusTitle(): string { return self::STATUSES[$this->status][0] ?? $this->status; }
    public function statusBadge(): string { return self::STATUSES[$this->status][1] ?? 'b-gray'; }
    public function isPayable(): bool { return $this->status === 'pending_payment'; }
}
