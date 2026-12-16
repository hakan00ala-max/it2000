<?php

namespace App\Support;

/**
 * The store's addresses shown on the contact page and in the footer.
 * Location 1 uses the original keys (address, phone, working_hours, map_*); location 2 uses the same keys with a "2"
 * (address2, phone2, working_hours2, map2_*). Each one can have its own title, e.g. «دفتر مرکزی» / «انبار تحویل کالا».
 */
class StoreLocations
{
    /** setting keys of each location: field => [key of location 1, key of location 2] */
    public const KEYS = [
        'title' => ['address_title', 'address2_title'],
        'address' => ['address', 'address2'],
        'phone' => ['phone', 'phone2'],
        'hours' => ['working_hours', 'working_hours2'],
        'map_google' => ['map_google', 'map2_google'],
        'map_neshan' => ['map_neshan', 'map2_neshan'],
        'map_balad' => ['map_balad', 'map2_balad'],
        'map_embed' => ['map_embed', 'map2_embed'],
    ];

    /** checkbox keys: show this location's map on the contact page (unset = shown) */
    public const SHOW_MAP = ['map_show', 'map2_show'];

    /**
     * Locations to show. The first is always there (it carries the main phone); the second only once it has an address or phone.
     *
     * @return list<array{n:int,title:?string,address:?string,phone:?string,hours:?string,map_google:?string,map_neshan:?string,map_balad:?string,map_embed:?string,show_map:bool}>
     */
    public static function all(): array
    {
        $out = [];
        foreach ([0, 1] as $i) {
            $loc = ['n' => $i + 1];
            foreach (self::KEYS as $field => $keys) {
                $v = trim((string) setting($keys[$i]));
                $loc[$field] = $v === '' ? null : $v;
            }
            $loc['show_map'] = setting(self::SHOW_MAP[$i], '1') !== '0';
            if ($i === 0) {
                $loc['phone'] ??= '021-41603';
            } elseif (! $loc['address'] && ! $loc['phone']) {
                continue;
            }
            $out[] = $loc;
        }

        return $out;
    }

    /** digits for a tel: link */
    public static function tel(?string $phone): string
    {
        return preg_replace('/\D/', '', digits_en((string) $phone));
    }
}
