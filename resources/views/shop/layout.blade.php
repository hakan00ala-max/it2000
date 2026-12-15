<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if ($pvBeacon = request()->attributes->get('pv_beacon'))<meta name="pv" content="{{ $pvBeacon }}">@endif
<title>@yield('title', setting('store_name', 'IT2000')) | {{ setting('company', 'تامین اندیشه میهن') }}</title>
<meta name="description" content="@yield('description', 'فروشگاه اینترنتی تجهیزات IT: مانیتور، کیبورد، ماوس، قطعات کامپیوتر و لوازم جانبی')">
@include('partials.favicons')
@yield('meta')
<link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-Variable.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset_v('css/tokens.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/shop.css') }}">
@stack('head')
<meta name="theme-color" content="#0d2152">
<script>document.documentElement.classList.add('js');try{if(localStorage.getItem('theme')==='dark')document.documentElement.setAttribute('data-theme','dark')}catch(e){}</script>
</head>
<body>
@include('partials.sys-bars')
<a class="skip" href="#main">پرش به محتوای اصلی</a>
<div class="page">
@php
    // Safety net: shared layout data normally comes from the view composer in AppServiceProvider.
    $navCategories ??= collect(); $menuItems ??= collect(); $promoBanner ??= null; $cartCount ??= 0; $footerLicenses ??= collect(); $footerLinks ??= collect();
@endphp
@php($accountUrl = auth('web')->check() ? route('account') : route('login'))
@php($accountLabel = auth('web')->check() ? 'حساب من' : 'ورود / ثبت نام')
@php($tel = preg_replace('/\D/', '', digits_en(setting('phone', '02141603'))))

<div class="drawer-bg" data-drawer-close hidden></div>
<nav class="drawer" id="drawer" aria-label="منوی موبایل" hidden>
<div class="drawer-head"><span>{{ setting('store_name', 'IT2000') }}</span><button type="button" class="drawer-close" data-drawer-close aria-label="بستن منو">×</button></div>
<a href="{{ route('home') }}">خانه</a>
<details><summary>دسته‌بندی کالاها</summary>
@foreach ($navCategories as $c)<a href="{{ route('category.show', $c->slug) }}">{{ $c->name }}</a>@endforeach
</details>
@foreach ($menuItems->where('url', '!=', '/') as $m)<a href="{{ safe_url($m->url) }}">{{ $m->title }}</a>@endforeach
<a href="{{ $accountUrl }}" class="drawer-cta">{{ $accountLabel }}</a>
<div class="drawer-foot">پشتیبانی: <a href="tel:{{ $tel }}" data-track="call_click"><b class="ltr">{{ fa(setting('phone', '021-41603')) }}</b></a></div>
</nav>

@if ($promoBanner)
<div id="promo" data-id="{{ $promoBanner->id }}" class="promo promo-{{ $promoBanner->color_theme }}" role="region" aria-label="اطلاعیه">
<div class="wrap">
<strong>{{ $promoBanner->text }}</strong>
@if ($promoBanner->show_timer && $promoBanner->ends_at)<span class="timer" data-countdown="{{ $promoBanner->ends_at->toIso8601String() }}">--</span>@endif
@if ($promoBanner->button_text && $promoBanner->button_url)<a class="btn-w" href="{{ safe_url($promoBanner->button_url) }}">{{ $promoBanner->button_text }}</a>@endif
@if ($promoBanner->is_dismissible)<button class="x" type="button" aria-label="بستن اطلاعیه">×</button>@endif
</div>
</div>
@endif

<div class="topbar"><div class="wrap">
<span>به فروشگاه تخصصی تجهیزات IT خوش آمدید</span>
<nav aria-label="پیوندهای بالای صفحه"><a href="{{ route('contact') }}">تماس با ما</a><a href="{{ $accountUrl }}">پیگیری سفارش</a><a class="tel" href="tel:{{ $tel }}" data-track="call_click"><span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></a></nav>
</div></div>

