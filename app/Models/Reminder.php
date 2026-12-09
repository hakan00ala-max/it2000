<?php

namespace App\Models;

use App\Support\Jalali;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * A dated to-do for the shop owner (hosting payment, eNamad / domain renewal...). Dates are calendar days
 * on the shop's wall clock (Tehran); a repeating reminder moves to its next date when marked done.
 */
class Reminder extends Model
{
    public const KINDS = [
        'hosting' => 'هاست و سرور', 'domain' => 'دامنه', 'enamad' => 'اینماد', 'ssl' => 'گواهی SSL',
        'license' => 'مجوز و پروانه', 'tax' => 'مالیات و بیمه', 'payment' => 'پرداخت و قسط', 'other' => 'سایر',
    ];

    /** Colour slot (--chart-N) and icon for each kind. */
    public const KIND_STYLE = [
        'hosting' => ['c1', 'monitor'], 'domain' => ['c7', 'external'], 'enamad' => ['c6', 'shield'], 'ssl' => ['c3', 'lock'],
        'license' => ['c4', 'award'], 'tax' => ['c2', 'receipt'], 'payment' => ['c5', 'wallet'], 'other' => ['cm', 'bell'],
    ];

    public const REPEATS = ['none' => 'یک‌بار', 'monthly' => 'هر ماه', 'yearly' => 'هر سال'];

    protected $guarded = ['id'];

    protected $casts = ['due_on' => 'date', 'done_at' => 'datetime', 'warn_days' => 'integer'];

    public function scopeOpen($q)
    {
        return $q->whereNull('done_at');
    }

    /** Days from today (Tehran) to the due date: negative when overdue. */
    public function daysLeft(): int
    {
        return (int) Carbon::parse(Jalali::today())->diffInDays(Carbon::parse($this->due_on->format('Y-m-d')), false);
    }

    /** done | overdue | today | soon (within warn_days, at most 3 days -> urgent) | near | later */
    public function urgency(): string
    {
        if ($this->done_at) {
            return 'done';
        }
        $d = $this->daysLeft();

        return match (true) {
            $d < 0 => 'overdue',
            $d === 0 => 'today',
            $d <= 3 => 'soon',
            $d <= $this->warn_days => 'near',
            default => 'later',
        };
    }

    public function remainText(): string
    {
        if ($this->done_at) {
            return 'انجام شد';
        }
        $d = $this->daysLeft();

        return match (true) {
            $d < 0 => fa(-$d).' روز گذشته',
            $d === 0 => 'امروز',
            $d === 1 => 'فردا',
            default => fa($d).' روز مانده',
        };
    }

    /** Badge class for the list screen. */
    public function badge(): string
    {
        return ['done' => 'b-gray', 'overdue' => 'b-bad', 'today' => 'b-bad', 'soon' => 'b-bad', 'near' => 'b-warn', 'later' => 'b-ok'][$this->urgency()];
    }

    public function kindTitle(): string
    {
        return self::KINDS[$this->kind] ?? self::KINDS['other'];
    }

    public function style(): array
    {
        return self::KIND_STYLE[$this->kind] ?? self::KIND_STYLE['other'];
    }

    /** The due date in Jalali (format tokens of Jalali::format). Noon avoids any time-zone shift of a plain date. */
    public function jdue(string $fmt = 'Y/m/d', bool $persian = true): string
    {
        return Jalali::format($this->due_on->format('Y-m-d').' 12:00', $fmt, $persian);
    }

    /** "سه‌شنبه ۲۵ آذر ۱۴۰۵" */
    public function dueText(): string
    {
        return Jalali::WEEKDAYS[$this->due_on->dayOfWeek].' '.$this->jdue('j F Y');
    }

    /** Mark done: a repeating reminder moves to its next date (from the due date, so it stays on the same day of month). */
    public function complete(): void
    {
        if ($this->repeat === 'none') {
            $this->update(['done_at' => now()]);

            return;
        }
        $next = $this->due_on->format('Y-m-d');
        $step = $this->repeat === 'yearly' ? 12 : 1;
        do {
            $next = Jalali::addMonths($next, $step);
        } while ($next <= Jalali::today());
        $this->update(['due_on' => $next, 'done_at' => null]);
    }
}
