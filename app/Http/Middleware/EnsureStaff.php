<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Admin area gate: signed in, active, password changed, 2FA enabled (when required). */
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('staff')->user();

        if (! $user) {
            return redirect()->guest(route('staff.login'));
        }
        if (! hash_equals($user->sessionFingerprint(), (string) $request->session()->get('staff_fp'))) {
            // password or 2FA was changed/reset since this session signed in
            Auth::guard('staff')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('staff.login')->withErrors(['identifier' => 'رمز یا ورود دومرحله‌ای حساب تغییر کرده است. دوباره وارد شوید.']);
        }
        if (! $user->isActive()) {
            Auth::guard('staff')->logout();

            return redirect()->route('staff.login')->withErrors(['identifier' => 'حساب شما غیرفعال است.']);
        }

        if (session()->has(\App\Support\Impersonation::STAFF)) {
            return $next($request); // viewing as this staff member: their own password/2FA setup is not the admin's job
        }

        $route = $request->route()?->getName();
        $free = ['staff.password', 'staff.password.update', 'staff.2fa.setup', 'staff.2fa.setup.confirm', 'staff.logout'];

        if ($user->must_change_password && ! in_array($route, $free, true)) {
            return redirect()->route('staff.password');
        }
        if (config('it2000.staff.two_factor_required') && ! $user->two_factor_confirmed_at && ! in_array($route, $free, true)) {
            return redirect()->route('staff.2fa.setup');
        }

        return $next($request);
    }
}
