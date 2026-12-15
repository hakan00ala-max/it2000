<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderNote;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\CartService;
use App\Services\Notifier;
use App\Services\StockService;
use App\Support\Money;
use App\Support\Telegram;
use App\Services\Payment\Gateways\TestGateway;
use App\Services\Payment\Gateways\UnsupportedGateway;
use App\Services\Payment\Gateways\ZarinpalGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function driver(PaymentGateway $g): GatewayDriver
    {
        return match ($g->code) {
            'zarinpal' => new ZarinpalGateway(),
            // the fake bank must never take orders on the live site, even if its row was copied over
            'test' => app()->environment('local', 'testing') ? new TestGateway() : new UnsupportedGateway(),
            default => new UnsupportedGateway(),
        };
    }

    public function activeGateways()
    {
        return PaymentGateway::where('is_active', true)
            ->when(! app()->environment('local', 'testing'), fn ($q) => $q->where('code', '!=', 'test'))
            ->orderByDesc('is_default')->orderBy('sort_order')->get();
    }

    /**
     * Reserves the order's items (StockService::reserve, inside a transaction with the products locked),
     * creates a payment row, asks the bank for a token and returns the redirect URL.
     * Used both right after checkout and from "my orders".
     */
    public function start(Order $order, ?int $gatewayId = null): string
    {
        if (! $order->isPayable()) {
            throw new \RuntimeException($order->status === 'pending_payment' && $order->isPaymentExpired() ? Order::EXPIRED_TEXT : 'این سفارش قابل پرداخت نیست.');
        }
        if (\App\Support\SiteSwitch::paymentsPaused()) {
            throw new \RuntimeException(\App\Support\SiteSwitch::paymentsPausedText());
        }
        $this->assertStillValid($order);
        $gateway = $gatewayId
            ? PaymentGateway::where('is_active', true)->find($gatewayId)
            : $this->activeGateways()->first();
        if (! $gateway) {
            throw new \RuntimeException('در حال حاضر درگاه پرداخت فعالی وجود ندارد.');
        }

        $driver = $this->driver($gateway);
        $payment = DB::transaction(function () use ($order, $gateway, $driver) {
            $order = app(StockService::class)->reserve($order, StockService::reservationMinutes($gateway->code));

            return Payment::create([
                'order_id' => $order->id, 'gateway_id' => $gateway->id, 'amount_toman' => $order->grand_total,
                'amount_sent_to_gateway' => $driver->amount($order->grand_total), 'status' => 'initiated', 'created_at' => now(),
            ]);
        });

        try {
            return $driver->request($payment, $gateway, route('payment.callback', ['code' => $gateway->code]));
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed']);
            app(StockService::class)->releaseAfterAttempt($payment);
            DB::table('payment_errors')->insert(['payment_id' => $payment->id, 'gateway_id' => $gateway->id, 'error_code' => 'request', 'message' => mb_substr($e->getMessage(), 0, 250), 'created_at' => now()]);
            throw new \RuntimeException($e instanceof \RuntimeException ? $e->getMessage() : 'اتصال به درگاه ناموفق بود. دوباره تلاش کنید.');
        }
    }

    /**
     * An unpaid order can be paid later from "my orders". Its prices were fixed when it was placed,
     * so refuse it when a price, a product or the discount code has changed since then; otherwise an
     * old order would sell at a price (or a finished sale/discount) the shop no longer offers.
     * Also refuses it when other customers' purchases/reservations left too little stock (a quick check
     * for a clear message; the binding check runs with the products locked in StockService::reserve).
     */
    public function assertStillValid(Order $order): void
    {
        $stale = new \RuntimeException('قیمت یا شرایط کالاهای این سفارش تغییر کرده است. لطفاً از سبد خرید دوباره سفارش دهید.');
        $order->loadMissing('items');
        foreach ($order->items as $it) {
            $p = $it->product_id ? Product::find($it->product_id) : null;
            if (! $p || $p->status !== 'active' || ! $p->is_sellable) {
                throw $stale;
            }
            if ((int) $p->currentPrice() !== (int) ($it->unit_sale_price ?? $it->unit_price)) {
                throw $stale;
            }
        }
        $stock = app(StockService::class);
        $need = $order->items->whereNotNull('product_id')->groupBy('product_id')->map(fn ($g) => (int) $g->sum('quantity'));
        $held = $stock->reserved($need->keys()->all(), $order->customer_id);
        foreach ($need as $pid => $qty) {
            $p = Product::find($pid);
            $left = max(0, (int) $p->stock_quantity - ($held[$pid] ?? 0));
            if ($left < $qty) {
                throw new \RuntimeException(StockService::shortText($p, $left, $held[$pid] ?? 0).' لطفاً سبد خرید را بررسی کنید.');
            }
        }
        if ($order->discount_id) {
            $d = \App\Models\Discount::find($order->discount_id);
            if (! $d || ! $d->is_active || ($d->ends_at && $d->ends_at->isPast())) {
                throw $stale;
            }
        }
    }

    /**
     * Bank callback. Returns [Order|null, bool ok, string message]; ok = the payment went through AND became a
     * normal paid order (false for a failed payment and for a verified payment with a payment issue, whose
     * message then tells the customer what happens to the money). Safe to call twice: a payment that is
     * already "success" is never finalized again, so stock is reduced at most once.
     */
    public function handleCallback(string $code, array $input): array
    {
        $gateway = PaymentGateway::where('code', $code)->first();
        if (! $gateway) {
            return [null, false, 'درگاه نامعتبر است.'];
        }
        $driver = $this->driver($gateway);
        $authority = $driver->authorityFrom($input);
        $payment = $authority ? Payment::with('order')->where('authority', $authority)->where('gateway_id', $gateway->id)->first() : null;
        if (! $payment) {
            return [null, false, 'پرداخت پیدا نشد.'];
        }
        $order = $payment->order;

        if ($payment->status === 'success') {
            $issue = $this->issueFor($payment, $order);

            return [$order, $issue === null, $issue ?? 'پرداخت قبلاً تایید شده است.'];
        }

        try {
            $result = $driver->verify($payment, $gateway, $input);
        } catch (\Throwable $e) {
            Log::error('Payment verify error: '.$e->getMessage());
            $result = new VerifyResult(false, null, null, 'exception', 'خطا در تایید پرداخت. اگر مبلغ از حساب شما کم شده، با پشتیبانی تماس بگیرید.');
        }

        if (! $result->ok) {
            $payment->update(['status' => 'failed']);
            DB::table('payment_errors')->insert(['payment_id' => $payment->id, 'gateway_id' => $gateway->id, 'error_code' => $result->errorCode, 'message' => mb_substr((string) $result->message, 0, 250), 'created_at' => now()]);
            if ($order->payment_status !== 'paid') {
                $order->update(['payment_status' => 'failed']);
            }
            app(StockService::class)->releaseAfterAttempt($payment); // the items go back on sale for others
            try {
                Telegram::paymentFailed($order, $result->message);
            } catch (\Throwable $e) {
                Log::warning('Telegram failed: '.$e->getMessage());
            }

            return [$order, false, $result->message ?? 'پرداخت ناموفق بود.'];
        }

        [$issue, $lowStock] = $this->finalize($payment->id, $result);
        $order->refresh();
        $payment->refresh();
        if ($issue) {
            Log::warning('Payment issue '.$issue.' on order '.$order->order_number.' (payment '.$payment->id.', ref '.$payment->ref_id.')');
            try {
                Telegram::paymentIssue($order, $payment, $issue);
            } catch (\Throwable $e) {
                Log::warning('Telegram failed: '.$e->getMessage());
            }

            return [$order, false, Order::PAYMENT_ISSUES[$issue][1]];
        }
        try {
            app(Notifier::class)->paymentConfirmed($order);
            if ($lowStock) {
                Telegram::lowStock($lowStock);
            }
        } catch (\Throwable $e) {
            Log::warning('Notifier failed: '.$e->getMessage());
        }

        return [$order, true, 'پرداخت با موفقیت انجام شد.'];
    }

    /** Customer text for a repeated callback of a payment that already succeeded with a problem, or null. */
    private function issueFor(Payment $payment, Order $order): ?string
    {
        if (! $order->payment_issue) {
            return null;
        }
        if ($order->payment_issue === 'duplicate_payment') {
            $first = Payment::where('order_id', $order->id)->where('status', 'success')->orderBy('paid_at')->orderBy('id')->value('id');

            return (int) $first === (int) $payment->id ? null : Order::PAYMENT_ISSUES['duplicate_payment'][1];
        }

        return $order->paymentIssueText();
    }

    /**
     * Turns a verified payment into a paid order, inside one transaction. Lock order: payment, products, order
     * (products before the order, like OrderService::place and StockService::reserve).
     *
     * - normal: stock is reduced once, the reservation is released, the cart is closed.
     * - the order was canceled/expired before the money arrived: payment_status becomes "paid" (so staff can
     *   refund it from the panel), stock is NOT touched, issue "order_canceled".
     * - not enough sellable stock any more (stock minus other customers' active reservations): nothing is
     *   taken from stock (it never goes negative), the order goes to "reviewing", issue "out_of_stock".
     * - a second successful payment for an order that is already paid: issue "duplicate_payment", stock untouched.
     *
     * @return array{0: ?string, 1: array<string,int>} [payment issue code or null, products that just crossed their low-stock threshold]
     */
    private function finalize(int $paymentId, VerifyResult $r): array
    {
        return DB::transaction(function () use ($paymentId, $r) {
            $payment = Payment::lockForUpdate()->find($paymentId);
            if ($payment->status === 'success') {
                return [null, []];
            }
            $items = OrderItem::where('order_id', $payment->order_id)->get();
            $need = [];
            foreach ($items as $it) {
                $need[$it->product_id ?? 0] = ($need[$it->product_id ?? 0] ?? 0) + (int) $it->quantity;
            }
            ksort($need);
            $products = Product::whereIn('id', array_keys($need))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $order = Order::lockForUpdate()->find($payment->order_id);

            $payment->update(['status' => 'success', 'ref_id' => $r->refId, 'card_pan_masked' => $r->card, 'paid_at' => now(), 'verified_at' => now(), 'tracking_code' => $r->refId]);
            $note = fn (string $text) => OrderNote::create(['order_id' => $order->id, 'note' => $text, 'created_at' => now()]);
            $refText = 'مرجع '.$r->refId.'، مبلغ '.Money::format($payment->amount_toman).' تومان';

            if ($order->payment_status === 'paid') {
                $order->update(['payment_issue' => $order->payment_issue ?? 'duplicate_payment']);
                $note('هشدار: پرداخت دوم برای سفارشی که قبلاً پرداخت شده بود رسید ('.$refText.'). از موجودی کم نشد؛ مبلغ اضافه را بازپرداخت کنید.');

                return ['duplicate_payment', []];
            }

            if ($order->status !== 'pending_payment') {
                $order->update(['payment_status' => 'paid', 'paid_at' => now(), 'payment_issue' => 'order_canceled', 'stock_reserved_until' => null]);
                $note('هشدار: پرداخت موفق پس از تغییر وضعیت سفارش به «'.$order->statusTitle().'» رسید ('.$refText.'). از موجودی کم نشد. مبلغ را از بخش «ثبت بازپرداخت» برگردانید یا با مشتری هماهنگ کنید.');

                return ['order_canceled', []];
            }

            // other customers' active reservations come first; this order's own reservation (if still active) is ignored
            $held = app(StockService::class)->reserved(array_keys($need), null, $order->id);
            $short = [];
            foreach ($need as $pid => $qty) {
                $p = $products->get($pid);
                if (! $p || (int) $p->stock_quantity - ($held[$pid] ?? 0) < $qty) {
                    $short[] = $p->name ?? $items->firstWhere('product_id', $pid ?: null)?->product_name ?? '؟';
                }
            }

            if ($short) {
                $order->update(['status' => 'reviewing', 'payment_status' => 'paid', 'paid_at' => now(), 'payment_issue' => 'out_of_stock', 'stock_reserved_until' => null]);
                app(\App\Services\DiscountService::class)->recordUse($order);
                OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => 'pending_payment', 'to_status' => 'reviewing', 'note' => 'پرداخت تایید شد، '.$refText.'؛ موجودی کافی نبود: '.implode('، ', $short), 'created_at' => now()]);
                $note('هشدار: پرداخت رسید ولی موجودی این کالاها کافی نبود: '.implode('، ', $short).'. از موجودی چیزی کم نشد. با مشتری هماهنگ کنید یا سفارش را لغو و مبلغ را بازپرداخت کنید.');

                return ['out_of_stock', []];
            }

            $low = [];
            $defaultThreshold = (int) setting('low_stock_default', 3);
            foreach ($need as $pid => $qty) {
                $p = $products->get($pid);
                $after = (int) $p->stock_quantity - $qty;
                $threshold = $p->low_stock_threshold ?? $defaultThreshold;
                if ($p->stock_quantity > $threshold && $after <= $threshold) {
                    $low[$p->name] = $after; // only when it crosses the line, so one alert per product
                }
                $p->update(['stock_quantity' => $after]);
                StockMovement::create(['product_id' => $p->id, 'change' => -$qty, 'quantity_after' => $after, 'reason' => 'order', 'order_id' => $order->id, 'created_at' => now()]);
            }

            $order->update(['status' => 'paid', 'payment_status' => 'paid', 'paid_at' => now(), 'stock_reserved_until' => null]);
            app(\App\Services\DiscountService::class)->recordUse($order);
            OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => 'pending_payment', 'to_status' => 'paid', 'note' => 'پرداخت تایید شد، مرجع '.$r->refId, 'created_at' => now()]);

            // close the customer's cart
            $cart = \App\Models\Cart::where('customer_id', $order->customer_id)->where('status', '!=', 'converted')->latest('id')->first();
            if ($cart) {
                $cart->items()->delete();
                $cart->update(['status' => 'converted', 'followup_status' => 'purchased']);
            }

            return [null, $low];
        });
    }
}
