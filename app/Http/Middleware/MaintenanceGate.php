<?php

namespace App\Http\Middleware;

use App\Support\SiteSwitch;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * While the site is closed from the dashboard, visitors get a friendly "we are updating" page (HTTP 503 +
 * Retry-After, so Google keeps the pages indexed). Signed-in staff browse normally, the panel and its login
 * stay open, and bank callbacks still finish payments that were already in progress.
 */
class MaintenanceGate
{
    private const OPEN = ['admin', 'admin/*', 'payment/callback/*', 'robots.txt', 'up'];

    public function handle(Request $request, Closure $next)
    {
        $m = SiteSwitch::maintenance();
        if (! $m || $request->is(...self::OPEN) || Auth::guard('staff')->check()) {
            return $next($request);
        }

        $until = ! empty($m['until']) ? \Illuminate\Support\Carbon::parse($m['until']) : null;
        $retry = $until && $until->isFuture() ? (int) now()->diffInSeconds($until) : 1800;
        if ($request->expectsJson()) {
            return response()->json(['message' => 'سایت در حال به‌روزرسانی است.'], 503, ['Retry-After' => $retry]);
        }

        return response()->view('maintenance', ['m' => $m, 'until' => $until && $until->isFuture() ? $until : null], 503)
            ->header('Retry-After', (string) $retry)
            ->header('Cache-Control', 'no-store');
    }
}
