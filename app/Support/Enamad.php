<?php

namespace App\Support;

/**
 * eNamad (اینماد) trust seal.
 *
 * Staff paste the HTML snippet eNamad gives them (or just its trustseal link). We never store or print
 * that HTML: only the numeric id and the alphanumeric Code are kept, and the seal markup is rebuilt
 * from them, so nothing but a link/image on trustseal.enamad.ir can ever reach the page.
 */
class Enamad
{
    public const HOST = 'trustseal.enamad.ir';

    /** @return array{id:string, code:string}|null null when the text has no valid trustseal.enamad.ir link */
    public static function parse(?string $input): ?array
    {
        $input = html_entity_decode(trim((string) $input), ENT_QUOTES | ENT_HTML5);
        if ($input === '') {
            return null;
        }
        // every https link to trustseal.enamad.ir in the text (href and img src carry the same id/Code)
        if (! preg_match_all('~https://trustseal\.enamad\.ir/[^\s"\'<>]*~i', $input, $m)) {
            return null;
        }
        foreach ($m[0] as $url) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
            $q = array_change_key_case($q, CASE_LOWER);
            $id = is_string($q['id'] ?? null) ? $q['id'] : '';
            $code = is_string($q['code'] ?? null) ? $q['code'] : '';
            if (preg_match('/^\d{1,12}$/', $id) && preg_match('/^[A-Za-z0-9]{8,64}$/', $code)) {
                return ['id' => $id, 'code' => $code];
            }
        }

        return null;
    }

    public static function verifyUrl(string $id, string $code): string
    {
        return 'https://'.self::HOST.'/?'.http_build_query(['id' => $id, 'Code' => $code]);
    }

    public static function logoUrl(string $id, string $code): string
    {
        return 'https://'.self::HOST.'/logo.aspx?'.http_build_query(['id' => $id, 'Code' => $code]);
    }

    /** The original eNamad snippet, rebuilt from the stored values (shown back in the admin form). */
    public static function snippet(string $id, string $code): string
    {
        return "<a referrerpolicy='origin' target='_blank' href='".e(self::verifyUrl($id, $code))."'><img referrerpolicy='origin' src='".e(self::logoUrl($id, $code))."' alt='' style='cursor:pointer' code='".e($code)."'></a>";
    }

    /** @return array{id:string, code:string}|null the seal saved in settings, if any */
    public static function current(): ?array
    {
        $id = (string) setting('enamad_id');
        $code = (string) setting('enamad_code');

        return (preg_match('/^\d{1,12}$/', $id) && preg_match('/^[A-Za-z0-9]{8,64}$/', $code)) ? ['id' => $id, 'code' => $code] : null;
    }
}
