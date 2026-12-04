<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductComment;
use App\Services\Sms\SmsSender;
use App\Support\Telegram;
use Illuminate\Support\Facades\DB;

/** All customer/owner notifications in one place. Failures never break the main flow. */
class Notifier
{
    public function __construct(private SmsSender $sms)
    {
    }

    private function template(string $code, array $vars): ?string
    {
        $body = DB::table('message_templates')->where('code', $code)->where('is_active', true)->value('body');
        if (! $body) {
            return null;
        }
        foreach ($vars as $k => $v) {
            $body = str_replace('{'.$k.'}', (string) $v, $body);
        }

        return $body;
    }

    public function paymentConfirmed(Order $order): void
    {
        $order->loadMissing('customer', 'shippingMethod');
        if ($text = $this->template('payment_confirmed', ['order_number' => $order->order_number, 'amount' => num($order->grand_total)])) {
            $this->sms->sendText($order->customer->mobile, $text, 'payment_confirmed');
        }
        Telegram::orderPaid($order);
    }

    public function orderShipped(Order $order, ?string $tracking): void
    {
        $order->loadMissing('customer');
        if ($text = $this->template('order_shipped', ['order_number' => $order->order_number, 'tracking_code' => $tracking ?: '—'])) {
            $this->sms->sendText($order->customer->mobile, $text, 'order_shipped');
        }
    }

    public function newComment(ProductComment $c): void
    {
        if (\App\Models\Setting::get('telegram_on_new_comment') === '1') {
            Telegram::send("نظر جدید برای تایید\nمحصول: ".optional($c->product)->name."\nامتیاز: ".$c->rating." از ۵\n".mb_substr($c->body, 0, 200));
        }
    }
}
