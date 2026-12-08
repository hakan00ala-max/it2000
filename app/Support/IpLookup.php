<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Approximate location (country / province / city) and ISP of an IP address, from a free web API.
 *
 * Looked up lazily, the first time staff open an order, and then kept on the order in
 * client_info['ip_geo'], so the customer's checkout never waits for a third-party service.
 * Private, local and reserved addresses are never sent anywhere. A failed lookup never throws:
 * it is remembered for a while (cache) so the admin page is not slowed down on every visit.
 *
 * Providers are tried in order (config it2000.ip_lookup.providers): ipwho.is (HTTPS) and ip-api.com
 * (HTTP only on its free plan). Both answer in English; Iranian provinces, big cities and the main
 * Iranian ISPs are turned into Persian here, anything else is shown as the API gave it.
 */
class IpLookup
{
    /** Is this a public address worth looking up? */
    public static function isPublic(?string $ip): bool
    {
        return $ip !== null && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * The location of the order's IP: from the order if already looked up, otherwise looked up now and saved.
     * Returns null when there is nothing to show (no IP, private IP, lookup off or failed).
     */
    public static function forOrder(Order $o): ?array
    {
        $ci = $o->client_info ?? [];
        if (! empty($ci['ip_geo'])) {
            return $ci['ip_geo'];
        }
        if (! config('it2000.ip_lookup.enabled') || ! self::isPublic($o->client_ip)) {
            return null;
        }
        $geo = self::lookup($o->client_ip);
        if ($geo) {
            $ci['ip_geo'] = $geo;
            $o->forceFill(['client_info' => $ci])->saveQuietly();
        }

        return $geo;
    }

    /** Asks the providers in turn. Null if none answered (the failure is remembered for a while). */
    public static function lookup(string $ip): ?array
    {
        if (! self::isPublic($ip)) {
            return null;
        }
        $failKey = 'ip_lookup_failed:'.$ip;
        if (Cache::has($failKey)) {
            return null;
        }
        $errors = [];
        foreach ((array) config('it2000.ip_lookup.providers', []) as $provider) {
            try {
                $geo = match ($provider) {
                    'ipwhois' => self::ipwhois($ip),
                    'ipapi' => self::ipapi($ip),
                    default => null,
                };
                if ($geo) {
                    return self::localize($geo + ['source' => $provider, 'at' => now()->toIso8601String()]);
                }
                $errors[] = "$provider: no data";
            } catch (\Throwable $e) {
                $errors[] = "$provider: ".mb_substr($e->getMessage(), 0, 150);
            }
        }
        Log::info('IP lookup failed for '.$ip.' ('.implode('; ', $errors).')');
        Cache::put($failKey, true, now()->addMinutes((int) config('it2000.ip_lookup.retry_minutes', 30)));

        return null;
    }

    private static function http()
    {
        $t = (float) config('it2000.ip_lookup.timeout', 3);

        return Http::connectTimeout($t)->timeout($t)->acceptJson()->withHeaders(['User-Agent' => 'it2000-shop']);
    }

    private static function ipwhois(string $ip): ?array
    {
        $j = self::http()->get('https://ipwho.is/'.rawurlencode($ip), ['lang' => 'en'])->throw()->json();
        if (! is_array($j) || ($j['success'] ?? false) !== true) {
            return null;
        }

        return self::clean([
            'country' => $j['country'] ?? null,
            'country_code' => $j['country_code'] ?? null,
            'region' => $j['region'] ?? null,
            'city' => $j['city'] ?? null,
            'isp' => data_get($j, 'connection.isp') ?: data_get($j, 'connection.org'),
            'org' => data_get($j, 'connection.org'),
            'asn' => data_get($j, 'connection.asn') ? 'AS'.data_get($j, 'connection.asn') : null,
        ]);
    }

    private static function ipapi(string $ip): ?array
    {
        $j = self::http()->get('http://ip-api.com/json/'.rawurlencode($ip), [
            'fields' => 'status,message,country,countryCode,regionName,city,isp,org,as',
        ])->throw()->json();
        if (! is_array($j) || ($j['status'] ?? '') !== 'success') {
            return null;
        }

        return self::clean([
            'country' => $j['country'] ?? null,
            'country_code' => $j['countryCode'] ?? null,
            'region' => $j['regionName'] ?? null,
            'city' => $j['city'] ?? null,
            'isp' => ($j['isp'] ?? null) ?: ($j['org'] ?? null),
            'org' => $j['org'] ?? null,
            'asn' => preg_match('/^AS\d+/', (string) ($j['as'] ?? ''), $m) ? $m[0] : null,
        ]);
    }

    /** Plain short strings only (the API answer is outside data). Null if there is not even a country. */
    private static function clean(array $geo): ?array
    {
        $geo = array_map(fn ($v) => is_scalar($v) && ($v = trim(strip_tags((string) $v))) !== '' ? mb_substr($v, 0, 100) : null, $geo);
        if (isset($geo['country_code']) && ! preg_match('/^[A-Za-z]{2}$/', $geo['country_code'])) {
            $geo['country_code'] = null;
        }
        if ($geo['country_code']) {
            $geo['country_code'] = strtoupper($geo['country_code']);
        }

        return $geo['country'] || $geo['country_code'] ? array_filter($geo, fn ($v) => $v !== null) : null;
    }

    /** Adds Persian names (country_fa, region_fa, city_fa, isp_fa) where we know them. */
    public static function localize(array $geo): array
    {
        if (($geo['country_code'] ?? null) === 'IR') {
            $geo['country_fa'] = 'ایران';
            if ($p = self::match($geo['region'] ?? '', self::PROVINCES)) {
                $geo['region_fa'] = $p;
            }
            if ($c = self::match($geo['city'] ?? '', self::CITIES, exact: true)) {
                $geo['city_fa'] = $c;
            }
        }
        if ($isp = self::match(($geo['isp'] ?? '').' '.($geo['org'] ?? ''), self::ISPS)) {
            $geo['isp_fa'] = $isp;
        }

        return $geo;
    }

    private static function norm(string $s): string
    {
        $s = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s);
        $s = preg_replace('/\b(province|ostan-?e|ostan|county|shahrestan-?e)\b/', ' ', $s);

        return preg_replace('/[^a-z]/', '', $s);
    }

