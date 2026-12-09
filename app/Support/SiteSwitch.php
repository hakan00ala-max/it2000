<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\StaffUser;

/**
 * Emergency payment switch on the admin dashboard: stop every new online payment at once
 * (bank trouble, wrong prices...). Closing the whole site is App\Support\Maintenance.
 * State lives in the settings table as JSON so it survives deploys and needs no new table.
 * Bank callbacks for payments already in progress keep working: money already taken is never lost.
 */
class SiteSwitch
{
    public const PAYMENTS = 'switch_payments_paused';

    /** Permission that may pause / resume online payments (admin + manager). */
    public const PERM_PAYMENTS = 'payments.pause';

    /** @return array{at:string,by:?int,by_name:?string,reason:?string}|null when payments are paused */
    public static function paymentsPaused(): ?array
    {
        return self::read(self::PAYMENTS);
    }

    public static function pausePayments(StaffUser $by, ?string $reason): void
    {
        self::write(self::PAYMENTS, ['reason' => $reason], $by);
    }

    public static function resumePayments(): void
    {
        Setting::put(self::PAYMENTS, null, 'switches');
    }

    /** Message shown to customers wherever paying would normally be possible. */
    public static function paymentsPausedText(): string
    {
        return 'پرداخت آنلاین به‌طور موقت متوقف شده است و به‌زودی دوباره فعال می‌شود. سبد خرید شما محفوظ است؛ کمی بعد دوباره سر بزنید یا با پشتیبانی تماس بگیرید.';
    }

    private static function read(string $key): ?array
    {
        try {
            $raw = Setting::get($key);
        } catch (\Throwable) {
            return null; // fresh install without the settings table: nothing is switched off
        }
        $v = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

        return is_array($v) ? $v : null;
    }

    private static function write(string $key, array $data, StaffUser $by): void
    {
        $data += ['at' => now()->toIso8601String(), 'by' => $by->id, 'by_name' => $by->name];
        Setting::put($key, json_encode($data, JSON_UNESCAPED_UNICODE), 'switches');
    }
}
