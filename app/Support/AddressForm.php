<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The new-address form shared by checkout and "my addresses":
 * province and city come from config/iran.php (city must belong to the province,
 * or "other city" with a typed name), and the optional map pin (lat/lng) must be inside Iran.
 */
class AddressForm
{
    public const OTHER_CITY = '__other';

    /** Rough bounding box of Iran; a pin outside it is a mistake. */
    private const LAT = [24.0, 40.5];
    private const LNG = [43.5, 63.5];

    public static function provinces(): array
    {
        return config('iran.provinces', []);
    }

    public static function cities(?string $province): array
    {
        return self::provinces()[$province]['cities'] ?? [];
    }

    /** Data for the dropdown script: {province: {c: [lat,lng], cities: [...]}} */
    public static function json(): array
    {
        return collect(self::provinces())->map(fn ($p) => ['c' => $p['center'], 'cities' => $p['cities']])->all();
    }

    /** Validates the new-address fields and returns the columns for the addresses table. */
    public static function validate(Request $r): array
    {
        $labels = ['receiver_name' => 'نام گیرنده', 'receiver_mobile' => 'موبایل گیرنده', 'province' => 'استان', 'city' => 'شهر',
            'city_other' => 'نام شهر', 'address' => 'آدرس', 'postal_code' => 'کد پستی', 'lat' => 'موقعیت روی نقشه', 'lng' => 'موقعیت روی نقشه'];
        $d = $r->validate([
            'receiver_name' => 'required|string|max:100', 'receiver_mobile' => 'required|string|max:20',
            'province' => ['required', 'string', 'in:'.implode(',', array_keys(self::provinces()))],
            'city' => 'required|string|max:60',
            'city_other' => 'nullable|string|max:60',
            'address' => 'required|string|max:500', 'postal_code' => 'nullable|string|max:20',
            'lat' => 'nullable|numeric|between:'.implode(',', self::LAT).'|required_with:lng',
            'lng' => 'nullable|numeric|between:'.implode(',', self::LNG).'|required_with:lat',
        ], [
            'province.in' => 'استان را از فهرست انتخاب کنید.',
            'lat.between' => 'نقطه انتخاب‌شده روی نقشه داخل ایران نیست.', 'lng.between' => 'نقطه انتخاب‌شده روی نقشه داخل ایران نیست.',
        ], $labels);

        $errors = [];
        if ($d['city'] === self::OTHER_CITY) {
            $d['city'] = trim((string) ($d['city_other'] ?? ''));
            if ($d['city'] === '') {
                $errors['city_other'] = 'نام شهر را بنویسید.';
            }
        } elseif (! in_array($d['city'], self::cities($d['province']), true)) {
            $errors['city'] = 'شهر را از فهرست شهرهای استان '.$d['province'].' انتخاب کنید.';
        }

        $mobile = Mobile::normalize($d['receiver_mobile']);
        if (! $mobile) {
            $errors['receiver_mobile'] = 'موبایل گیرنده معتبر نیست.';
        }

        $postal = preg_replace('/\D+/', '', Mobile::digits((string) ($d['postal_code'] ?? '')));
        if ($postal !== '' && strlen($postal) !== 10) {
            $errors['postal_code'] = 'کد پستی باید ۱۰ رقم باشد.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $hasPin = isset($d['lat'], $d['lng']) && $d['lat'] !== '' && $d['lng'] !== '';

        return [
            'receiver_name' => $d['receiver_name'], 'receiver_mobile' => $mobile,
            'province' => $d['province'], 'city' => $d['city'], 'address' => $d['address'],
            'postal_code' => $postal !== '' ? $postal : null,
            'lat' => $hasPin ? round((float) $d['lat'], 7) : null,
            'lng' => $hasPin ? round((float) $d['lng'], 7) : null,
        ];
    }

    /** Links for couriers to open a pin in map apps. */
    public static function mapLinks(float $lat, float $lng): array
    {
        $ll = $lat.','.$lng;

        return [
            'Google Maps' => 'https://www.google.com/maps?q='.$ll,
            'نشان' => 'https://neshan.org/maps/@'.$ll.',16z,0p',
            'بلد' => 'https://balad.ir/location?latitude='.$lat.'&longitude='.$lng.'&zoom=16',
            'OpenStreetMap' => 'https://www.openstreetmap.org/?mlat='.$lat.'&mlon='.$lng.'#map=17/'.$lat.'/'.$lng,
        ];
    }
}
