<?php

namespace App\Support;

/** All prices are integer Toman. Rial conversion happens only inside the payment gateway layer. */
class Money
{
    /** 12325000 -> "12,325,000" (Persian digits when $persian is true) */
    public static function format(int $toman, bool $persian = true): string
    {
        $s = number_format($toman);

        return $persian ? strtr($s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) : $s;
    }

    public static function toRial(int $toman): int
    {
        return $toman * 10;
    }
}
