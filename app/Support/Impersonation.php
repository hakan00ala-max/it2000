<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\StaffUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * An admin signing in "as" another staff member or a customer to see the site the way they do.
 *
 * Safeguards:
 *  - needs the staff.impersonate permission and the admin's own 2FA code (or password when 2FA is off);
 *  - never another admin: the target must not hold staff.impersonate and must hold nothing the admin lacks;
 *  - view-only: every form submit (POST/PUT/DELETE) is refused while it lasts, so no order, payment,
 *    refund, setting or customer data can be changed in someone else's name;
 *  - start and stop are written to the activity log under the admin's own account.
 *
 * Staff: the staff guard switches to the target and the admin's id + session fingerprint are kept in the session.
 * Customer: the admin stays signed in to the panel and the customer guard signs in as the customer.
 */
class Impersonation
{
    public const STAFF = 'imp_staff';
    public const CUSTOMER = 'imp_customer';

    /** Why the given staff member cannot be impersonated by $admin, or null when allowed. */
    public static function staffRefusal(StaffUser $admin, StaffUser $target): ?string
    {
        $target->loadMissing('role.permissions');
        if ($admin->id === $target->id) {
            return 'نمی‌توانید به‌جای خودتان وارد شوید.';
        }
        if (! $target->isActive()) {
            return 'حساب این کارمند غیرفعال است.';
        }
        if ($target->can('staff.impersonate') || ! StaffAccess::withinReach($admin->loadMissing('role.permissions'), $target->role)) {
            return 'ورود به‌جای ادمین دیگر یا کسی که دسترسی بیشتری از شما دارد مجاز نیست.';
        }

        return null;
    }

    public static function customerRefusal(Customer $c): ?string
    {
        return $c->status === 'suspended' ? 'این مشتری مسدود است؛ اول مسدودی را بردارید.' : null;
    }

    public static function staffSession(): ?array
    {
        return session(self::STAFF);
    }

    public static function customerSession(): ?array
    {
        return session(self::CUSTOMER);
    }

    public static function active(): bool
    {
        return self::staffSession() || self::customerSession();
    }

    /** The real admin behind a staff impersonation. */
    public static function admin(): ?StaffUser
    {
        $s = self::staffSession();

        return $s ? StaffUser::find($s['by']) : null;
    }

    public static function startStaff(Request $request, StaffUser $admin, StaffUser $target): void
    {
        self::stopCustomer($request);
        Audit::log('impersonate_staff_start', $admin->id, StaffUser::class, $target->id, null, ['as' => $target->name, 'role' => $target->role?->title]);

        Auth::guard('staff')->login($target);
        $request->session()->regenerate();
        $request->session()->put([
            'staff_fp' => $target->sessionFingerprint(),
            self::STAFF => ['by' => $admin->id, 'by_fp' => $admin->sessionFingerprint(), 'at' => now()->timestamp],
        ]);
    }

    /** Back to the admin's own account. False when that account can no longer be restored (then everything is signed out). */
    public static function stopStaff(Request $request): bool
    {
        $s = self::staffSession();
        if (! $s) {
            return false;
        }
        $target = Auth::guard('staff')->user();
        $admin = StaffUser::find($s['by']);
        $request->session()->forget(self::STAFF);

        if (! $admin || ! $admin->isActive() || ! hash_equals($admin->sessionFingerprint(), (string) $s['by_fp'])) {
            // the admin's password/2FA changed or the account was disabled meanwhile: do not restore it
            Auth::guard('staff')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return false;
        }

        Auth::guard('staff')->login($admin);
        $request->session()->regenerate();
        $request->session()->put('staff_fp', $admin->sessionFingerprint());
        Audit::log('impersonate_staff_stop', $admin->id, StaffUser::class, $target?->id, null, ['as' => $target?->name]);

        return true;
    }

    public static function startCustomer(Request $request, StaffUser $admin, Customer $c): void
    {
        Auth::guard('web')->login($c);
        $request->session()->put(self::CUSTOMER, ['by' => $admin->id, 'customer' => $c->id, 'at' => now()->timestamp]);
        Audit::log('impersonate_customer_start', $admin->id, Customer::class, $c->id, null, ['as' => $c->mobile]);
    }

    public static function stopCustomer(Request $request, bool $log = true): ?int
    {
        $s = self::customerSession();
        if (! $s) {
            return null;
        }
        Auth::guard('web')->logout();
        $request->session()->forget(self::CUSTOMER);
        if ($log) {
            Audit::log('impersonate_customer_stop', $s['by'], Customer::class, $s['customer']);
        }

        return $s['customer'];
    }
}
