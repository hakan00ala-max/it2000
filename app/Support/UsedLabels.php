<?php

namespace App\Support;

class UsedLabels
{
    public const CONDITIONS = ['like_new' => 'در حد نو', 'clean' => 'کارکرده تمیز', 'used' => 'کارکرده'];

    public static function condition(?string $c): string
    {
        return self::CONDITIONS[$c] ?? (string) $c;
    }
}
