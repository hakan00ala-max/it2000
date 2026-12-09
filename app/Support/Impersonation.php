<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\StaffUser;
use Illuminate\Support\Facades\Auth;

/**
 * "Sign in as" for admins: see the panel exactly as another staff member sees it, or the shop as a given customer.
 * The real admin is remembered in the session; a coloured bar on every page shows who you are acting as and
 * brings you back with one click. Starting, stopping and every audit entry made meanwhile name the real admin.
 */
class Impersonation
{
    public const PERM = 'staff.impersonate';
    private const KEY = 'impersonation';

    /** @return array{type:string,by:int,by_name:string,by_fp:string,target:int,name:string,at:string}|null */
    public static function current(): ?array
    {
        $v = session(self::KEY);

        return is_array($v) ? $v : null;
    }

    public static function active(string $type = null): bool
    {
        $c = self::current();

        return $c !== null && ($type === null || $c['type'] === $type);
    }

    /** Why the actor may not sign in as this staff member, or null when allowed. */
    public static function staffRefusal(StaffUser $actor, StaffUser $target): ?string
    {
        return match (true) {
            ! $actor->can(self::PERM) => 'شما اجازه ورود به جای دیگران را ندارید.',
            self::active() => 'اول از حالت «ورود به جای کاربر» فعلی خارج شوید.',
            $actor->id === $target->id => 'این حساب خود شماست.',
            ! $target->isActive() => 'این کارمند غیرفعال است.',
            $target->can(self::PERM) => 'ورود به جای مدیر کل دیگر مجاز نیست.',
            ! StaffAccess::withinReach($actor, $target->role) => 'دسترسی‌های این کارمند از شما بیشتر است.',
            default => null,
        };
    }

    public static function customerRefusal(StaffUser $actor, Customer $c): ?string
    {
        return match (true) {
            ! $actor->can(self::PERM) => 'شما اجازه ورود به جای دیگران را ندارید.',
            self::active() => 'اول از حالت «ورود به جای کاربر» فعلی خارج شوید.',
            $c->status === 'suspended' => 'این مشتری مسدود است؛ اول رفع مسدودی کنید.',
            default => null,
        };
    }

    public static function startStaff(StaffUser $actor, StaffUser $target): void
    {
        self::remember('staff', $actor, $target->id, $target->name);
        Auth::guard('staff')->login($target);
        session()->put('staff_fp', $target->sessionFingerprint());
        Audit::log('impersonate_start', $actor->id, StaffUser::class, $target->id, null, ['as' => 'staff', 'name' => $target->name]);
    }

    public static function startCustomer(StaffUser $actor, Customer $c): void
    {
        $name = trim($c->first_name.' '.$c->last_name) ?: $c->mobile;
        self::remember('customer', $actor, $c->id, $name);
        Auth::guard('web')->login($c);
        Audit::log('impersonate_start', $actor->id, Customer::class, $c->id, null, ['as' => 'customer', 'name' => $name]);
    }

    /** Back to the real admin. Returns the impersonation that ended (null when there was none). */
    public static function stop(): ?array
    {
        $c = self::current();
        if (! $c) {
            return null;
        }
        session()->forget(self::KEY);
        if ($c['type'] === 'staff') {
            $admin = StaffUser::find($c['by']);
            if ($admin) {
                Auth::guard('staff')->login($admin);
                // the admin's own fingerprint from before: if their password changed meanwhile, EnsureStaff signs them out
                session()->put('staff_fp', $c['by_fp']);
            } else {
                Auth::guard('staff')->logout();
            }
            Audit::log('impersonate_stop', $c['by'], StaffUser::class, $c['target']);
        } else {
            Auth::guard('web')->logout();
            Audit::log('impersonate_stop', $c['by'], Customer::class, $c['target']);
        }

        return $c;
    }

    private static function remember(string $type, StaffUser $actor, int $target, string $name): void
    {
        session()->put(self::KEY, [
            'type' => $type, 'by' => $actor->id, 'by_name' => $actor->name, 'by_fp' => (string) session('staff_fp'),
            'target' => $target, 'name' => $name, 'at' => now()->toIso8601String(),
        ]);
    }
}
