<?php

namespace App\Http\Controllers\Admin;

use App\Models\Reminder;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Reminders for upcoming shop tasks (hosting payment, eNamad / domain renewal...), shown on the dashboard by date. */
class ReminderController extends CrudController
{
    protected string $perm = 'reminders.manage';

    protected function cfg(): array
    {
        return [
            'model' => Reminder::class, 'route' => 'admin.reminders', 'title' => 'یادآورها', 'single' => 'یادآور', 'search' => ['title', 'description'],
            'order' => ['due_on', 'asc'],
            'filters' => [
                'state' => ['label' => 'همه یادآورها', 'options' => ['open' => 'انجام‌نشده', 'done' => 'انجام‌شده']],
                'kind' => ['label' => 'همه موضوع‌ها', 'options' => Reminder::KINDS],
            ],
            'columns' => [
                ['label' => 'عنوان', 'key' => 'title'],
                ['label' => 'موضوع', 'key' => 'kind', 'type' => 'map', 'map' => Reminder::KINDS],
                ['label' => 'تاریخ', 'key' => 'due_on', 'type' => 'due'],
                ['label' => 'تکرار', 'key' => 'repeat', 'type' => 'map', 'map' => Reminder::REPEATS],
            ],
            'actions' => [['label' => '✓ انجام شد', 'route' => 'admin.reminders.done', 'class' => 'green', 'if' => fn (Reminder $r) => ! $r->done_at]],
            'fields' => [
                ['name' => 'title', 'label' => 'عنوان', 'rules' => 'required|string|max:150', 'help' => 'مثلاً: پرداخت هزینه هاست سالانه'],
                ['name' => 'kind', 'label' => 'موضوع', 'type' => 'select', 'rules' => 'required|in:'.implode(',', array_keys(Reminder::KINDS)), 'options' => Reminder::KINDS],
                ['name' => 'due_on', 'label' => 'تاریخ (شمسی)', 'type' => 'jdate', 'rules' => 'required',
                    'value' => fn (Model $m) => $m->due_on ? $m->jdue() : '',
                    'help' => 'به شکل سال/ماه/روز، مثلاً ۱۴۰۵/۱۰/۰۱'],
                ['name' => 'repeat', 'label' => 'تکرار', 'type' => 'select', 'rules' => 'required|in:none,monthly,yearly', 'options' => Reminder::REPEATS,
                    'help' => 'یادآور تکراری بعد از زدن «انجام شد» خودش به تاریخ بعدی می‌رود.'],
                ['name' => 'warn_days', 'label' => 'از چند روز قبل هشدار بده؟', 'type' => 'number', 'rules' => 'required|integer|min:0|max:365', 'default' => 14,
                    'help' => 'از این تعداد روز مانده، در داشبورد نارنجی دیده می‌شود (۳ روز آخر قرمز).'],
                ['name' => 'description', 'label' => 'توضیحات', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'help' => 'مثلاً نام شرکت هاست، مبلغ تقریبی، لینک یا شماره پیگیری.'],
            ],
        ];
    }

    protected function query($q, Request $r)
    {
        match ($r->query('state')) {
            'open' => $q->whereNull('done_at'),
            'done' => $q->whereNotNull('done_at'),
            default => null,
        };
        if (array_key_exists((string) $r->query('kind'), Reminder::KINDS)) {
            $q->where('kind', $r->query('kind'));
        }

        // not-done first
        return $q->orderByRaw('done_at IS NOT NULL');
    }

    protected function prepare(array $data, ?Model $m, Request $r): array
    {
        if (! $m) {
            $data['created_by'] = $this->staffId();
        } elseif ($m->done_at && isset($data['due_on']) && $data['due_on'] !== $m->due_on->format('Y-m-d')) {
            $data['done_at'] = null; // a new date on a finished reminder opens it again
        }

        return $data;
    }

    public function done(int $id)
    {
        $m = Reminder::findOrFail($id);
        $before = $m->due_on->format('Y-m-d');
        $m->complete();
        Audit::log('admin.reminders.done', $this->staffId(), Reminder::class, $m->id, ['due_on' => $before], ['due_on' => $m->due_on->format('Y-m-d'), 'done_at' => $m->done_at]);

        return back()->with('status', $m->done_at ? 'یادآور «'.$m->title.'» انجام شد.' : 'انجام شد؛ یادآور بعدی: '.$m->dueText());
    }
}
