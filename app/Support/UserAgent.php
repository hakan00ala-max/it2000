<?php

namespace App\Support;

/**
 * Small user-agent parser for the order's "customer device" box: device type, OS + version,
 * browser + version and, when the UA reveals it, the phone model. Good enough for common
 * phones and desktops; anything unknown is left as null rather than guessed.
 * Note: Chrome/Edge on desktop freeze the OS version in the UA (Windows 10/11 both say "Windows NT 10.0",
 * macOS always says 10_15_7), so the Client Hints sent by the checkout script are preferred when present.
 */
class UserAgent
{
    public static function parse(?string $ua): array
    {
        $ua = (string) $ua;

        return [
            'device' => self::device($ua),
            'os' => self::os($ua),
            'browser' => self::browser($ua),
            'model' => self::model($ua),
        ];
    }

    public static function device(string $ua): ?string
    {
        if ($ua === '') {
            return null;
        }
        if (preg_match('/bot|crawl|spider|slurp|curl|wget|python-requests|httpclient/i', $ua)) {
            return 'bot';
        }
        if (preg_match('/iPad|Tablet|Tab\b|SM-T\d|SM-X\d|Kindle|Silk|PlayBook/i', $ua)
            || (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') === false)) {
            return 'tablet';
        }
        if (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone|Opera Mini|IEMobile/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    public static function os(string $ua): ?string
    {
        $v = fn ($s) => str_replace('_', '.', $s);
        if (preg_match('/Windows Phone(?: OS)? ([\d.]+)/', $ua, $m)) {
            return 'Windows Phone '.$m[1];
        }
        if (preg_match('/Windows NT ([\d.]+)/', $ua, $m)) {
            $names = ['10.0' => '10/11', '6.3' => '8.1', '6.2' => '8', '6.1' => '7', '6.0' => 'Vista', '5.1' => 'XP'];

            return 'Windows '.($names[$m[1]] ?? $m[1]);
        }
        if (preg_match('/(?:iPhone|iPad|iPod).*? OS ([\d_]+)/', $ua, $m)) {
            return (str_contains($ua, 'iPad') ? 'iPadOS ' : 'iOS ').$v($m[1]);
        }
        if (preg_match('/Android ?([\d.]+)?/', $ua, $m)) {
            return trim('Android '.($m[1] ?? ''));
        }
        if (preg_match('/CrOS/', $ua)) {
            return 'ChromeOS';
        }
        if (preg_match('/Mac OS X ([\d_.]+)/', $ua, $m)) {
            return 'macOS '.$v($m[1]);
        }
        if (stripos($ua, 'Macintosh') !== false) {
            return 'macOS';
        }
        if (preg_match('/Ubuntu|Fedora|Debian/i', $ua, $m)) {
            return 'Linux ('.$m[0].')';
        }
        if (stripos($ua, 'Linux') !== false) {
            return 'Linux';
        }

        return null;
    }

    public static function browser(string $ua): ?string
    {
        // order matters: many browsers also say "Chrome" and "Safari"
        $rules = [
            'Edge' => '/Edg(?:e|A|iOS)?\/([\d.]+)/',
            'Opera' => '/(?:OPR|Opera|OPiOS)\/([\d.]+)/',
            'Samsung Internet' => '/SamsungBrowser\/([\d.]+)/',
            'Yandex' => '/YaBrowser\/([\d.]+)/',
            'UC Browser' => '/UCBrowser\/([\d.]+)/',
            'Vivaldi' => '/Vivaldi\/([\d.]+)/',
            'Brave' => '/Brave\/([\d.]+)/',
            'Instagram' => '/Instagram ([\d.]+)/',
            'Telegram' => '/Telegram(?:Bot|-Android)?\/([\d.]+)/',
            'Firefox' => '/(?:Firefox|FxiOS)\/([\d.]+)/',
            'Chrome' => '/(?:Chrome|CriOS)\/([\d.]+)/',
            'Safari' => '/Version\/([\d.]+).*Safari/',
            'Internet Explorer' => '/(?:MSIE |Trident\/.*rv:)([\d.]+)/',
        ];
        foreach ($rules as $name => $re) {
            if (preg_match($re, $ua, $m)) {
                $parts = explode('.', $m[1]);

                return $name.' '.implode('.', array_slice($parts, 0, $name === 'Safari' ? 2 : 1));
            }
        }

        return null;
    }

    /** Phone/tablet model when the UA names it (Android "Build" part, iPhone/iPad). */
    public static function model(string $ua): ?string
    {
        if (preg_match('/\b(iPhone|iPad|iPod)\b/', $ua, $m)) {
            return $m[1];
        }
        if (preg_match('/Android [\d.]+; (?:[a-z]{2}[-_][a-z]{2}; )?([^;)]+?)(?: Build\/[^;)]*)?\)/i', $ua, $m)) {
            $model = trim($m[1]);
            if ($model !== '' && ! in_array(strtolower($model), ['k', 'mobile', 'wv'], true)) {
                return mb_substr($model, 0, 60);
            }
        }

        return null;
    }

    public static function deviceLabel(?string $device): string
    {
        return ['mobile' => 'موبایل', 'tablet' => 'تبلت', 'desktop' => 'دسکتاپ / لپ‌تاپ', 'bot' => 'ربات'][$device] ?? 'نامشخص';
    }

    /** Dashboard groups, in display order. */
    public const BUCKETS = ['android' => 'موبایل اندروید', 'iphone' => 'آیفون', 'desktop' => 'کامپیوتر و لپ‌تاپ', 'tablet' => 'تبلت و آیپد', 'other' => 'سایر', 'unknown' => 'نامشخص'];

    /**
     * Which dashboard group an order's saved client_info falls in: android, iphone, desktop, tablet, other or unknown.
     * Orders placed before device info was recorded have no client_info and count as unknown.
     * An iPad in desktop mode reports "Macintosh" but a touch screen, so a touch Mac counts as a tablet.
     */
    public static function bucket(?array $ci): string
    {
        $device = $ci['device'] ?? null;
        $os = (string) ($ci['os'] ?? '');
        if (! $device && $os === '') {
            return 'unknown';
        }
        if ($device === 'tablet' || str_starts_with($os, 'iPadOS') || (str_starts_with($os, 'macOS') && ! empty($ci['touch']))) {
            return 'tablet';
        }
        if (str_starts_with($os, 'iOS')) {
            return 'iphone';
        }
        if (str_starts_with($os, 'Android')) {
            return $device === 'desktop' ? 'other' : 'android';
        }
        if ($device === 'desktop' || preg_match('/^(Windows(?! Phone)|macOS|Linux|ChromeOS)/', $os)) {
            return 'desktop';
        }

        return 'other';
    }
}
