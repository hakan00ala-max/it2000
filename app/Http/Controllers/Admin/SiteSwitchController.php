<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Support\SiteSwitch;
use App\Support\Telegram;
use Illuminate\Http\Request;

/** Dashboard emergency buttons: pause online payments, close the storefront for maintenance. */
class SiteSwitchController extends AdminBase
{
    protected string $perm = 'dashboard.view';

    public function payments(Request $r)
    {
        abort_unless(staff_can(SiteSwitch::PERM_PAYMENTS), 403, 'شما اجازه قطع و وصل درگاه پرداخت را ندارید.');
        $data = $r->validate(['action' => 'required|in:pause,resume', 'reason' => 'nullable|string|max:200']);
        $me = $r->user('staff');
        $was = SiteSwitch::paymentsPaused();

        if ($data['action'] === 'pause') {
            if ($was) {
                return back()->with('status', 'پرداخت آنلاین از قبل متوقف بوده است.');
            }
            SiteSwitch::pausePayments($me, $data['reason'] ?? null);
            Audit::log('payments_paused', $me->id, null, null, null, ['reason' => $data['reason'] ?? null]);
            Telegram::send("⛔️ پرداخت آنلاین سایت متوقف شد\nتوسط: {$me->name}".(! empty($data['reason']) ? "\nدلیل: {$data['reason']}" : ''));

            return back()->with('status', 'پرداخت آنلاین متوقف شد. از همین لحظه هیچ مشتری نمی‌تواند پرداخت جدیدی شروع کند.');
        }
        if (! $was) {
            return back()->with('status', 'پرداخت آنلاین از قبل فعال بوده است.');
        }
        SiteSwitch::resumePayments();
        Audit::log('payments_resumed', $me->id, null, null, $was);
        Telegram::send("✅ پرداخت آنلاین سایت دوباره فعال شد\nتوسط: {$me->name}");

        return back()->with('status', 'پرداخت آنلاین دوباره فعال شد.');
    }

    public function maintenance(Request $r)
    {
        abort_unless(staff_can(SiteSwitch::PERM_MAINTENANCE), 403, 'فقط مدیر کل می‌تواند سایت را موقتاً ببندد.');
        $data = $r->validate([
            'action' => 'required|in:on,off',
            'message' => 'nullable|string|max:300',
            'minutes' => 'nullable|integer|in:15,30,60,120,240',
        ]);
        $me = $r->user('staff');
        $was = SiteSwitch::maintenance();

        if ($data['action'] === 'on') {
            if ($was) {
                return back()->with('status', 'سایت از قبل در حالت به‌روزرسانی است.');
            }
            $until = ! empty($data['minutes']) ? now()->addMinutes((int) $data['minutes'])->toIso8601String() : null;
            SiteSwitch::startMaintenance($me, $data['message'] ?? null, $until);
            Audit::log('maintenance_on', $me->id, null, null, null, ['message' => $data['message'] ?? null, 'minutes' => $data['minutes'] ?? null]);
            Telegram::send("🛠 سایت برای به‌روزرسانی موقتاً بسته شد\nتوسط: {$me->name}");

            return back()->with('status', 'سایت برای بازدیدکننده‌ها بسته شد و صفحه «در حال به‌روزرسانی» نمایش داده می‌شود. شما و همکاران وارد شده، سایت را عادی می‌بینید.');
        }
        if (! $was) {
            return back()->with('status', 'سایت از قبل باز بوده است.');
        }
        SiteSwitch::endMaintenance();
        Audit::log('maintenance_off', $me->id, null, null, $was);
        Telegram::send("✅ سایت دوباره برای همه باز شد\nتوسط: {$me->name}");

        return back()->with('status', 'سایت دوباره برای همه باز شد.');
    }

    /** How visitors will see the "updating" page, before switching it on. */
    public function preview()
    {
        abort_unless(staff_can(SiteSwitch::PERM_MAINTENANCE), 403);
        $m = SiteSwitch::maintenance() ?? ['message' => null];
        $until = ! empty($m['until']) ? \Illuminate\Support\Carbon::parse($m['until']) : null;

        return response()->view('maintenance', ['m' => $m, 'until' => $until && $until->isFuture() ? $until : null]);
    }
}
