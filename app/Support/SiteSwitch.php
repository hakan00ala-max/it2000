<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\StaffUser;

/**
 * Emergency switches for the whole shop, flipped from the admin dashboard:
 *  - payments: stop every new online payment at once (bank trouble, wrong prices...);
 *  - maintenance: close the storefront to visitors with a friendly "back soon" page while staff keep working.
 * State lives in the settings table as JSON so it survives deploys and needs no migration.
 * Bank callbacks for payments already in progress keep working in both cases: money already taken is never lost.
 */
class SiteSwitch
{
    public const PAYMENTS = 'switch_payments_paused';
    public const MAINTENANCE = 'switch_maintenance';

    /** Permission that may pause / resume online payments (admin + manager). */
    public const PERM_PAYMENTS = 'payments.pause';
    /** Permission that may close / open the storefront (admin only). */
    public const PERM_MAINTENANCE = 'site.maintenance';

    /** @return array{at:string,by:?int,by_name:?string,reason:?string}|null when payments are paused */
    public static function paymentsPaused(): ?array
    {
        return self::read(self::PAYMENTS);
    }

    /** @return array{at:string,by:?int,by_name:?string,message:?string,until:?string}|null when the site is closed */
    public static function maintenance(): ?array
    {
        return self::read(self::MAINTENANCE);
    }

    public static function pausePayments(StaffUser $by, ?string $reason): void
    {
        self::write(self::PAYMENTS, ['reason' => $reason], $by);
    }

    public static function resumePayments(): void
    {
        Setting::put(self::PAYMENTS, null, 'switches');
    }

    public static function startMaintenance(StaffUser $by, ?string $message, ?string $until): void
    {
        self::write(self::MAINTENANCE, ['message' => $message, 'until' => $until], $by);
    }

    public static function endMaintenance(): void
    {
        Setting::put(self::MAINTENANCE, null, 'switches');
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
