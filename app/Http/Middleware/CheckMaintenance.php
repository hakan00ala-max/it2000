<?php

namespace App\Http\Middleware;

use App\Support\Maintenance;
use Closure;
use Illuminate\Http\Request;

/**
 * Shows the "we are updating" page to customers while maintenance mode is on.
 * Never blocked: the admin panel (so staff can sign in and reopen the site), the bank's payment
 * return (a payment in progress must still be recorded) and staff who are signed in (to check the site).
 */
class CheckMaintenance
{
    private const OPEN = ['admin', 'admin/*', 'payment/callback/*', 'up'];

    public function handle(Request $request, Closure $next)
    {
        if (! Maintenance::on() || $request->is(...self::OPEN) || auth('staff')->check()) {
            return $next($request);
        }

        $until = Maintenance::until();

        return response()->view('maintenance', ['message' => Maintenance::message(), 'until' => $until], 503)
            ->header('Retry-After', (string) ($until ? max(60, $until->timestamp - time()) : 1800))
            ->header('Cache-Control', 'no-store');
    }
}
