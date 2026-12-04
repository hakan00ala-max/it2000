<?php

namespace App\Support;

/** Iranian mobile helpers: accepts Persian/Arabic digits, +98 / 98 / 0098 prefixes. */
class Mobile
{
    public static function digits(string $s): string
    {
        return strtr($s, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    /** Returns 09xxxxxxxxx or null when the input is not a valid mobile. */
    public static function normalize(?string $mobile): ?string
    {
        $m = preg_replace('/\D+/', '', self::digits((string) $mobile));
        if (str_starts_with($m, '0098')) {
            $m = '0'.substr($m, 4);
        } elseif (str_starts_with($m, '98') && strlen($m) === 12) {
            $m = '0'.substr($m, 2);
        } elseif (str_starts_with($m, '9') && strlen($m) === 10) {
            $m = '0'.$m;
        }

        return preg_match('/^09\d{9}$/', $m) ? $m : null;
    }
}
