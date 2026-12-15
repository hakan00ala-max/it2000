<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends notifications to the shop owner's Telegram chat.
 * Token / chat id come from Settings (token is stored encrypted).
 * If the host cannot reach api.telegram.org, set "telegram_proxy_url" to a relay base URL.
 * Never throws: a failed notification must not break checkout.
 */
class Telegram
{
    public static function send(string $text): bool
    {
        if (Setting::get('telegram_enabled') !== '1') {
            return false;
        }
        $token = Setting::get('telegram_bot_token');
        $chat = Setting::get('telegram_chat_id');
        if (! $token || ! $chat) {
            return false;
        }

        $base = rtrim((string) (Setting::get('telegram_proxy_url') ?: 'https://api.telegram.org'), '/');

        try {
            $res = Http::timeout(8)->asForm()->post("$base/bot{$token}/sendMessage", [
                'chat_id' => $chat,
                'text' => $text,
                'disable_web_page_preview' => true,
            ]);

            return $res->successful();
        } catch (\Throwable $e) {
            // log without the token (the URL contains it)
            Log::warning('Telegram notification failed: '.preg_replace('/bot[^\/]+/', 'bot***', $e->getMessage()));

            return false;
        }
    }

    /** Sends a test message ignoring the "enabled" switch. Returns an error text or null on success. */
    public static function test(): ?string
    {
        $token = Setting::get('telegram_bot_token');
        $chat = Setting::get('telegram_chat_id');
        if (! $token || ! $chat) {
            return 'توکن یا شناسه چت وارد نشده است.';
        }
        $base = rtrim((string) (Setting::get('telegram_proxy_url') ?: 'https://api.telegram.org'), '/');
        try {
            $res = Http::timeout(10)->asForm()->post("$base/bot{$token}/sendMessage", ['chat_id' => $chat, 'text' => 'پیام آزمایشی از فروشگاه IT2000 ✅']);

            return $res->successful() ? null : 'تلگرام خطا داد: '.(data_get($res->json(), 'description') ?? $res->status());
        } catch (\Throwable $e) {
            return 'اتصال به تلگرام برقرار نشد (احتمالاً فیلتر است). آدرس واسط را وارد کنید.';
        }
    }

    /** Call this only after the payment has been VERIFIED server-side. */
    public static function orderPaid(Order $order): bool
    {
        if (Setting::get('telegram_on_paid_order') !== '1') {
            return false;
        }

        return static::send(implode("\n", [
            'سفارش جدید پرداخت شد',
            'شماره سفارش: '.$order->order_number,
            'مبلغ: '.Money::format($order->grand_total).' تومان',
            'مشتری: '.trim(($order->customer->first_name ?? '').' '.($order->customer->last_name ?? '')),
            'روش تحویل: '.optional($order->shippingMethod)->title,
        ]));
    }

    /** @param array<string,int> $items product name => stock left */
    public static function lowStock(array $items): bool
    {
        if (! $items || Setting::get('telegram_on_low_stock') !== '1') {
            return false;
        }
        $lines = ['⚠️ موجودی این کالاها کم شد'];
        foreach ($items as $name => $left) {
            $lines[] = '• '.$name.': '.($left > 0 ? $left.' عدد مانده' : 'تمام شد');
        }

        return static::send(implode("\n", $lines));
    }

    public static function paymentFailed(Order $order, ?string $reason): bool
    {
        if (Setting::get('telegram_on_failed_payment') !== '1') {
            return false;
        }
        $order->loadMissing('customer');

        return static::send(implode("\n", array_filter([
            '❌ پرداخت ناموفق',
            'شماره سفارش: '.$order->order_number,
            'مبلغ: '.Money::format($order->grand_total).' تومان',
            'مشتری: '.trim(($order->customer->first_name ?? '').' '.($order->customer->last_name ?? '')).' '.($order->customer->mobile ?? ''),
            $reason ? 'علت: '.mb_substr($reason, 0, 200) : null,
        ])));
    }

    /**
     * A verified payment that could not become a normal paid order (canceled order, no stock, double payment).
     * Sent whenever Telegram is on, whatever the other alert switches say: money has to go back to someone.
     */
    public static function paymentIssue(Order $order, \App\Models\Payment $payment, string $issue): bool
    {
        $order->loadMissing('customer');

        return static::send(implode("\n", array_filter([
            '🚨 پرداخت نیاز به بررسی دارد: '.(Order::PAYMENT_ISSUES[$issue][0] ?? $issue),
            'شماره سفارش: '.$order->order_number.' (وضعیت: '.$order->statusTitle().')',
            'مبلغ پرداخت: '.Money::format($payment->amount_toman).' تومان، مرجع '.($payment->ref_id ?? '-'),
            'مشتری: '.trim(($order->customer->first_name ?? '').' '.($order->customer->last_name ?? '')).' '.($order->customer->mobile ?? ''),
            'از موجودی انبار چیزی کم نشد. از پنل، صفحه سفارش، بازپرداخت را ثبت کنید یا با مشتری هماهنگ کنید.',
        ])));
    }
}
