<?php

namespace App\Support;

/**
 * Links typed by staff (menus, banners, maps, license pages) end up in href="".
 * Only site paths ("/discounts"), http(s) URLs, tel: and mailto: are allowed, so a
 * "javascript:" or "data:" link can never run script in a customer's browser.
 */
class SafeUrl
{
    public static function isSafe(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return false; // control characters, spaces and backslashes are used to smuggle schemes past browsers
        }
        if ($url[0] === '#') {
            return true;
        }
        if ($url[0] === '/') {
            return ! str_starts_with($url, '//'); // "//evil.com" is another site
        }
        if (! str_contains($url, ':')) {
            return true; // relative path such as "discounts" (no scheme at all)
        }
        if (preg_match('#^https?://[^/?\#]#i', $url)) {
            return (bool) parse_url($url, PHP_URL_HOST);
        }

        return (bool) preg_match('/^(tel|mailto):[^:]+$/i', $url);
    }

    /** For views: the link itself when safe, otherwise $fallback. */
    public static function or(?string $url, string $fallback = '#'): string
    {
        if (! self::isSafe($url)) {
            return $fallback;
        }
        $url = trim($url);

        return str_contains($url, ':') || $url[0] === '#' ? $url : url($url);
    }
}
