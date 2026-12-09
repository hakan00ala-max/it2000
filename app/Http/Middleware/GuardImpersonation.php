<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;

/**
 * While an admin is viewing the site or panel as someone else, nothing may be changed in that
 * person's name: every form submit is refused except ending the impersonation or signing out.
 */
class GuardImpersonation
{
    private const ALLOWED = ['impersonate.stop', 'staff.logout', 'logout'];

    public function handle(Request $request, Closure $next)
    {
        $c = Impersonation::customerSession();
        if ($c && (auth('staff')->id() !== $c['by'] || auth('web')->id() !== $c['customer'])) {
            // the admin signed out of the panel (or someone else signed in): end the customer view too
            Impersonation::stopCustomer($request, false);
            $c = null;
        }

        $readOnly = Impersonation::staffSession() || ($c && ! $request->is('admin', 'admin/*'));
        if ($readOnly && ! $request->isMethodSafe() && ! in_array($request->route()?->getName(), self::ALLOWED, true)) {
            $msg = 'در حالت «ورود به‌جای کاربر» فقط می‌توانید ببینید؛ ثبت و تغییر انجام نمی‌شود.';

            return $request->expectsJson() ? response()->json(['message' => $msg], 403) : back()->with('error', $msg);
        }

        return $next($request);
    }
}
