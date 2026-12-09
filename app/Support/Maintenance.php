<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * "Site is being updated" mode, switched on and off from the admin dashboard.
 * While it is on, customers see the maintenance page (HTTP 503); the admin panel, the bank
 * payment return and signed-in staff are not blocked, so staff can check the site before reopening it.
 * Stored in settings, so it needs no file access on the host and survives deploys.
 */
class Maintenance
{
    /** Choices for "back in about ..." on the dashboard form (minutes => label). */
    public const ETA = [0 => 'نامشخص', 15 => '۱۵ دقیقه', 30 => '۳۰ دقیقه', 60 => '۱ ساعت', 120 => '۲ ساعت', 240 => '۴ ساعت'];

    public const DEFAULT_MESSAGE = 'برای اینکه خریدی سریع‌تر و دلپذیرتر داشته باشید، در حال ارتقای فروشگاه هستیم. چیزی تا بازگشت نمانده؛ کمی بعد دوباره سر بزنید.';

    public static function on(): bool
    {
        return setting('maintenance_on') === '1';
    }

    public static function message(): string
    {
        return filled($m = setting('maintenance_message')) ? $m : self::DEFAULT_MESSAGE;
    }

    /** Expected reopening time, or null when unknown or already passed. */
    public static function until(): ?Carbon
    {
        $ts = (int) setting('maintenance_until');

        return $ts > time() ? Carbon::createFromTimestamp($ts) : null;
    }

    public static function since(): ?Carbon
    {
        $ts = (int) setting('maintenance_since');

        return $ts ? Carbon::createFromTimestamp($ts) : null;
    }

    public static function enable(?string $message, int $etaMinutes): void
    {
        Setting::put('maintenance_message', filled($message) ? trim($message) : null, 'maintenance');
        Setting::put('maintenance_until', $etaMinutes > 0 ? (string) now()->addMinutes($etaMinutes)->timestamp : null, 'maintenance');
        Setting::put('maintenance_since', (string) now()->timestamp, 'maintenance');
        Setting::put('maintenance_on', '1', 'maintenance');
    }

    public static function disable(): void
    {
        Setting::put('maintenance_on', '0', 'maintenance');
    }
}
