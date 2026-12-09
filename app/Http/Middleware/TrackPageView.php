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
        // one-time code the page posts back from the browser (shop.js) to prove a person is looking at it
        $beacon = Str::random(20);
        $r->attributes->set('pv_beacon', $beacon);
        $response = $next($r);
        try {
            $ua = (string) $r->userAgent();
            if ($r->isMethod('GET') && $response->getStatusCode() === 200 && ! $r->expectsJson() && ! self::ignored($r, $ua)) {
                \App\Support\ClientInfo::rememberFirstTouch($r);
                $token = $r->cookie('vt') ?: Str::random(32);
                $ref = parse_url((string) $r->headers->get('referer'), PHP_URL_HOST);
                PageView::create([
                    'path' => substr('/'.ltrim($r->path(), '/'), 0, 250), 'visitor_token' => $token,
                    'referrer_source' => $ref && $ref !== $r->getHost() ? substr($ref, 0, 100) : null,
                    'ip' => self::maskIp($r->ip()), 'created_at' => now(), 'beacon' => $beacon, 'confirmed' => false,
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

    /** Bots, link previews, browser prefetches and staff checking the shop are not visits. */
    public static function ignored(Request $r, string $ua): bool
    {
        return $ua === ''
            || preg_match('/bot|crawl|spider|slurp|curl|wget|python|java\/|go-http|okhttp|axios|node-fetch|headless|phantom|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|preview|facebookexternalhit|embedly|whatsapp|telegram|semrush|ahrefs|mj12|petal|bytespider|gptbot|claude|perplexity/i', $ua)
            || in_array(strtolower((string) ($r->headers->get('Sec-Purpose') ?? $r->headers->get('Purpose'))), ['prefetch', 'prefetch;prerender'], true)
            || auth('staff')->check();
    }

    /** Privacy: keep only the network part of the address (last IPv4 block / last 80 bits of IPv6 zeroed). */
    public static function maskIp(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return preg_replace('/\.\d+$/', '.0', $ip);
        }
        $bin = @inet_pton($ip);

        return $bin === false ? null : inet_ntop(substr($bin, 0, 6).str_repeat("\0", 10));
    }
}
