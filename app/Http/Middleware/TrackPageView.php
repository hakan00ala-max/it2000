<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrackPageView
{
    public function handle(Request $r, Closure $next)
    {
        $response = $next($r);
        try {
            $ua = (string) $r->userAgent();
            if ($r->isMethod('GET') && $response->getStatusCode() === 200 && ! $r->expectsJson()
                && ! preg_match('/bot|crawl|spider|slurp|curl|wget|facebookexternalhit/i', $ua)) {
                \App\Support\ClientInfo::rememberFirstTouch($r);
                $token = $r->cookie('vt') ?: Str::random(32);
                $ref = parse_url((string) $r->headers->get('referer'), PHP_URL_HOST);
                PageView::create([
                    'path' => substr('/'.ltrim($r->path(), '/'), 0, 250), 'visitor_token' => $token,
                    'referrer_source' => $ref && $ref !== $r->getHost() ? substr($ref, 0, 100) : null,
                    'ip' => $r->ip(), 'created_at' => now(),
                    'device_type' => preg_match('/mobile|android|iphone/i', $ua) ? 'mobile' : 'desktop',
                    'browser' => preg_match('/(Edg|Chrome|Firefox|Safari)/', $ua, $m) ? $m[1] : null,
                    'os' => preg_match('/(Windows|Android|iPhone|Mac OS|Linux)/', $ua, $m) ? $m[1] : null,
                ]);
                if (! $r->cookie('vt')) {
                    $response->headers->setCookie(cookie('vt', $token, 60 * 24 * 365, null, null, null, true, false, 'lax'));
                }
            }
        } catch (\Throwable $e) {
            // analytics must never break the page
        }

        return $response;
    }
}
