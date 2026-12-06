<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A customer that staff suspend (or delete) is signed out on their next request,
 * instead of keeping a working session until it expires.
 */
class EnsureCustomerActive
{
    public function handle(Request $request, Closure $next)
    {
        $c = Auth::guard('web')->user();
        if ($c && ($c->status === 'suspended' || (method_exists($c, 'trashed') && $c->trashed()))) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['mobile' => 'حساب شما فعال نیست. با پشتیبانی تماس بگیرید.']);
        }

        return $next($request);
    }
}
