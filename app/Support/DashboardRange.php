<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * The date range picked at the top of the admin dashboard.
 * Presets follow the Iranian calendar in the shop's own time zone (Asia/Tehran by default):
 * today, this week (Saturday to Friday), this Jalali month (from day 1) and this Jalali year (from 1 Farvardin).
 * A custom range takes two Jalali dates and covers both days in full.
 * start/end are returned in the app time zone, ready for database queries.
 */
class DashboardRange
{
    public const PRESETS = ['today' => 'امروز', 'week' => 'این هفته', 'month' => 'این ماه', 'year' => 'امسال'];

    private function __construct(
        public readonly string $key,
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly string $fromInput,
        public readonly string $toInput,
        public readonly ?string $error = null,
    ) {}

    public static function timezone(): string
    {
        return (string) config('app.shop_timezone', 'Asia/Tehran');
    }

    /** "Now" on the shop's wall clock. */
    public static function localNow(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    public static function fromRequest(?string $range, ?string $from, ?string $to): self
    {
        $now = self::localNow();
        $range = $range ?: (($from || $to) ? 'custom' : 'today');

        if ($range === 'custom') {
            $f = self::parseDay($from);
            $t = self::parseDay($to) ?? ($f ? $now->startOfDay() : null);
            if (! $f || ! $t) {
                return self::preset('today', $now, 'تاریخ واردشده درست نیست. نمونه درست: ۱۴۰۵/۰۹/۰۱. فعلاً آمار امروز نمایش داده می‌شود.', (string) $from, (string) $to);
            }
            if ($f->greaterThan($t)) {
                [$f, $t] = [$t, $f];
            }
            if ($t->greaterThan($now)) {
                $t = $now->startOfDay();
            }

            return new self('custom', self::toApp($f->startOfDay()), self::toApp($t->endOfDay()), self::jalaliDay($f), self::jalaliDay($t));
        }

        return self::preset(array_key_exists($range, self::PRESETS) ? $range : 'today', $now);
    }

    private static function preset(string $key, CarbonImmutable $now, ?string $error = null, string $fromRaw = '', string $toRaw = ''): self
    {
        [$jy, $jm] = Jalali::toJalali((int) $now->format('Y'), (int) $now->format('n'), (int) $now->format('j'));
        $start = match ($key) {
            'week' => $now->startOfWeek(Carbon::SATURDAY),
            'month' => self::gregorianDay($jy, $jm, 1),
            'year' => self::gregorianDay($jy, 1, 1),
            default => $now->startOfDay(),
        };

        return new self($key, self::toApp($start->startOfDay()), self::toApp($now), $error ? $fromRaw : self::jalaliDay($start), $error ? $toRaw : self::jalaliDay($now), $error);
    }

    /** Jalali "1405/09/01" (Persian or Latin digits, "/" or "-") -> start of that day in the shop time zone. */
    public static function parseDay(?string $input): ?CarbonImmutable
    {
        $s = trim(Mobile::digits((string) $input));
        if (! preg_match('#^(\d{4})[/\-.](\d{1,2})[/\-.](\d{1,2})$#', $s, $m)) {
            return null;
        }
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($y < 1300 || $y > 1500 || $mo < 1 || $mo > 12 || $d < 1 || $d > ($mo <= 6 ? 31 : 30)) {
            return null;
        }
        $day = self::gregorianDay($y, $mo, $d);
        // reject e.g. 30 Esfand in a non-leap year: converting back must give the same Jalali date
        [$cy, $cm, $cd] = Jalali::toJalali((int) $day->format('Y'), (int) $day->format('n'), (int) $day->format('j'));

        return [$cy, $cm, $cd] === [$y, $mo, $d] ? $day : null;
    }

    private static function gregorianDay(int $jy, int $jm, int $jd): CarbonImmutable
    {
        [$gy, $gm, $gd] = Jalali::toGregorian($jy, $jm, $jd);

        return CarbonImmutable::create($gy, $gm, $gd, 0, 0, 0, self::timezone());
    }

    private static function toApp(CarbonImmutable $local): Carbon
    {
        return Carbon::instance($local)->setTimezone(config('app.timezone'));
    }

    /** Local calendar day as Jalali "1405/09/17" (Latin digits, for inputs and links). */
    private static function jalaliDay(CarbonImmutable $local): string
    {
        [$y, $m, $d] = Jalali::toJalali((int) $local->format('Y'), (int) $local->format('n'), (int) $local->format('j'));

        return sprintf('%04d/%02d/%02d', $y, $m, $d);
    }

    /** Human label, e.g. "امروز · ۱۴۰۵/۰۹/۱۷" or "۱۴۰۵/۰۹/۰۱ تا ۱۴۰۵/۰۹/۱۷". */
    public function label(): string
    {
        $from = self::jalaliDay(CarbonImmutable::instance($this->start)->setTimezone(self::timezone()));
        $to = self::jalaliDay(CarbonImmutable::instance($this->end)->setTimezone(self::timezone()));
        $span = $from === $to ? fa($from) : fa($from).' تا '.fa($to);

        return $this->key === 'custom' ? $span : self::PRESETS[$this->key].' · '.$span;
    }

    /** Number of calendar days covered (for "per day" hints). */
    public function days(): int
    {
        return (int) $this->start->copy()->setTimezone(self::timezone())->startOfDay()->diffInDays($this->end->copy()->setTimezone(self::timezone())->startOfDay()) + 1;
    }
}
