<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Basic browser security headers on every response:
 * no framing (clickjacking), no MIME sniffing, limited referrer, HSTS on HTTPS.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $h = $response->headers;
        $h->set('X-Frame-Options', 'SAMEORIGIN', false);
        $h->set('X-Content-Type-Options', 'nosniff', false);
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)', false);
        // Baseline CSP that the current templates (inline styles/scripts) do not break:
        // no plugins, no <base> hijacking, no framing by other sites.
        $h->set('Content-Security-Policy', "object-src 'none'; base-uri 'self'; frame-ancestors 'self'", false);
        if (! headers_sent()) {
            header_remove('X-Powered-By'); // don't advertise the PHP version
        }
        if (app()->environment('staging')) {
            $h->set('X-Robots-Tag', 'noindex, nofollow', false); // the test copy must never show up in search results
        }
        if ($request->isSecure() && app()->isProduction()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000', false);
        }

        return $response;
    }
}
