<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\OrderNote;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\CartService;
use App\Services\Notifier;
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

    /** Creates a payment row, asks the bank for a token and returns the redirect URL. */
    public function start(Order $order, ?int $gatewayId = null): string
    {
        if (! $order->isPayable()) {
            throw new \RuntimeException('این سفارش قابل پرداخت نیست.');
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
        $payment = Payment::create([
            'order_id' => $order->id, 'gateway_id' => $gateway->id, 'amount_toman' => $order->grand_total,
            'amount_sent_to_gateway' => $driver->amount($order->grand_total), 'status' => 'initiated', 'created_at' => now(),
        ]);

        try {
            return $driver->request($payment, $gateway, route('payment.callback', ['code' => $gateway->code]));
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed']);
            DB::table('payment_errors')->insert(['payment_id' => $payment->id, 'gateway_id' => $gateway->id, 'error_code' => 'request', 'message' => mb_substr($e->getMessage(), 0, 250), 'created_at' => now()]);
            throw new \RuntimeException($e instanceof \RuntimeException ? $e->getMessage() : 'اتصال به درگاه ناموفق بود. دوباره تلاش کنید.');
        }
    }

    /**
     * An unpaid order can be paid later from "my orders". Its prices were fixed when it was placed,
     * so refuse it when a price, a product or the discount code has changed since then; otherwise an
     * old order would sell at a price (or a finished sale/discount) the shop no longer offers.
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
        if ($order->discount_id) {
            $d = \App\Models\Discount::find($order->discount_id);
            if (! $d || ! $d->is_active || ($d->ends_at && $d->ends_at->isPast())) {
                throw $stale;
            }
        }
    }

    /** Bank callback. Returns [Order|null, bool paid, string message]. Safe to call twice. */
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
            return [$order, true, 'پرداخت قبلاً تایید شده است.'];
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
            try {
                Telegram::paymentFailed($order, $result->message);
            } catch (\Throwable $e) {
                Log::warning('Telegram failed: '.$e->getMessage());
            }

            return [$order, false, $result->message ?? 'پرداخت ناموفق بود.'];
        }

        $lowStock = $this->finalize($payment->id, $result);
        $order->refresh();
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

    /** @return array<string,int> products that just dropped to/below their low-stock threshold (name => stock left) */
    private function finalize(int $paymentId, VerifyResult $r): array
    {
        return DB::transaction(function () use ($paymentId, $r) {
            $payment = Payment::lockForUpdate()->find($paymentId);
            if ($payment->status === 'success') {
                return [];
            }
            $payment->update(['status' => 'success', 'ref_id' => $r->refId, 'card_pan_masked' => $r->card, 'paid_at' => now(), 'verified_at' => now(), 'tracking_code' => $r->refId]);

            $order = Order::lockForUpdate()->find($payment->order_id);
            if ($order->status !== 'pending_payment') {
                OrderNote::create(['order_id' => $order->id, 'note' => 'هشدار: پرداخت موفق پس از تغییر وضعیت سفارش به «'.$order->statusTitle().'» ثبت شد. بررسی دستی لازم است.', 'created_at' => now()]);

                return [];
            }

            $short = [];
            $low = [];
            $defaultThreshold = (int) setting('low_stock_default', 3);
            foreach ($order->items as $it) {
                if (! $it->product_id) {
                    continue;
                }
                $p = Product::lockForUpdate()->find($it->product_id);
                if (! $p) {
                    continue;
                }
                if ($p->stock_quantity < $it->quantity) {
                    $short[] = $p->name;
                }
                $after = $p->stock_quantity - $it->quantity;
                $threshold = $p->low_stock_threshold ?? $defaultThreshold;
                if ($p->stock_quantity > $threshold && $after <= $threshold) {
                    $low[$p->name] = $after; // only when it crosses the line, so one alert per product
                }
                $p->update(['stock_quantity' => $after]);
                StockMovement::create(['product_id' => $p->id, 'change' => -$it->quantity, 'quantity_after' => $after, 'reason' => 'order', 'order_id' => $order->id, 'created_at' => now()]);
            }

            $order->update(['status' => 'paid', 'payment_status' => 'paid', 'paid_at' => now()]);
            app(\App\Services\DiscountService::class)->recordUse($order);
            OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => 'pending_payment', 'to_status' => 'paid', 'note' => 'پرداخت تایید شد، مرجع '.$r->refId, 'created_at' => now()]);

            if ($short) {
                $order->update(['status' => 'reviewing']);
                OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => 'paid', 'to_status' => 'reviewing', 'note' => 'موجودی کافی نبود: '.implode('، ', $short), 'created_at' => now()]);
                OrderNote::create(['order_id' => $order->id, 'note' => 'موجودی این کالاها کافی نبود: '.implode('، ', $short).' — با مشتری هماهنگ شود.', 'created_at' => now()]);
            }

            // close the customer's cart
            $cart = \App\Models\Cart::where('customer_id', $order->customer_id)->where('status', '!=', 'converted')->latest('id')->first();
            if ($cart) {
                $cart->items()->delete();
                $cart->update(['status' => 'converted', 'followup_status' => 'purchased']);
            }

            return $low;
        });
    }
}
