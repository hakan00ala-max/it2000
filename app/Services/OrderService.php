<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ShippingMethod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(private CartService $cart)
    {
    }

    /**
     * Creates a pending order from the current cart. Prices are re-read from the database inside the transaction.
     * Shipping is post-paid and never part of the totals. Stock is reduced only after verified payment.
     */
    public function place(Customer $customer, array $addr, ShippingMethod $ship, ?string $note = null, ?string $couponCode = null): Order
    {
        $cart = $this->cart->current();
        if (! $cart || $cart->items()->count() === 0) {
            throw new \RuntimeException('سبد خرید خالی است.');
        }
        if (! $ship->is_active) {
            throw new \RuntimeException('روش دریافت انتخاب‌شده فعال نیست.');
        }

        return DB::transaction(function () use ($cart, $customer, $addr, $ship, $note, $couponCode) {
            $items = $cart->items()->get();
            $products = Product::whereIn('id', $items->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $total = 0;
            $rows = [];
            $lines = collect();
            foreach ($items as $it) {
                $p = $products->get($it->product_id);
                if (! $p || $p->status !== 'active' || ! $p->is_sellable) {
                    throw new \RuntimeException('کالای «'.($p->name ?? '؟').'» دیگر قابل خرید نیست. سبد را بررسی کنید.');
                }
                if ($p->stock_quantity < $it->quantity) {
                    throw new \RuntimeException('موجودی «'.$p->name.'» کافی نیست (موجود: '.fa($p->stock_quantity).').');
                }
                $unit = $p->currentPrice();
                $subtotal += $p->price * $it->quantity;
                $total += $unit * $it->quantity;
                $rows[] = [
                    'product_id' => $p->id, 'product_name' => $p->name, 'unit_price' => $p->price,
                    'unit_sale_price' => $p->hasActiveSale() ? $p->sale_price : null,
                    'quantity' => $it->quantity, 'line_total' => $unit * $it->quantity,
                ];
                $lines->push(['product' => $p, 'qty' => $it->quantity, 'total' => $unit * $it->quantity]);
            }

            // discount code: checked again here with the discount row locked
            $discount = null;
            $coupon = 0;
            if ($couponCode) {
                [$discount, $coupon] = app(DiscountService::class)->evaluate($couponCode, $lines, $customer, true);
            }
            $total -= $coupon;

            $tax = \App\Models\Setting::get('tax_enabled') === '1' ? (int) round($total * ((float) \App\Models\Setting::get('tax_percent', 9)) / 100) : 0;

            $order = Order::create([
                'order_number' => 'TMP'.Str::random(12),
                'customer_id' => $customer->id,
                'status' => 'pending_payment', 'payment_status' => 'unpaid',
                'subtotal' => $subtotal, 'discount_total' => $subtotal - $total, 'tax_total' => $tax, 'grand_total' => $total + $tax,
                'discount_id' => $discount?->id, 'discount_code' => $discount?->code, 'coupon_amount' => $coupon,
                'shipping_method_id' => $ship->id,
                'ship_receiver_name' => $addr['receiver_name'], 'ship_receiver_mobile' => $addr['receiver_mobile'],
                'ship_province' => $addr['province'], 'ship_city' => $addr['city'], 'ship_address' => $addr['address'],
                'ship_postal_code' => $addr['postal_code'] ?? null, 'customer_note' => $note,
            ]);
            $order->update(['order_number' => 'IT-'.(10000 + $order->id)]);
            $order->items()->createMany($rows);
            OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => null, 'to_status' => 'pending_payment', 'note' => 'ثبت سفارش', 'created_at' => now()]);

            return $order;
        });
    }

    /** Staff status change with history. */
    public function changeStatus(Order $order, string $to, ?int $staffId = null, ?string $note = null): void
    {
        $from = $order->status;
        if ($from === $to) {
            return;
        }
        $order->update(['status' => $to]);
        OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => $from, 'to_status' => $to, 'staff_id' => $staffId, 'note' => $note, 'created_at' => now()]);
    }
}
