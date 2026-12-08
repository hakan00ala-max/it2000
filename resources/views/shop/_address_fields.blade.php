{{-- New-address fields shared by checkout and "my addresses": province/city dropdowns and an optional map pin.
     $regions = AddressForm::json(); $name / $mobile = defaults for the receiver. --}}
@php
    $other = \App\Support\AddressForm::OTHER_CITY;
    $prov = old('province', 'تهران');
    $provCities = $regions[$prov]['cities'] ?? [];
    $city = old('city', $provCities[0] ?? '');
    $cityOther = old('city_other', '');
@endphp
<div class="f2"><div class="f"><label for="rn">نام گیرنده</label><input id="rn" name="receiver_name" value="{{ old('receiver_name', $name ?? '') }}" autocomplete="name"></div><div class="f"><label for="rm">موبایل گیرنده</label><input id="rm" name="receiver_mobile" type="tel" inputmode="numeric" autocomplete="tel" value="{{ old('receiver_mobile', $mobile ?? '') }}" style="direction:ltr;text-align:right"></div></div>
<div class="f2" data-region>
<div class="f"><label for="pv">استان</label><select id="pv" name="province" data-province>
@foreach ($regions as $p => $r)<option value="{{ $p }}" @selected($prov === $p)>{{ $p }}</option>@endforeach
</select></div>
<div class="f"><label for="ct">شهر</label><select id="ct" name="city" data-city>
@foreach ($provCities as $c)<option value="{{ $c }}" @selected($city === $c)>{{ $c }}</option>@endforeach
<option value="{{ $other }}" @selected($city === $other)>شهر دیگر…</option>
</select>
<input id="ct2" name="city_other" value="{{ $cityOther }}" placeholder="نام شهر یا روستا" aria-label="نام شهر" data-city-other @if ($city !== $other) hidden @endif></div>
</div>
<div class="f"><label for="ad">آدرس کامل</label><textarea id="ad" name="address" rows="2" placeholder="خیابان، کوچه، پلاک، طبقه و واحد">{{ old('address') }}</textarea></div>
<div class="f"><label for="pc">کد پستی (اختیاری)</label><input id="pc" name="postal_code" inputmode="numeric" autocomplete="postal-code" maxlength="12" value="{{ old('postal_code') }}" placeholder="۱۰ رقم" style="direction:ltr;text-align:right"></div>
<div class="f addr-map" data-map hidden>
<label>موقعیت روی نقشه (اختیاری)</label>
<span class="hint">برای تحویل سریع‌تر، نقشه را جابه‌جا کنید تا سنجاق روی محل دقیق شما قرار بگیرد، یا دکمه «موقعیت من» را بزنید.</span>
<div class="map-box"><div class="map" data-map-canvas aria-label="نقشه انتخاب موقعیت"></div>
<button type="button" class="btn sm out map-locate" data-map-locate>موقعیت من</button></div>
<div class="map-state"><span data-map-status class="hint">هنوز موقعیتی انتخاب نشده است.</span> <button type="button" class="link-btn" data-map-clear hidden>حذف موقعیت</button></div>
<input type="hidden" name="lat" value="{{ old('lat') }}" data-lat><input type="hidden" name="lng" value="{{ old('lng') }}" data-lng>
</div>
<script type="application/json" id="iran-regions">@json($regions)</script>
@once
@push('head')<link rel="stylesheet" href="{{ asset_v('vendor/leaflet/leaflet.css') }}">@endpush
@push('scripts')<script src="{{ asset_v('vendor/leaflet/leaflet.js') }}"></script><script src="{{ asset_v('js/address.js') }}"></script>@endpush
@endonce
