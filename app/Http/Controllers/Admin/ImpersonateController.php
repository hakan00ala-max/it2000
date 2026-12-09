<?php

namespace App\Http\Controllers\Admin;

use App\Models\Customer;
use App\Models\StaffUser;
use App\Support\Impersonation;
use Illuminate\Http\Request;

/** "Sign in as" another staff member or a customer (admin only), and the way back. */
class ImpersonateController extends AdminBase
{
    // the way back must work while acting as a staff member who cannot see the dashboard; start() checks its own permission
    public function callAction($method, $parameters)
    {
        return $this->{$method}(...array_values($parameters));
    }

    public function staff(Request $r, int $id)
    {
        $target = StaffUser::with('role.permissions')->findOrFail($id);
        if ($why = Impersonation::staffRefusal($r->user('staff'), $target)) {
            return back()->with('error', $why);
        }
        Impersonation::startStaff($r->user('staff'), $target);

        return redirect()->route('staff.dashboard')
            ->with('status', "اکنون پنل را از دید «{$target->name}» می‌بینید. برای برگشت، دکمه بالای صفحه را بزنید.");
    }

    public function customer(Request $r, int $id)
    {
        $c = Customer::findOrFail($id);
        if ($why = Impersonation::customerRefusal($r->user('staff'), $c)) {
            return back()->with('error', $why);
        }
        Impersonation::startCustomer($r->user('staff'), $c);

        return redirect()->route('account')->with('status', 'اکنون سایت را از دید این مشتری می‌بینید. هر سفارش یا پرداختی که اینجا انجام دهید واقعی و به نام این مشتری است.');
    }

    public function stop()
    {
        $c = Impersonation::stop();
        if (! $c) {
            return redirect()->route('staff.dashboard');
        }

        return redirect()->to($c['type'] === 'customer' ? route('admin.customers.show', $c['target']) : route('admin.staff.index'))
            ->with('status', 'به حساب خودتان برگشتید.');
    }
}
