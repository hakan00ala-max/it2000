<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Support\Maintenance;
use App\Support\Telegram;
use Illuminate\Http\Request;

/** Dashboard quick action: close the site for customers while it is being updated, and reopen it. */
class MaintenanceController extends AdminBase
{
    protected string $perm = 'site.maintenance';

    public function enable(Request $r)
    {
        $data = $r->validate([
            'message' => 'nullable|string|max:400',
            'eta' => 'required|integer|in:'.implode(',', array_keys(Maintenance::ETA)),
        ], [], ['message' => 'متن پیام', 'eta' => 'زمان تقریبی بازگشت']);

        Maintenance::enable($data['message'] ?? null, (int) $data['eta']);
        Audit::log('maintenance_on', $this->staffId(), null, null, null, ['message' => $data['message'] ?? null, 'eta_minutes' => (int) $data['eta']]);
        $this->notify('🛠 سایت برای به‌روزرسانی بسته شد');

        return redirect()->route('staff.dashboard')->with('status', 'سایت برای مشتریان بسته شد و صفحه «در حال به‌روزرسانی» نمایش داده می‌شود. شما و همکاران واردشده همچنان سایت را می‌بینید.');
    }

    /** The page customers get, for staff (who are never blocked themselves and so cannot see it on the site). */
    public function preview()
    {
        return response()->view('maintenance', ['message' => Maintenance::message(), 'until' => Maintenance::until(), 'preview' => true])
            ->header('Cache-Control', 'no-store');
    }

    public function disable()
    {
        Maintenance::disable();
        Audit::log('maintenance_off', $this->staffId());
        $this->notify('✅ سایت دوباره برای مشتریان باز شد');

        return redirect()->route('staff.dashboard')->with('status', 'سایت دوباره برای همه باز شد.');
    }

    private function notify(string $what): void
    {
        try {
            Telegram::send($what.' — توسط '.auth('staff')->user()->name);
        } catch (\Throwable $e) {
            report($e); // a Telegram problem must not block opening/closing the site
        }
    }
}
