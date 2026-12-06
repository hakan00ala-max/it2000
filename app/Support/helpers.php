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
