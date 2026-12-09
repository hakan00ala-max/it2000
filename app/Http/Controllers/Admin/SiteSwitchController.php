<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Support\SiteSwitch;
use App\Support\Telegram;
use Illuminate\Http\Request;

/** Dashboard emergency button: pause / resume online payments. */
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
}
