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

    /**
     * A verified payment that could not become a normal paid order (orders.payment_issue).
     * code => [title for staff, text for the customer]. Stock is never reduced for these; staff refund from the panel.
     */
    public const PAYMENT_ISSUES = [
        'order_canceled' => ['پرداخت پس از لغو سفارش رسید', 'پرداخت شما انجام شد، ولی این سفارش پیش از رسیدن پرداخت لغو شده بود (مثلاً مهلت پرداختش تمام شده بود). مبلغ پرداختی به حساب شما برگردانده می‌شود و همکاران ما برای هماهنگی با شما تماس می‌گیرند.'],
        'out_of_stock' => ['پرداخت رسید ولی موجودی کافی نبود', 'پرداخت شما انجام شد، ولی تا رسیدن پرداخت موجودی برخی کالاهای این سفارش تمام شده بود. همکاران ما برای هماهنگی یا بازگرداندن مبلغ با شما تماس می‌گیرند.'],
        'duplicate_payment' => ['پرداخت تکراری برای سفارشی که قبلاً پرداخت شده بود', 'این سفارش پیش‌تر پرداخت شده بود و این پرداخت اضافه است. مبلغ اضافه به حساب شما برگردانده می‌شود.'],
    ];

    public const EXPIRED_TEXT = 'مهلت پرداخت این سفارش تمام شده است. لطفاً از سبد خرید دوباره سفارش دهید.';

    protected $guarded = ['id'];
    protected $casts = ['subtotal' => 'integer', 'discount_total' => 'integer', 'tax_total' => 'integer', 'grand_total' => 'integer', 'coupon_amount' => 'integer', 'paid_at' => 'datetime', 'stock_reserved_until' => 'datetime', 'client_info' => 'array'];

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

    /** Hours after placing in which an unpaid order can still be paid (config it2000.orders.pay_within_hours). */
    public static function payWithinHours(): int { return max(1, (int) config('it2000.orders.pay_within_hours', 24)); }
    public function paymentDeadline(): ?\Illuminate\Support\Carbon { return $this->created_at?->copy()->addHours(self::payWithinHours()); }
    public function isPaymentExpired(): bool { return $this->paymentDeadline() !== null && $this->paymentDeadline()->isPast(); }

    /** Unpaid, not canceled and still inside its payment deadline (checked live, not by the scheduler). */
    public function isPayable(): bool
    {
        return $this->status === 'pending_payment' && $this->payment_status !== 'paid' && ! $this->isPaymentExpired();
    }

    /** Are this order's items held for it right now (the customer is at the bank)? */
    public function hasActiveReservation(): bool
    {
        return $this->status === 'pending_payment' && $this->payment_status !== 'paid' && $this->stock_reserved_until?->isFuture() === true;
    }

    public function paymentIssueTitle(): ?string { return $this->payment_issue ? (self::PAYMENT_ISSUES[$this->payment_issue][0] ?? $this->payment_issue) : null; }
    public function paymentIssueText(): ?string { return $this->payment_issue ? (self::PAYMENT_ISSUES[$this->payment_issue][1] ?? null) : null; }
}
