@extends('shop.layout')
@section('title', 'تماس با ما')
@section('content')
<main class="wrap"><h1 class="h1">تماس با ما</h1>
<div class="row">
<section class="card" style="flex:1 1 380px;min-width:0;line-height:2.2">
<h2 class="h2">{{ setting('company', 'تامین اندیشه میهن') }}</h2>
<div><span aria-hidden="true">📍</span> <span class="sr-only">آدرس:</span>{{ setting('address') }}</div>
<div><span aria-hidden="true">☎</span> <span class="sr-only">تلفن:</span><a href="tel:{{ preg_replace('/\D/', '', digits_en(setting('phone', '02141603'))) }}" data-track="call_click"><span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></a></div>
@if (setting('working_hours'))<div><span aria-hidden="true">🕘</span> <span class="sr-only">ساعت کاری:</span>{{ setting('working_hours') }}</div>@endif
<div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px">
@if (setting('map_google'))<a class="btn sm out" data-track="map_google" target="_blank" rel="noopener" href="{{ safe_url(setting('map_google')) }}">گوگل‌مپ</a>@endif
@if (setting('map_neshan'))<a class="btn sm out" data-track="map_neshan" target="_blank" rel="noopener" href="{{ safe_url(setting('map_neshan')) }}">نشان</a>@endif
@if (setting('map_balad'))<a class="btn sm out" data-track="map_balad" target="_blank" rel="noopener" href="{{ safe_url(setting('map_balad')) }}">بلد</a>@endif
</div></section>
<form method="POST" action="{{ route('contact.send') }}" class="card" style="flex:1 1 380px;min-width:0">@csrf
<h2 class="h2" style="margin-bottom:10px">ارسال پیام</h2>
<input type="text" name="website" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true">
<div class="f"><label for="n">نام</label><input id="n" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
<div class="f"><label for="m">موبایل</label><input id="m" name="mobile" type="tel" inputmode="numeric" autocomplete="tel" value="{{ old('mobile') }}" required style="direction:ltr;text-align:right"></div>
<div class="f"><label for="t">پیام</label><textarea id="t" name="message" rows="4" required>{{ old('message') }}</textarea></div>
<button class="btn" type="submit">ارسال</button></form>
</div>
@php($mapSrc = map_embed_url(setting('map_embed'), setting('address')))
@if ($mapSrc)
<section class="map-sec" aria-labelledby="h-map">
<div class="map-frame"><iframe src="{{ $mapSrc }}" title="نقشه محدوده فروشگاه {{ setting('store_name', 'IT2000') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
<div class="map-info">
<span class="map-kicker">آدرس فروشگاه</span>
<h2 class="h2" id="h-map">موقعیت ما روی نقشه</h2>
@if (setting('address'))<p class="map-addr">{{ setting('address') }}</p>@endif
@if (setting('working_hours'))<p class="map-hours"><span aria-hidden="true">🕘</span> {{ setting('working_hours') }}</p>@endif
@if (setting('map_google') || setting('map_neshan') || setting('map_balad'))
<div class="map-actions">
@if (setting('map_google'))<a class="btn sm" data-track="map_google" target="_blank" rel="noopener" href="{{ safe_url(setting('map_google')) }}">مسیریابی با گوگل‌مپ</a>@endif
@if (setting('map_neshan'))<a class="btn sm out" data-track="map_neshan" target="_blank" rel="noopener" href="{{ safe_url(setting('map_neshan')) }}">نشان</a>@endif
@if (setting('map_balad'))<a class="btn sm out" data-track="map_balad" target="_blank" rel="noopener" href="{{ safe_url(setting('map_balad')) }}">بلد</a>@endif
</div>
@endif
</div>
</section>
@endif
</main>
@endsection
