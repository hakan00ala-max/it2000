<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', setting('store_name', 'IT2000')) | {{ setting('company', 'تامین اندیشه میهن') }}</title>
<meta name="description" content="@yield('description', 'فروشگاه اینترنتی تجهیزات IT: مانیتور، کیبورد، ماوس، قطعات کامپیوتر و لوازم جانبی')">
@if ($fav = upload_url(setting('favicon')))<link rel="icon" href="{{ $fav }}">@endif
@yield('meta')
<link rel="stylesheet" href="{{ asset('css/shop.css') }}">
</head>
<body>
<div class="page">
<input type="checkbox" id="mnu" class="mnu-chk" aria-hidden="true">
<label for="mnu" class="dbg" aria-label="بستن منو"></label>
<nav class="drawer" aria-label="منوی موبایل">
<div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:#0d2152;color:#fff"><span style="font-size:22px;font-weight:900">{{ setting('store_name', 'IT2000') }}</span><label for="mnu" style="font-size:26px;line-height:1;cursor:pointer" aria-label="بستن">×</label></div>
<a href="{{ route('home') }}">خانه</a>
<details><summary>دسته‌بندی کالاها <span style="margin-right:auto;color:#1b4fd8">▾</span></summary>
@foreach ($navCategories as $c)<a href="{{ route('category.show', $c->slug) }}">{{ $c->name }}</a>@endforeach
</details>
@foreach ($menuItems->where('url', '!=', '/') as $m)<a href="{{ url($m->url) }}">{{ $m->title }}</a>@endforeach
<a href="{{ auth('web')->check() ? route('account') : route('login') }}" style="color:#1b4fd8">{{ auth('web')->check() ? 'حساب من' : 'ورود / ثبت نام' }}</a>
<div style="padding:16px 18px;color:#4a5568;font-size:13px">پشتیبانی: <b><span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></b></div>
</nav>

@if ($promoBanner)
<div id="promo" data-id="{{ $promoBanner->id }}" class="promo promo-{{ $promoBanner->color_theme }}">
<div class="wrap">
<strong>{{ $promoBanner->text }}</strong>
@if ($promoBanner->show_timer && $promoBanner->ends_at)<span class="timer" data-countdown="{{ $promoBanner->ends_at->toIso8601String() }}">--</span>@endif
@if ($promoBanner->button_text && $promoBanner->button_url)<a class="btn-w" href="{{ url($promoBanner->button_url) }}">{{ $promoBanner->button_text }}</a>@endif
@if ($promoBanner->is_dismissible)<button class="x" type="button" aria-label="بستن">×</button>@endif
</div>
</div>
@endif

<div class="topbar"><div class="wrap">
<span style="font-weight:700">به فروشگاه تخصصی تجهیزات IT خوش آمدید</span>
<div><a href="{{ route('contact') }}">تماس با ما</a><a href="{{ auth('web')->check() ? route('account') : route('login') }}">پیگیری سفارش</a><a class="tel" href="tel:{{ preg_replace('/\D/', '', digits_en(setting('phone', '02141603'))) }}" data-track="call_click"><span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></a></div>
</div></div>

<header class="hdr"><div class="wrap">
<label for="mnu" class="hb" aria-label="باز کردن منو"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0d2152" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></label>
<a href="{{ route('home') }}" class="logo">
@if (setting('logo') && setting('logo_in_header', '1') === '1')<img src="{{ upload_url(setting('logo')) }}" alt="{{ setting('store_name', 'IT2000') }}">
@else<b>it<i>2000</i><u>.ir</u></b><small>{{ setting('company', 'تامین اندیشه میهن') }}</small>@endif
</a>
<form class="search" action="{{ route('search') }}" method="GET">
<input type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="جستجو در محصولات..." aria-label="جستجو">
<button type="submit" aria-label="جستجو"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></button>
</form>
<div class="hdr-end">
<a href="{{ auth('web')->check() ? route('account') : route('login') }}"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1b4fd8" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg><span class="hide-m">{{ auth('web')->check() ? 'حساب من' : 'ورود / ثبت نام' }}</span></a>
<a href="{{ route('cart') }}"><span style="position:relative;display:inline-flex"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#1b4fd8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h11l2-8H6"/></svg>@if ($cartCount)<span class="badge" style="position:absolute;top:-6px;right:-8px">{{ fa($cartCount) }}</span>@endif</span><span class="hide-m">سبد خرید</span></a>
</div>
</div></header>

<nav class="nav" aria-label="منوی اصلی"><div class="wrap">
<a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'on' : '' }}">خانه</a>
@foreach ($navCategories as $c)<a href="{{ route('category.show', $c->slug) }}" class="{{ request()->is('category/'.$c->slug) ? 'on' : '' }}">{{ $c->name }}</a>@endforeach
@foreach ($menuItems->where('url', '!=', '/') as $m)<a href="{{ url($m->url) }}" class="{{ request()->is(ltrim($m->url, '/')) ? 'on' : '' }}">{{ $m->title }}</a>@endforeach
</div></nav>

@if (session('status') || session('error') || $errors->any())
<div class="wrap" style="padding-top:14px">
@if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert err">{{ session('error') }}</div>@endif
@if ($errors->any())<div class="alert err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
</div>
@endif

@yield('content')

<footer class="ftr"><div class="wrap">
<div style="max-width:520px;line-height:2">
@if (setting('logo_light') && setting('logo_in_footer', '1') === '1')<img src="{{ upload_url(setting('logo_light')) }}" alt="" style="max-height:48px;margin-bottom:8px">@else<strong style="font-size:20px;direction:ltr;display:inline-block">it2000.ir</strong>@endif
<div>{{ setting('company', 'تامین اندیشه میهن') }}</div>
<div>{{ setting('address') }}</div>
<div>تلفن: <a href="tel:{{ preg_replace('/\D/', '', digits_en(setting('phone', '02141603'))) }}" data-track="call_click"><span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></a></div>
</div>
<div style="line-height:2.2"><strong>دسترسی سریع</strong><br><a href="{{ route('contact') }}">تماس با ما</a><br><a href="{{ route('used.index') }}">کالای دست دوم</a><br><a href="{{ route('blog.index') }}">مجله</a><br><a href="{{ route('licenses') }}">مجوزها و گواهینامه‌ها</a></div>
@if ($footerLicenses->count())<div><strong>مجوزها</strong><div class="lic" style="margin-top:8px">@foreach ($footerLicenses as $l)<span>{{ $l->title }}</span>@endforeach</div></div>@endif
</div></footer>
</div>
<script src="{{ asset('js/shop.js') }}"></script>
@stack('scripts')
</body>
</html>
