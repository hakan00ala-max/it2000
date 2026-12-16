<?php

use App\Models\Setting;
use App\Support\Jalali;
use App\Support\Mobile;
use Illuminate\Support\Facades\Storage;

if (! function_exists('fa')) {
    /** Persian digits */
    function fa($v): string
    {
        return strtr((string) $v, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }
}
if (! function_exists('asset_v')) {
    /**
     * asset() URL with a cache-busting ?v=<file mtime>, so browsers and hosts
     * fetch the new file right after a deploy instead of a stale cached copy.
     */
    function asset_v(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}
if (! function_exists('num')) {
    function num($n): string
    {
        return fa(number_format((int) $n));
    }
}
if (! function_exists('toman')) {
    function toman($n): string
    {
        return num($n).' تومان';
    }
}
if (! function_exists('jd')) {
    function jd($date, string $fmt = 'Y/m/d H:i'): string
    {
        return Jalali::format($date, $fmt);
    }
}
if (! function_exists('jinput')) {
    /** Value for an admin date text input */
    function jinput($date): string
    {
        return $date ? Jalali::format($date, 'Y/m/d H:i', false) : '';
    }
}
if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        try {
            $v = Setting::get($key, $default);
        } catch (\Throwable $e) {
            // settings table missing or unreadable (e.g. migrations not run yet): fall back to the default
            report($e);

            return $default;
        }

        return ($v === null || $v === '') ? $default : $v;
    }
}
if (! function_exists('upload_url')) {
    function upload_url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
if (! function_exists('staff_can')) {
    function staff_can(string $perm): bool
    {
        return (bool) auth('staff')->user()?->can($perm);
    }
}
if (! function_exists('digits_en')) {
    function digits_en(?string $s): string
    {
        return Mobile::digits((string) $s);
    }
}
if (! function_exists('safe_url')) {
    /** href value for a staff-entered link; unsafe schemes (javascript:, data:, ...) become "#". */
    function safe_url(?string $url, string $fallback = '#'): string
    {
        return \App\Support\SafeUrl::or($url, $fallback);
    }
}

if (! function_exists('map_embed_url')) {
    /**
     * iframe src for the contact-page map (no API key needed).
     * $value may be a Google Maps "embed" link (https://www.google.com/maps/embed?pb=...),
     * coordinates ("35.70,51.41") or a place/address text. Anything else falls back to $fallback.
     * Returns null when there is nothing to show.
     */
    function map_embed_url(?string $value, ?string $fallback = null): ?string
    {
        // the street address is only used for the approximate area: drop floor/unit parts the geocoder can't use
        // (an address that starts with them, e.g. «طبقه همکف، واحد ۲», has nothing to locate: no map rather than a world map)
        if ($fallback !== null) {
            $keep = [];
            foreach (preg_split('/[،,]/u', $fallback) as $part) {
                $part = trim($part);
                if (preg_match('/^(طبقه|واحد|پلاک|زنگ)/u', $part)) {
                    break;
                }
                if ($part !== '') {
                    $keep[] = $part;
                }
            }
            $fallback = implode('، ', $keep);
        }
        foreach ([$value, $fallback] as $v) {
            $v = trim((string) $v);
            if ($v === '') {
                continue;
            }
            if (preg_match('~^https?://~i', $v)) {
                $p = parse_url($v);
                $host = strtolower($p['host'] ?? '');
                $path = $p['path'] ?? '';
                if (in_array($host, ['www.google.com', 'google.com', 'maps.google.com'], true) && str_starts_with($path, '/maps/embed')) {
                    return 'https://www.google.com'.$path.(isset($p['query']) ? '?'.$p['query'] : '');
                }
                continue; // other links (short links, share links) can't be framed
            }

            return 'https://maps.google.com/maps?q='.rawurlencode(mb_substr($v, 0, 200)).'&z=15&hl=fa&output=embed';
        }

        return null;
    }
}

if (! function_exists('map_link_coords')) {
    /**
     * "lat, lng" read from routing links staff pasted (Balad ?latitude=..&longitude=.., Google/Neshan .../@35.7,51.4,16z, ?q=35.7,51.4).
     * Short links (maps.app.goo.gl, nshn.ir) carry no coordinates. Returns the first one found, or null.
     */
    function map_link_coords(array $links): ?string
    {
        foreach ($links as $url) {
            $url = trim((string) $url);
            if (! preg_match('~^https?://~i', $url)) {
                continue;
            }
            parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
            $pairs = [[$q['latitude'] ?? $q['lat'] ?? null, $q['longitude'] ?? $q['lng'] ?? $q['lon'] ?? null]];
            foreach (['q', 'query', 'll', 'center'] as $k) {
                if (is_string($q[$k] ?? null) && preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/', $q[$k], $m)) {
                    $pairs[] = [$m[1], $m[2]];
                }
            }
            if (preg_match('~@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)~', $url, $m)) {
                $pairs[] = [$m[1], $m[2]];
            }
            foreach ($pairs as [$lat, $lng]) {
                if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180 && ((float) $lat != 0.0 || (float) $lng != 0.0)) {
                    return round((float) $lat, 6).','.round((float) $lng, 6);
                }
            }
        }

        return null;
    }
}
