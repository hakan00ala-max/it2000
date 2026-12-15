<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderNote;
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
     * Shipping is post-paid and never part of the totals. Nothing is reserved here: the items are reserved
     * only when the customer is sent to the bank (StockService::reserve) and stock is reduced only after a
     * verified payment. The check below uses sellable stock (stock minus other customers' reservations).
     */
    public function place(Customer $customer, array $addr, ShippingMethod $ship, ?string $note = null, ?string $couponCode = null, array $client = []): Order
    {
        $cart = $this->cart->current();
        if (! $cart || $cart->items()->count() === 0) {
            throw new \RuntimeException('سبد خرید خالی است.');
        }
        if (! $ship->is_active) {
            throw new \RuntimeException('روش دریافت انتخاب‌شده فعال نیست.');
        }

        return DB::transaction(function () use ($cart, $customer, $addr, $ship, $note, $couponCode, $client) {
            $items = $cart->items()->get();
            $products = Product::whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $held = app(StockService::class)->reserved($products->keys()->all(), $customer->id);

            $subtotal = 0;
            $total = 0;
            $rows = [];
            $lines = collect();
            foreach ($items as $it) {
                $p = $products->get($it->product_id);
                if (! $p || $p->status !== 'active' || ! $p->is_sellable) {
                    throw new \RuntimeException('کالای «'.($p->name ?? '؟').'» دیگر قابل خرید نیست. سبد را بررسی کنید.');
                }
                $left = max(0, (int) $p->stock_quantity - ($held[$p->id] ?? 0));
                if ($left < $it->quantity) {
                    throw new \RuntimeException(StockService::shortText($p, $left, $held[$p->id] ?? 0));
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

            // An unpaid order with exactly the same items (e.g. the bank payment failed and the customer
            // pressed "pay" again from the cart) is reused instead of creating a duplicate order.
            $pending = $this->reusableOrder($customer, $rows);

            // discount code: checked again here with the discount row locked.
            // The code is removed from the session once an order is placed, so a reused order keeps its own code.
            $discount = null;
            $coupon = 0;
            $code = $couponCode ?: $pending?->discount_code;
            if ($code) {
                try {
                    [$discount, $coupon] = app(DiscountService::class)->evaluate($code, $lines, $customer, true);
                } catch (\RuntimeException $e) {
                    if ($couponCode) {
                        throw $e;
                    }
                    // the old order's code is no longer valid: place a fresh order without it
                    $pending = null;
                }
            }
            $total -= $coupon;

            $tax = \App\Models\Setting::get('tax_enabled') === '1' ? (int) round($total * ((float) \App\Models\Setting::get('tax_percent', 9)) / 100) : 0;

            if ($pending && $pending->grand_total === $total + $tax && $pending->subtotal === $subtotal
                && (int) $pending->discount_id === (int) $discount?->id && (int) $pending->coupon_amount === $coupon) {
                $pending->update([
                    'shipping_method_id' => $ship->id,
                    'ship_receiver_name' => $addr['receiver_name'], 'ship_receiver_mobile' => $addr['receiver_mobile'],
                    'ship_province' => $addr['province'], 'ship_city' => $addr['city'], 'ship_address' => $addr['address'],
                    'ship_postal_code' => $addr['postal_code'] ?? null, 'ship_lat' => $addr['lat'] ?? null, 'ship_lng' => $addr['lng'] ?? null,
                'customer_note' => $note, 'client_ip' => $client['ip'] ?? null, 'client_info' => $client['info'] ?? null,
                ]);
                OrderNote::create(['order_id' => $pending->id, 'note' => 'مشتری بعد از پرداخت ناموفق دوباره از سبد خرید اقدام کرد؛ همین سفارش دوباره استفاده شد.', 'created_at' => now()]);

                return $pending;
            }

            $order = Order::create([
                'order_number' => 'TMP'.Str::random(12),
                'customer_id' => $customer->id,
                'status' => 'pending_payment', 'payment_status' => 'unpaid',
                'subtotal' => $subtotal, 'discount_total' => $subtotal - $total, 'tax_total' => $tax, 'grand_total' => $total + $tax,
                'discount_id' => $discount?->id, 'discount_code' => $discount?->code, 'coupon_amount' => $coupon,
                'shipping_method_id' => $ship->id,
                'ship_receiver_name' => $addr['receiver_name'], 'ship_receiver_mobile' => $addr['receiver_mobile'],
                'ship_province' => $addr['province'], 'ship_city' => $addr['city'], 'ship_address' => $addr['address'],
                'ship_postal_code' => $addr['postal_code'] ?? null, 'ship_lat' => $addr['lat'] ?? null, 'ship_lng' => $addr['lng'] ?? null,
                'customer_note' => $note, 'client_ip' => $client['ip'] ?? null, 'client_info' => $client['info'] ?? null,
            ]);
            $order->update(['order_number' => 'IT-'.(10000 + $order->id)]);
            $order->items()->createMany($rows);
            OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => null, 'to_status' => 'pending_payment', 'note' => 'ثبت سفارش', 'created_at' => now()]);

            return $order;
        });
    }

    /**
     * The customer's latest unpaid order whose items, quantities and prices match $rows exactly, or null.
     * Must run inside the place() transaction (the order row is locked).
     */
    private function reusableOrder(Customer $customer, array $rows): ?Order
    {
        $order = Order::with('items')->where('customer_id', $customer->id)
            ->where('status', 'pending_payment')->where('payment_status', '!=', 'paid')
            ->where('created_at', '>', now()->subHours(Order::payWithinHours())->addMinutes(30)) // not about to expire
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'success'))
            ->latest('id')->lockForUpdate()->first();
        if (! $order) {
            return null;
        }

        $key = fn ($r) => $r['product_id'].':'.$r['quantity'].':'.$r['unit_price'].':'.($r['unit_sale_price'] ?? '-');
        $want = collect($rows)->map($key)->sort()->values()->all();
        $have = $order->items->map(fn ($i) => $key($i->only(['product_id', 'quantity', 'unit_price', 'unit_sale_price'])))->sort()->values()->all();

        return $want === $have ? $order : null;
    }

    /**
     * Cancels unpaid orders whose payment deadline (Order::payWithinHours after placing) has passed and that
     * are not being paid right now. Run by the scheduler; correctness does not depend on it (isPayable()
     * already refuses an expired order and an expired reservation no longer holds stock).
     * A payment that still arrives later is handled by PaymentService (order_canceled issue + refund).
     */
    public function expireUnpaid(): int
    {
        $ids = Order::where('status', 'pending_payment')->where('payment_status', '!=', 'paid')
            ->where('created_at', '<=', now()->subHours(Order::payWithinHours()))
            ->where(fn ($q) => $q->whereNull('stock_reserved_until')->orWhere('stock_reserved_until', '<=', now()))
            ->pluck('id');
        $done = 0;
        foreach ($ids as $id) {
            $done += DB::transaction(function () use ($id) {
                $o = Order::lockForUpdate()->find($id);
                if (! $o || $o->status !== 'pending_payment' || $o->payment_status === 'paid' || ! $o->isPaymentExpired()
                    || ($o->stock_reserved_until && $o->stock_reserved_until->isFuture())) {
                    return 0;
                }
                $o->update(['stock_reserved_until' => null]);
                app(DiscountService::class)->releaseUse($o);
                $this->changeStatus($o, 'canceled', null, 'لغو خودکار: مهلت پرداخت تمام شد');

                return 1;
            });
        }

        return $done;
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
