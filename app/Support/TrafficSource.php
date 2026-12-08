<?php

namespace App\Support;

/**
 * Where an order's buyer first came from, read from the order's saved client_info:
 * a utm_source tag on the landing page wins, otherwise the referring site's host.
 * No referrer means the visitor typed the address, used a bookmark or came from an app that hides it.
 * Orders placed before visit info was recorded have no client_info and are "unknown".
 */
class TrafficSource
{
    /** Display order and Persian labels. */
    public const LABELS = [
        'google' => 'گوگل', 'instagram' => 'اینستاگرام', 'telegram' => 'تلگرام', 'whatsapp' => 'واتس‌اپ',
        'torob' => 'ترب', 'emalls' => 'ایمالز', 'search' => 'سایر موتورهای جستجو', 'referral' => 'سایت‌های دیگر',
        'direct' => 'مستقیم یا ذخیره‌شده', 'unknown' => 'نامشخص (قدیمی)',
    ];

    private const HOSTS = [
        'google' => ['google.'], 'instagram' => ['instagram.com', 'l.instagram.com'], 'telegram' => ['t.me', 'telegram.', 'web.telegram.org'],
        'whatsapp' => ['whatsapp.', 'wa.me'], 'torob' => ['torob.'], 'emalls' => ['emalls.'],
        'search' => ['bing.', 'yandex.', 'duckduckgo.', 'yahoo.', 'ecosia.', 'zarebin.', 'gerdoo.', 'parsijoo.', 'yooz.'],
    ];

    public static function classify(?array $ci): string
    {
        if (! $ci) {
            return 'unknown';
        }
        $landing = (string) ($ci['landing'] ?? '');
        if ($landing !== '' && ($q = parse_url($landing, PHP_URL_QUERY))) {
            parse_str($q, $params);
            $utm = strtolower(trim((string) ($params['utm_source'] ?? '')));
            if ($utm !== '') {
                foreach (['instagram' => ['instagram', 'ig', 'insta'], 'telegram' => ['telegram', 'tg'], 'whatsapp' => ['whatsapp', 'wa'], 'google' => ['google', 'gads', 'adwords'], 'torob' => ['torob'], 'emalls' => ['emalls']] as $k => $names) {
                    if (in_array($utm, $names, true)) {
                        return $k;
                    }
                }

                return 'referral';
            }
        }
        $ref = (string) ($ci['referrer'] ?? '');
        if ($ref === '') {
            return 'direct';
        }
        $host = strtolower((string) (parse_url($ref, PHP_URL_HOST) ?: $ref));
        $host = preg_replace('/^www\./', '', $host);
        foreach (self::HOSTS as $k => $needles) {
            foreach ($needles as $n) {
                if (str_starts_with($host, $n) || str_contains($host, '.'.$n) || $host === rtrim($n, '.')) {
                    return $k;
                }
            }
        }

        return 'referral';
    }
}
