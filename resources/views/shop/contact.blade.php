@extends('shop.layout')
@section('title', 'تماس با ما')
@section('content')
@php($locations = \App\Support\StoreLocations::all())
@php($many = count($locations) > 1)
<main class="wrap"><h1 class="h1">تماس با ما</h1>
<div class="row">
<div class="contact-locs">
@foreach ($locations as $loc)
<section class="card contact-loc" aria-labelledby="loc-{{ $loc['n'] }}">
@if ($loc['title'])
@if ($loop->first)<p class="loc-company">{{ setting('company', 'تامین اندیشه میهن') }}</p>@endif
<h2 class="h2" id="loc-{{ $loc['n'] }}">{{ $loc['title'] }}</h2>
@else
<h2 class="h2" id="loc-{{ $loc['n'] }}">{{ $loop->first ? setting('company', 'تامین اندیشه میهن') : 'آدرس دوم' }}</h2>
@endif
@if ($loc['address'])<div><span aria-hidden="true">📍</span> <span class="sr-only">آدرس:</span>{{ $loc['address'] }}</div>@endif
@if ($loc['phone'])<div><span aria-hidden="true">☎</span> <span class="sr-only">تلفن:</span><a href="tel:{{ \App\Support\StoreLocations::tel($loc['phone']) }}" data-track="call_click"><span class="ltr">{{ fa($loc['phone']) }}</span></a></div>@endif
@if ($loc['hours'])<div><span aria-hidden="true">🕘</span> <span class="sr-only">ساعت کاری:</span>{{ $loc['hours'] }}</div>@endif
@if ($loc['map_google'] || $loc['map_neshan'] || $loc['map_balad'])
<div class="loc-maps">
@if ($loc['map_google'])<a class="btn sm out" data-track="map_google" target="_blank" rel="noopener" href="{{ safe_url($loc['map_google']) }}">گوگل‌مپ</a>@endif
@if ($loc['map_neshan'])<a class="btn sm out" data-track="map_neshan" target="_blank" rel="noopener" href="{{ safe_url($loc['map_neshan']) }}">نشان</a>@endif
@if ($loc['map_balad'])<a class="btn sm out" data-track="map_balad" target="_blank" rel="noopener" href="{{ safe_url($loc['map_balad']) }}">بلد</a>@endif
</div>
@endif
</section>
@endforeach
</div>
<form method="POST" action="{{ route('contact.send') }}" class="card" style="flex:1 1 380px;min-width:0">@csrf
<h2 class="h2" style="margin-bottom:10px">ارسال پیام</h2>
<input type="text" name="website" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true">
<div class="f"><label for="n">نام</label><input id="n" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
<div class="f"><label for="m">موبایل</label><input id="m" name="mobile" type="tel" inputmode="numeric" autocomplete="tel" value="{{ old('mobile') }}" required style="direction:ltr;text-align:right"></div>
<div class="f"><label for="t">پیام</label><textarea id="t" name="message" rows="4" required>{{ old('message') }}</textarea></div>
<button class="btn" type="submit">ارسال</button></form>
</div>
@foreach ($locations as $loc)
@php($mapSrc = $loc['show_map'] ? (map_embed_url($loc['map_embed'], $loc['address']) ?? map_embed_url(map_link_coords([$loc['map_balad'], $loc['map_google'], $loc['map_neshan']]))) : null)
@if ($mapSrc)
<section class="map-sec" aria-labelledby="h-map-{{ $loc['n'] }}">
<div class="map-frame"><iframe src="{{ $mapSrc }}" title="نقشه {{ $loc['title'] ?: 'محدوده فروشگاه '.setting('store_name', 'IT2000') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
<div class="map-info">
@if ($loc['title'])
<span class="map-kicker">موقعیت روی نقشه</span>
<h2 class="h2" id="h-map-{{ $loc['n'] }}">{{ $loc['title'] }}</h2>
@else
<span class="map-kicker">{{ $loop->first ? 'آدرس فروشگاه' : 'آدرس دوم' }}</span>
<h2 class="h2" id="h-map-{{ $loc['n'] }}">{{ $many ? 'موقعیت روی نقشه' : 'موقعیت ما روی نقشه' }}</h2>
@endif
@if ($loc['address'])<p class="map-addr">{{ $loc['address'] }}</p>@endif
@if ($loc['phone'] && $many)<p class="map-hours"><span aria-hidden="true">☎</span> <a href="tel:{{ \App\Support\StoreLocations::tel($loc['phone']) }}" data-track="call_click"><span class="ltr">{{ fa($loc['phone']) }}</span></a></p>@endif
@if ($loc['hours'])<p class="map-hours"><span aria-hidden="true">🕘</span> {{ $loc['hours'] }}</p>@endif
@if ($loc['map_google'] || $loc['map_neshan'] || $loc['map_balad'])
<div class="map-actions">
@if ($loc['map_google'])<a class="btn sm" data-track="map_google" target="_blank" rel="noopener" href="{{ safe_url($loc['map_google']) }}">مسیریابی با گوگل‌مپ</a>@endif
@if ($loc['map_neshan'])<a class="btn sm out" data-track="map_neshan" target="_blank" rel="noopener" href="{{ safe_url($loc['map_neshan']) }}">نشان</a>@endif
@if ($loc['map_balad'])<a class="btn sm out" data-track="map_balad" target="_blank" rel="noopener" href="{{ safe_url($loc['map_balad']) }}">بلد</a>@endif
</div>
@endif
</div>
</section>
@endif
@endforeach
</main>
@endsection
