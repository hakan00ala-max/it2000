<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\StaffUser;
use App\Support\Audit;
use App\Support\Impersonation;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** "Sign in as" another staff member or a customer, view-only (rules in App\Support\Impersonation). */
class ImpersonateController extends Controller
{
    /** One place to start from: staff who can be viewed as, and a customer search (menu «ورود به‌جای کاربر»). */
    public function index(Request $r)
    {
        $admin = $this->admin();
        $staff = StaffUser::with('role.permissions')->orderBy('name')->get()
            ->map(fn (StaffUser $u) => ['u' => $u, 'why' => Impersonation::staffRefusal($admin, $u)]);
        $q = trim((string) $r->query('q', ''));
        $customers = $q === '' ? collect() : Customer::query()
            ->where(function ($w) use ($q) {
                $digits = preg_replace('/\D+/', '', digits_en($q));
                $w->where('first_name', 'like', "%$q%")->orWhere('last_name', 'like', "%$q%");
                if ($digits !== '') {
                    $w->orWhere('mobile', 'like', '%'.ltrim($digits, '0').'%');
                }
            })->orderByDesc('id')->limit(20)->get();

        return view('admin.impersonate-index', compact('staff', 'customers', 'q'));
    }

    public function showStaff(Request $r, int $id)
    {
        $admin = $this->admin();
        $target = StaffUser::with('role')->findOrFail($id);

        return view('admin.impersonate', ['kind' => 'staff', 'target' => $target, 'name' => $target->name, 'detail' => $target->role?->title,
            'refusal' => Impersonation::staffRefusal($admin, $target), 'needsCode' => (bool) $admin->two_factor_confirmed_at]);
    }

    public function startStaff(Request $r, int $id)
    {
        $admin = $this->admin();
        $target = StaffUser::with('role.permissions')->findOrFail($id);
        abort_if($why = Impersonation::staffRefusal($admin, $target), 403, $why);
        $this->confirmIdentity($r, $admin);

        Impersonation::startStaff($r, $admin, $target);

        return redirect()->route('staff.dashboard')->with('status', "اکنون پنل را همان‌طور که «{$target->name}» می‌بیند مشاهده می‌کنید.");
    }

    public function showCustomer(Request $r, int $id)
    {
        $admin = $this->admin();
        $c = Customer::findOrFail($id);
        $name = trim($c->first_name.' '.$c->last_name) ?: 'مشتری';

        return view('admin.impersonate', ['kind' => 'customer', 'target' => $c, 'name' => $name, 'detail' => fa($c->mobile),
            'refusal' => Impersonation::customerRefusal($c), 'needsCode' => (bool) $admin->two_factor_confirmed_at]);
    }

    public function startCustomer(Request $r, int $id)
    {
        $admin = $this->admin();
        $c = Customer::findOrFail($id);
        abort_if($why = Impersonation::customerRefusal($c), 403, $why);
        $this->confirmIdentity($r, $admin);

        Impersonation::startCustomer($r, $admin, $c);

        return redirect()->route('account');
    }

    /** Ends either kind; reachable from the panel banner and the storefront banner. */
    public function stop(Request $r)
    {
        if (Impersonation::staffSession()) {
            return Impersonation::stopStaff($r)
                ? redirect()->route('admin.staff.index')->with('status', 'به حساب خودتان برگشتید.')
                : redirect()->route('staff.login')->withErrors(['identifier' => 'حساب شما در این مدت تغییر کرده است. دوباره وارد شوید.']);
        }
        if ($id = Impersonation::stopCustomer($r)) {
            return redirect()->route('admin.customers.show', $id)->with('status', 'نمایش سایت به‌جای مشتری تمام شد.');
        }

        return redirect()->route('staff.dashboard');
    }

    /** Only a real (not impersonated) staff member holding staff.impersonate may start. */
    private function admin(): StaffUser
    {
        abort_if(Impersonation::staffSession(), 403, 'اول از نقش فعلی خارج شوید.');
        abort_unless(staff_can('staff.impersonate'), 403, 'شما به این بخش دسترسی ندارید.');

        return auth('staff')->user();
    }

    /** The admin's own 2FA code (or password when they have no 2FA): a stolen open session alone is not enough. */
    private function confirmIdentity(Request $r, StaffUser $admin): void
    {
        $r->validate(['code' => 'required|string|max:200'], [], ['code' => $admin->two_factor_confirmed_at ? 'کد ورود دومرحله‌ای' : 'رمز عبور']);
        $key = 'impersonate:'.$admin->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            abort(back()->withErrors(['code' => 'تلاش‌های زیاد. چند دقیقه بعد امتحان کنید.']));
        }

        if ($admin->two_factor_confirmed_at) {
            $code = preg_replace('/\D+/', '', digits_en($r->string('code')->toString()));
            $ok = Totp::verify((string) $admin->two_factor_secret, $code) && Cache::add('staff-totp-used:'.$admin->id.':'.$code, 1, 120);
        } else {
            $ok = Hash::check($r->string('code')->toString(), $admin->password);
        }

        if (! $ok) {
            RateLimiter::hit($key, 300);
            Audit::log('impersonate_denied', $admin->id);
            abort(back()->withErrors(['code' => $admin->two_factor_confirmed_at ? 'کد درست نیست.' : 'رمز درست نیست.']));
        }
        RateLimiter::clear($key);
    }
}
