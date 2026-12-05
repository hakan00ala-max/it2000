<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Discount;
use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\OrderNote;
use App\Support\Mobile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Discount codes.
 *
 * - The customer's code is kept in the session and re-checked every time totals are calculated.
 * - A use is counted only when the payment is verified (finalize), inside the payment transaction,
 *   so abandoned unpaid orders never eat a code's limit. The unique key (discount_id, order_id)
 *   stops a repeated bank callback from counting twice.
 * - Canceling a paid order gives the use back.
 */
class DiscountService
{
    /** The gateway needs a payable amount; a code never takes the order below this (Toman). */
    public const MIN_PAYABLE = 1000;

    private const SESSION_KEY = 'discount_code';

    public static function normalize(string $code): string
    {
        return strtoupper(trim(Mobile::digits($code)));
    }

    public function sessionCode(): ?string
    {
        return session(self::SESSION_KEY);
    }

    public function remember(string $code): void
    {
        session()->put(self::SESSION_KEY, self::normalize($code));
    }

    public function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Checks a code against the cart lines and returns [Discount, amount].
     *
     * @param  Collection  $lines  each line: product (Product), qty (int), total (int, after sale price)
     *
     * @throws \RuntimeException with a Persian message for the customer
     */
    public function evaluate(string $code, Collection $lines, ?Customer $customer, bool $lock = false): array
    {
        $code = self::normalize($code);
        $q = Discount::where('code', $code);
        if ($lock) {
            $q->lockForUpdate();
        }
        $d = $q->first();

        if ($code === '' || ! $d || ! $d->is_active) {
            throw new \RuntimeException('کد تخفیف معتبر نیست.');
        }
        if ($d->starts_at && $d->starts_at->isFuture()) {
            throw new \RuntimeException('این کد تخفیف هنوز فعال نشده است.');
        }
        if ($d->ends_at && $d->ends_at->isPast()) {
            throw new \RuntimeException('مهلت استفاده از این کد تخفیف تمام شده است.');
        }
        if ($d->usage_limit !== null && $d->used_count >= $d->usage_limit) {
            throw new \RuntimeException('ظرفیت استفاده از این کد تخفیف تمام شده است.');
        }
        if ($d->usage_limit_per_customer !== null && $customer
            && DiscountUsage::where('discount_id', $d->id)->where('customer_id', $customer->id)->count() >= $d->usage_limit_per_customer) {
            throw new \RuntimeException('شما قبلاً از این کد تخفیف استفاده کرده‌اید.');
        }

        $cartTotal = (int) $lines->sum('total');
        if ($d->min_order_amount && $cartTotal < $d->min_order_amount) {
            throw new \RuntimeException('این کد برای خرید حداقل '.toman($d->min_order_amount).' است.');
        }

        $base = $this->eligibleTotal($d, $lines);
        if ($base <= 0) {
            throw new \RuntimeException('این کد تخفیف شامل کالاهای سبد شما نمی‌شود.');
        }

        $amount = min($d->amountFor($base), max(0, $cartTotal - self::MIN_PAYABLE));
        if ($amount <= 0) {
            throw new \RuntimeException('مبلغ سبد برای استفاده از این کد کافی نیست.');
        }

        return [$d, $amount];
    }

    /** Sum of the lines this discount applies to. No targets = whole cart. */
    private function eligibleTotal(Discount $d, Collection $lines): int
    {
        $targets = $d->targets()->get(['target_type', 'target_id']);
        if ($targets->isEmpty()) {
            return (int) $lines->sum('total');
        }
        $ids = fn (string $type) => $targets->where('target_type', $type)->pluck('target_id')->map(fn ($v) => (int) $v)->all();
        [$products, $categories, $brands] = [$ids('product'), $ids('category'), $ids('brand')];

        return (int) $lines->filter(function ($l) use ($products, $categories, $brands) {
            $p = $l['product'];

            return in_array((int) $p->id, $products, true)
                || in_array((int) $p->category_id, $categories, true)
                || ($p->brand_id && in_array((int) $p->brand_id, $brands, true));
        })->sum('total');
    }

    /**
     * Called inside the payment transaction once the bank confirms the payment.
     * Safe to call twice for the same order.
     */
    public function recordUse(Order $order): void
    {
        if (! $order->discount_id || DiscountUsage::where('order_id', $order->id)->where('discount_id', $order->discount_id)->exists()) {
            return;
        }
        $d = Discount::withTrashed()->lockForUpdate()->find($order->discount_id);
        if (! $d) {
            return;
        }

        $overLimit = $d->usage_limit !== null && $d->used_count >= $d->usage_limit;
        $overCustomer = $d->usage_limit_per_customer !== null
            && DiscountUsage::where('discount_id', $d->id)->where('customer_id', $order->customer_id)->count() >= $d->usage_limit_per_customer;

        DiscountUsage::create([
            'discount_id' => $d->id, 'order_id' => $order->id, 'customer_id' => $order->customer_id,
            'amount' => (int) $order->coupon_amount, 'created_at' => now(),
        ]);
        Discount::withTrashed()->whereKey($d->id)->increment('used_count');

        if ($overLimit || $overCustomer) {
            // The customer has already paid the discounted price; staff decide what to do.
            OrderNote::create(['order_id' => $order->id, 'created_at' => now(),
                'note' => 'هشدار: کد تخفیف «'.$order->discount_code.'» بیش از سقف مجاز استفاده شد (دو پرداخت هم‌زمان). بررسی دستی لازم است.']);
        }
    }

    /** Gives the use back when a paid order is canceled. */
    public function releaseUse(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $usages = DiscountUsage::where('order_id', $order->id)->lockForUpdate()->get();
            foreach ($usages as $u) {
                $u->delete();
                Discount::withTrashed()->whereKey($u->discount_id)->where('used_count', '>', 0)->decrement('used_count');
            }
        });
    }
}
