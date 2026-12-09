<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Gregorian <-> Jalali (Persian) calendar helpers. Database always stores Gregorian in the app time zone (UTC);
 * everything shown to people or typed by them is on the shop's wall clock (config app.shop_timezone, Asia/Tehran).
 */
class Jalali
{
    public const MONTHS = ['', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $jy = 0;
            $gy -= 621;
        }
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) - 80 + $gd + $gdm[$gm - 1];
        $jy += 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }

    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        if ($jy > 979) {
            $gy = 1600;
            $jy -= 979;
        } else {
            $gy = 621;
        }
        $days = 365 * $jy + intdiv($jy, 33) * 8 + intdiv(($jy % 33) + 3, 4) + 78 + $jd + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy += 400 * intdiv($days, 146097);
        $days %= 146097;
        if ($days > 36524) {
            $days--;
            $gy += 100 * intdiv($days, 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $leap = ($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0;
        $sal = [0, 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $gm = 0;
        while ($gm < 13 && $gd > $sal[$gm]) {
            $gd -= $sal[$gm];
            $gm++;
        }

        return [$gy, $gm, $gd];
    }

    /** Format a date as Jalali. Tokens: Y y m n d j H i F (month name). Digits are Persian unless $persian=false. */
    public static function format(DateTimeInterface|string|null $date, string $fmt = 'Y/m/d H:i', bool $persian = true): string
    {
        if ($date === null || $date === '') {
            return '—';
        }
        $c = Carbon::instance($date instanceof DateTimeInterface ? $date : Carbon::parse($date))->setTimezone(self::tz());
        [$jy, $jm, $jd] = self::toJalali((int) $c->format('Y'), (int) $c->format('n'), (int) $c->format('j'));
        $map = [
            'Y' => (string) $jy, 'y' => substr((string) $jy, -2), 'm' => sprintf('%02d', $jm), 'n' => (string) $jm,
            'd' => sprintf('%02d', $jd), 'j' => (string) $jd, 'H' => $c->format('H'), 'i' => $c->format('i'), 'F' => self::MONTHS[$jm],
        ];
        $out = '';
        foreach (preg_split('//u', $fmt, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $out .= $map[$ch] ?? $ch;
        }

        return $persian ? strtr($out, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) : $out;
    }

    /** The shop's wall-clock time zone (Tehran). */
    public static function tz(): string
    {
        return (string) config('app.shop_timezone', 'Asia/Tehran');
    }

    /** Parse "1405/09/10 23:59", "1405-9-10" or a Gregorian "2026-12-01 10:00", read as Tehran time. Returns Carbon in the app timezone (for storing) or null. */
    public static function parse(?string $input): ?Carbon
    {
        $s = trim(Mobile::digits((string) $input));
        if ($s === '') {
            return null;
        }
        if (! preg_match('#^(\d{4})[/\-.](\d{1,2})[/\-.](\d{1,2})(?:[ T]+(\d{1,2}):(\d{2}))?$#', $s, $m)) {
            return null;
        }
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        $h = (int) ($m[4] ?? 0);
        $mi = (int) ($m[5] ?? 0);
        if ($y < 1700) {
            [$y, $mo, $d] = self::toGregorian($y, $mo, $d);
        }
        if (! checkdate($mo, $d, $y) || $h > 23 || $mi > 59) {
            return null;
        }

        return Carbon::create($y, $mo, $d, $h, $mi, 0, self::tz())->setTimezone(config('app.timezone'));
    }

    /** Persian weekday names by Carbon dayOfWeek (0 = Sunday). */
    public const WEEKDAYS = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];

    /** Parse a date with no time ("1405/10/01", "۱۴۰۵-۱۰-۱" or Gregorian "2026-12-22") to a Gregorian "Y-m-d" string, or null. */
    public static function parseDate(?string $input): ?string
    {
        $s = trim(Mobile::digits((string) $input));
        if (! preg_match('#^(\d{4})[/\-.](\d{1,2})[/\-.](\d{1,2})$#', $s, $m)) {
            return null;
        }
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($y < 1700) {
            if ($mo < 1 || $mo > 12 || $d < 1 || $d > self::monthDays($y, $mo)) {
                return null;
            }
            [$y, $mo, $d] = self::toGregorian($y, $mo, $d);
        }

        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }

    public static function isLeap(int $jy): bool
    {
        [$gy, $gm, $gd] = self::toGregorian($jy, 12, 30);

        return self::toJalali($gy, $gm, $gd) === [$jy, 12, 30];
    }

    public static function monthDays(int $jy, int $jm): int
    {
        return $jm <= 6 ? 31 : ($jm <= 11 ? 30 : (self::isLeap($jy) ? 30 : 29));
    }

    /** Move a Gregorian "Y-m-d" date forward by whole Jalali months, keeping the day (clamped to the month's length). */
    public static function addMonths(string $ymd, int $months): string
    {
        [$gy, $gm, $gd] = array_map('intval', explode('-', substr($ymd, 0, 10)));
        [$jy, $jm, $jd] = self::toJalali($gy, $gm, $gd);
        $idx = $jy * 12 + ($jm - 1) + $months;
        [$jy, $jm] = [intdiv($idx, 12), $idx % 12 + 1];
        [$gy, $gm, $gd] = self::toGregorian($jy, $jm, min($jd, self::monthDays($jy, $jm)));

        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }

    /** Today's date on the shop's wall clock (Tehran), as "Y-m-d". */
    public static function today(): string
    {
        return Carbon::now(self::tz())->format('Y-m-d');
    }
}