    /** First Persian name whose English spelling matches (exact, or contained in the text). */
    private static function match(string $text, array $map, bool $exact = false): ?string
    {
        $t = self::norm($text);
        if ($t === '') {
            return null;
        }
        foreach ($map as $fa => $spellings) {
            foreach ($spellings as $en) {
                $e = self::norm($en);
                if ($t === $e || (! $exact && str_contains($t, $e))) {
                    return $fa;
                }
            }
        }

        return null;
    }

    /** Persian province => English spellings used by geo-IP databases (longest / most specific first). */
    private const PROVINCES = [
        'خراسان رضوی' => ['Razavi Khorasan', 'Khorasan-e Razavi', 'Khorasan Razavi'],
        'خراسان شمالی' => ['North Khorasan', 'Khorasan-e Shomali'],
        'خراسان جنوبی' => ['South Khorasan', 'Khorasan-e Jonubi'],
        'آذربایجان شرقی' => ['East Azerbaijan', 'Azarbayjan-e Sharqi', 'East Azarbaijan'],
        'آذربایجان غربی' => ['West Azerbaijan', 'Azarbayjan-e Gharbi', 'West Azarbaijan'],
        'چهارمحال و بختیاری' => ['Chaharmahal', 'Bakhtiari'],
        'کهگیلویه و بویراحمد' => ['Kohgiluyeh', 'Boyer-Ahmad', 'Boyer Ahmad'],
        'سیستان و بلوچستان' => ['Sistan', 'Baluchestan', 'Baluchistan'],
        'تهران' => ['Tehran', 'Teheran'],
        'البرز' => ['Alborz'],
        'اصفهان' => ['Isfahan', 'Esfahan'],
        'فارس' => ['Fars'],
        'اردبیل' => ['Ardabil', 'Ardebil'],
        'گیلان' => ['Gilan', 'Guilan'],
        'مازندران' => ['Mazandaran'],
        'گلستان' => ['Golestan'],
        'سمنان' => ['Semnan'],
        'قم' => ['Qom', 'Qum'],
        'قزوین' => ['Qazvin'],
        'زنجان' => ['Zanjan'],
        'مرکزی' => ['Markazi'],
        'همدان' => ['Hamadan', 'Hamedan'],
        'کردستان' => ['Kurdistan', 'Kordestan'],
        'کرمانشاه' => ['Kermanshah'],
        'ایلام' => ['Ilam'],
        'لرستان' => ['Lorestan', 'Luristan'],
        'خوزستان' => ['Khuzestan'],
        'بوشهر' => ['Bushehr', 'Bushire'],
        'هرمزگان' => ['Hormozgan'],
        'کرمان' => ['Kerman'],
        'یزد' => ['Yazd'],
    ];

