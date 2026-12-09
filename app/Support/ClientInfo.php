<?php

namespace App\Support;

use App\Models\PageView;
use Illuminate\Http\Request;

/**
 * What we can tell about the customer's device and visit when they place an order.
 * Stored only on the order (orders.client_ip + orders.client_info) and shown only in the admin panel.
 * Browser-side values (screen, timezone, Client Hints) come from hidden fields filled by the checkout
 * script; they are self-reported, so they are cut short and treated as plain text.
 */
class ClientInfo
{
    public static function capture(Request $r): array
    {
        $ua = mb_substr((string) $r->userAgent(), 0, 500);
        $info = UserAgent::parse($ua);
        $clip = fn ($k, $n) => ($v = trim(strip_tags((string) $r->input($k, '')))) !== '' ? mb_substr($v, 0, $n) : null;

        // Client Hints (Chrome, Edge, Samsung, Opera...): the real Windows/macOS/Android version and the phone model
        $platform = $clip('ch_platform', 30);
        $pver = $clip('ch_platform_version', 20);
        if ($platform && $pver && preg_match('/^\d+(\.\d+)*$/', $pver)) {
            $major = (int) $pver;
            $info['os'] = match ($platform) {
                'Windows' => $major >= 13 ? 'Windows 11' : ($major > 0 ? 'Windows 10' : $info['os']),
                'macOS' => 'macOS '.implode('.', array_slice(explode('.', $pver), 0, 2)),
                'Android' => 'Android '.$major,
                default => $info['os'],
            };
        }
        if ($m = $clip('ch_model', 60)) {
            $info['model'] = $m;
        }

        $screen = $clip('client_screen', 40);
        $first = (array) $r->session()->get('first_touch', []);
        $vt = $r->cookie('vt');

        return array_filter($info + [
            'user_agent' => $ua ?: null,
            'language' => self::language((string) $r->header('Accept-Language')),
            'screen' => $screen && preg_match('/^[\d.x@ ]+$/', $screen) ? $screen : null,
            'timezone' => ($tz = $clip('client_tz', 50)) && preg_match('/^[A-Za-z_\/+\-0-9]+$/', $tz) ? $tz : null,
            'touch' => $r->input('client_touch') === '1' ? true : null,
            'referrer' => isset($first['ref']) ? mb_substr((string) $first['ref'], 0, 250) : null,
            'landing' => isset($first['landing']) ? mb_substr((string) $first['landing'], 0, 250) : null,
            'first_seen' => $first['at'] ?? null,
            'page_views' => $vt ? PageView::human()->where('visitor_token', $vt)->where('created_at', '>=', now()->subDays(30))->count() ?: null : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** First language of Accept-Language, e.g. "fa-IR". */
    public static function language(string $header): ?string
    {
        return preg_match('/^\s*([a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})?)/', $header, $m) ? $m[1] : null;
    }

    /** First visit of this browser session: where the customer came from and which page they landed on. */
    public static function rememberFirstTouch(Request $r): void
    {
        if (! $r->hasSession() || $r->session()->has('first_touch')) {
            return;
        }
        $ref = (string) $r->headers->get('referer');
        $host = parse_url($ref, PHP_URL_HOST);
        $r->session()->put('first_touch', [
            'ref' => $host && $host !== $r->getHost() ? mb_substr($ref, 0, 250) : null,
            'landing' => mb_substr('/'.ltrim($r->getRequestUri(), '/'), 0, 250),
            'at' => now()->toIso8601String(),
        ]);
    }
}
