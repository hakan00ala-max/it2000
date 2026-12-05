<!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex,nofollow">
<title>@yield('title', 'پنل مدیریت') | IT2000</title>
@if ($fav = upload_url(setting('favicon')))<link rel="icon" href="{{ $fav }}">@endif
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}"><link rel="stylesheet" href="{{ asset('css/admin.css') }}"></head><body>
@php
$menu = [
 ['داشبورد', 'staff.dashboard', 'dashboard.view', null],
 ['سفارش‌ها', 'admin.orders.index', 'orders.view', 'فروش'],
 ['سفارش‌های ناتمام', 'admin.carts.index', 'carts.view', 'فروش'],
 ['مشتریان', 'admin.customers.index', 'customers.view', 'فروش'],
 ['گزارش‌ها', 'admin.reports', 'reports.sales', 'فروش'],
 ['کدهای تخفیف', 'admin.discounts.index', 'discounts.manage', 'فروش'],
 ['محصولات', 'admin.products.index', 'products.view', 'کاتالوگ'],
 ['دسته‌ها', 'admin.categories.index', 'categories.manage', 'کاتالوگ'],
 ['ویژگی‌ها', 'admin.attributes.index', 'categories.manage', 'کاتالوگ'],
 ['برندها', 'admin.brands.index', 'categories.manage', 'کاتالوگ'],
 ['کالای دست دوم', 'admin.used.index', 'used_items.manage', 'کاتالوگ'],
 ['نظرات', 'admin.comments.index', 'comments.moderate', 'کاتالوگ'],
 ['بنرها', 'admin.banners.index', 'banners.manage', 'محتوا'],
 ['مجله', 'admin.articles.index', 'content.manage', 'محتوا'],
 ['مجوزها', 'admin.licenses.index', 'content.manage', 'محتوا'],
 ['پیام‌های تماس', 'admin.contacts.index', 'content.manage', 'محتوا'],
 ['درگاه‌های پرداخت', 'admin.gateways.index', 'gateways.manage', 'تنظیمات'],
 ['روش‌های ارسال', 'admin.shipping.index', 'settings.manage', 'تنظیمات'],
 ['منوهای سایت', 'admin.menu.index', 'settings.manage', 'تنظیمات'],
 ['متن پیامک‌ها', 'admin.templates.index', 'settings.manage', 'تنظیمات'],
 ['تنظیمات فروشگاه', 'admin.settings', 'settings.manage', 'تنظیمات'],
 ['کارمندان', 'admin.staff.index', 'staff.manage', 'مدیریت'],
 ['گزارش فعالیت‌ها', 'admin.audit', 'staff.activity', 'مدیریت'],
];
$last = null;
@endphp
<div class="shell">
<nav class="side" id="side"><div class="brand">it2000.ir</div>
@foreach ($menu as [$t, $route, $perm, $grp])
@if (staff_can($perm))
@if ($grp !== $last)<div class="grp">{{ $grp }}</div>@php($last = $grp)@endif
<a href="{{ route($route) }}" class="{{ request()->routeIs(preg_replace('/\.index$/', '.*', $route)) ? 'on' : '' }}">{{ $t }}</a>
@endif
@endforeach
<a href="{{ route('home') }}" target="_blank" style="margin-top:14px">مشاهده سایت ↗</a>
</nav>
<div class="main">
<div class="top"><button class="burger" onclick="document.getElementById('side').classList.toggle('open')" aria-label="منو">☰</button>
<span>{{ auth('staff')->user()->name }} · {{ auth('staff')->user()->role->title }}</span>
<span style="display:flex;gap:8px"><a class="btn sm out" href="{{ route('staff.password') }}">تغییر رمز</a><form method="POST" action="{{ route('staff.logout') }}">@csrf<button class="btn sm gray" type="submit">خروج</button></form></span></div>
<div class="content">
@if (session('status'))<div class="flash ok">{{ session('status') }}</div>@endif
@if (session('error'))<div class="flash err">{{ session('error') }}</div>@endif
@if ($errors->any())<div class="flash err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@yield('content')
</div></div></div></body></html>