<header class="hdr">
<div class="wrap hdr-main">
<button type="button" class="hb" aria-label="باز کردن منو" aria-controls="drawer" aria-expanded="false" data-drawer-open><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<a href="{{ route('home') }}" class="logo" aria-label="{{ setting('store_name', 'IT2000') }} - صفحه اصلی">
@if (setting('logo') && setting('logo_in_header', '1') === '1')<img src="{{ upload_url(setting('logo')) }}" alt="{{ setting('store_name', 'IT2000') }}">
@else<img class="logo-mark" src="{{ asset_v('favicon.svg') }}" alt="" width="42" height="42"><span class="logo-text"><b>it<i>2000</i><u>.ir</u></b><small>{{ setting('company', 'تامین اندیشه میهن') }}</small></span>@endif
</a>
<form class="search" action="{{ route('search') }}" method="GET" role="search">
<label for="q" class="sr-only">جستجو در محصولات</label>
<input id="q" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="جستجو در محصولات..." autocomplete="off">
<button type="submit" aria-label="جستجو"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></button>
</form>
<div class="hdr-end">
<button type="button" class="hdr-btn theme-btn" data-theme-toggle aria-pressed="false" aria-label="تم تیره" title="تم تیره"><svg class="i-moon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 019.5 4a8 8 0 1010.5 10.5z"/></svg><svg class="i-sun" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2M12 19.5v2M4.6 4.6l1.4 1.4M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4L6 18M18 6l1.4-1.4"/></svg></button>
<a class="hdr-btn" href="{{ $accountUrl }}" aria-label="{{ $accountLabel }}"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg><span class="hide-m">{{ $accountLabel }}</span></a>
<a class="hdr-btn" href="{{ route('cart') }}" aria-label="سبد خرید{{ $cartCount ? ' ('.fa($cartCount).' کالا)' : '' }}"><span class="ico"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h11l2-8H6"/></svg>@if ($cartCount)<span class="badge" aria-hidden="true">{{ fa($cartCount) }}</span>@endif</span><span class="hide-m">سبد خرید</span></a>
</div>
</div>
<nav class="nav" aria-label="منوی اصلی"><div class="wrap">
<a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'on' : '' }}" @if (request()->routeIs('home')) aria-current="page" @endif>خانه</a>
@foreach ($navCategories as $c)<a href="{{ route('category.show', $c->slug) }}" class="{{ request()->is('category/'.$c->slug) ? 'on' : '' }}" @if (request()->is('category/'.$c->slug)) aria-current="page" @endif>{{ $c->name }}</a>@endforeach
@foreach ($menuItems->where('url', '!=', '/') as $m)<a href="{{ safe_url($m->url) }}" class="{{ request()->is(ltrim($m->url, '/')) ? 'on' : '' }}" @if (request()->is(ltrim($m->url, '/'))) aria-current="page" @endif>{{ $m->title }}</a>@endforeach
</div></nav>
</header>

@if (session('status') || session('error') || $errors->any())
<div class="wrap" style="padding-top:16px" role="status">
@if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert err">{{ session('error') }}</div>@endif
@if ($errors->any())<div class="alert err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
</div>
@endif

<span id="main" tabindex="-1"></span>
@yield('content')

<footer class="ftr">
<div class="wrap ftr-main">
<div class="ftr-brand">
@if (setting('logo_light') && setting('logo_in_footer', '1') === '1')<img src="{{ upload_url(setting('logo_light')) }}" alt="{{ setting('store_name', 'IT2000') }}" class="ftr-logo">@else<span class="brand"><img class="logo-mark" src="{{ asset_v('favicon.svg') }}" alt="" width="42" height="42"> it2000.ir</span>@endif
<p class="ftr-company">{{ setting('company', 'تامین اندیشه میهن') }}</p>
@php($ftrLocs = \App\Support\StoreLocations::all())
<ul class="ftr-contact">
@foreach ($ftrLocs as $loc)
@if ($loc['title'] && count($ftrLocs) > 1)<li class="ftr-loc-title">{{ $loc['title'] }}</li>@endif
@if ($loc['phone'])<li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2"/></svg><a href="tel:{{ $loc['n'] === 1 ? $tel : \App\Support\StoreLocations::tel($loc['phone']) }}" data-track="call_click"><span class="sr-only">تلفن: </span><span class="ltr">{{ fa($loc['phone']) }}</span></a></li>@endif
@if ($loc['address'])<li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg><span><span class="sr-only">آدرس: </span>{{ $loc['address'] }}</span></li>@endif
@if ($loc['hours'])<li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span><span class="sr-only">ساعت کاری: </span>{{ $loc['hours'] }}</span></li>@endif
@endforeach
</ul>
</div>
@if ($navCategories->count())<nav class="ftr-col" aria-labelledby="ftr-cats"><h2 id="ftr-cats">دسته‌بندی‌ها</h2><ul class="two">@foreach ($navCategories->take(8) as $c)<li><a href="{{ route('category.show', $c->slug) }}">{{ $c->name }}</a></li>@endforeach</ul></nav>@endif
@if ($footerLinks->count())<nav class="ftr-col" aria-labelledby="ftr-links"><h2 id="ftr-links">دسترسی سریع</h2><ul class="{{ $footerLinks->count() > 4 ? 'two' : '' }}">@foreach ($footerLinks as $m)<li><a href="{{ safe_url($m->url) }}">{{ $m->title }}</a></li>@endforeach</ul></nav>@endif
@php($enamad = \App\Support\Enamad::current())
@if ($footerLicenses->count() || $enamad)<div class="ftr-col"><h2>مجوزها</h2>@if ($footerLicenses->count())<div class="lic">@foreach ($footerLicenses as $l)<a href="{{ route('licenses') }}">{{ $l->title }}</a>@endforeach</div>@endif
@if ($enamad)<div class="ftr-seals"><a class="ftr-seal" referrerpolicy="origin" target="_blank" rel="noopener" href="{{ \App\Support\Enamad::verifyUrl($enamad['id'], $enamad['code']) }}" title="نماد اعتماد الکترونیکی"><img referrerpolicy="origin" src="{{ \App\Support\Enamad::logoUrl($enamad['id'], $enamad['code']) }}" alt="نماد اعتماد الکترونیکی (اینماد)" code="{{ $enamad['code'] }}" width="88" height="96" loading="lazy" decoding="async"></a></div>@endif
</div>@endif
</div>
<div class="ftr-bottom"><div class="wrap"><span class="ftr-credit" dir="ltr">Power by <a href="https://wa.me/@meisam20" target="_blank" rel="noopener">Meisam.A</a></span></div></div>
</footer>
</div>
<script src="{{ asset_v('js/shop.js') }}"></script>
@stack('scripts')
</body>
</html>