    /** Big cities only; anything else is shown in English. */
    private const CITIES = [
        'تهران' => ['Tehran'], 'مشهد' => ['Mashhad'], 'اصفهان' => ['Isfahan', 'Esfahan'], 'کرج' => ['Karaj'],
        'شیراز' => ['Shiraz'], 'تبریز' => ['Tabriz'], 'قم' => ['Qom'], 'اهواز' => ['Ahvaz', 'Ahwaz'],
        'کرمانشاه' => ['Kermanshah'], 'ارومیه' => ['Urmia', 'Orumiyeh'], 'رشت' => ['Rasht'], 'زاهدان' => ['Zahedan'],
        'کرمان' => ['Kerman'], 'یزد' => ['Yazd'], 'همدان' => ['Hamadan', 'Hamedan'], 'اراک' => ['Arak'],
        'اردبیل' => ['Ardabil'], 'بندرعباس' => ['Bandar Abbas'], 'ساری' => ['Sari'], 'قزوین' => ['Qazvin'],
        'زنجان' => ['Zanjan'], 'گرگان' => ['Gorgan'], 'سنندج' => ['Sanandaj'], 'خرم‌آباد' => ['Khorramabad'],
        'بوشهر' => ['Bushehr'], 'بیرجند' => ['Birjand'], 'بجنورد' => ['Bojnurd'], 'سمنان' => ['Semnan'],
        'ایلام' => ['Ilam'], 'یاسوج' => ['Yasuj'], 'شهرکرد' => ['Shahr-e Kord', 'Shahrekord'], 'کاشان' => ['Kashan'],
        'اسلامشهر' => ['Eslamshahr'], 'شهریار' => ['Shahriar', 'Shahriyar'], 'بابل' => ['Babol'], 'آمل' => ['Amol'],
        'نیشابور' => ['Neyshabur', 'Nishapur'], 'سبزوار' => ['Sabzevar'], 'دزفول' => ['Dezful'], 'قائم‌شهر' => ['Qaem Shahr', 'Ghaemshahr'],
    ];

    /** Main Iranian internet providers (text found in the ISP or organisation name). */
    private const ISPS = [
        'ایرانسل' => ['Irancell', 'Iran Cell'],
        'همراه اول' => ['Mobile Communication Company of Iran', 'MCCI', 'Hamrah'],
        'رایتل' => ['Rightel', 'Tamin Telecom'],
        'شاتل' => ['Shatel'],
        'آسیاتک' => ['Asiatech'],
        'پارس‌آنلاین' => ['Pars Online', 'ParsOnline'],
        'مبین‌نت' => ['Mobinnet', 'Mobin Net'],
        'افرانت' => ['Afranet'],
        'پیشگامان' => ['Pishgaman'],
        'های‌وب' => ['HiWeb'],
        'رسپینا' => ['Respina'],
        'زی‌تل' => ['Zitel'],
        'ابر آروان' => ['Arvan', 'Noyan Abr'],
        'شرکت ارتباطات زیرساخت' => ['Telecommunication Infrastructure', 'Infrastructure Communication', 'Information Technology Company'],
        'مخابرات ایران' => ['Iran Telecommunication', 'Telecommunication Company of Iran'],
        'شرکت ارتباطات داده (دیتا)' => ['Data Communication Company'],
    ];
}
