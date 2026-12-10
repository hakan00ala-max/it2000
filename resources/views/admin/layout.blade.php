<!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0b1636">
<title>@yield('title', 'پنل مدیریت') | IT2000</title>
@include('partials.favicons')
<link rel="stylesheet" href="{{ asset_v('css/tokens.css') }}"><link rel="stylesheet" href="{{ asset_v('css/admin.css') }}"></head><body class="admin">
@php
$menu = [
 ['داشبورد', 'staff.dashboard', 'dashboard.view', null, 'home'],
 ['یادآورها', 'admin.reminders.index', 'reminders.manage', null, 'bell'],
 ['سفارش‌ها', 'admin.orders.index', 'orders.view', 'فروش', 'receipt'],
 ['سفارش‌های ناتمام', 'admin.carts.index', 'carts.view', 'فروش', 'cart'],
 ['مشتریان', 'admin.customers.index', 'customers.view', 'فروش', 'users'],
 ['گزارش‌ها', 'admin.reports', 'reports.sales', 'فروش', 'chart'],
 ['کدهای تخفیف', 'admin.discounts.index', 'discounts.manage', 'فروش', 'tag'],
 ['محصولات', 'admin.products.index', 'products.view', 'کاتالوگ', 'box'],
 ['دسته‌ها', 'admin.categories.index', 'categories.manage', 'کاتالوگ', 'folder'],
 ['ویژگی‌ها', 'admin.attributes.index', 'categories.manage', 'کاتالوگ', 'sliders'],
 ['برندها', 'admin.brands.index', 'categories.manage', 'کاتالوگ', 'award'],
 ['کالای دست دوم', 'admin.used.index', 'used_items.manage', 'کاتالوگ', 'recycle'],
 ['نظرات', 'admin.comments.index', 'comments.moderate', 'کاتالوگ', 'chat'],
 ['بنرها', 'admin.banners.index', 'banners.manage', 'محتوا', 'image'],
 ['مجله', 'admin.articles.index', 'content.manage', 'محتوا', 'book'],
 ['مجوزها', 'admin.licenses.index', 'content.manage', 'محتوا', 'shield'],
 ['پیام‌های تماس', 'admin.contacts.index', 'content.manage', 'محتوا', 'mail'],
 ['درگاه‌های پرداخت', 'admin.gateways.index', 'gateways.manage', 'تنظیمات', 'card'],
 ['روش‌های ارسال', 'admin.shipping.index', 'settings.manage', 'تنظیمات', 'truck'],
 ['منوهای سایت', 'admin.menu.index', 'settings.manage', 'تنظیمات', 'menu'],
 ['متن پیامک‌ها', 'admin.templates.index', 'settings.manage', 'تنظیمات', 'sms'],
 ['تنظیمات فروشگاه', 'admin.settings', 'settings.manage', 'تنظیمات', 'gear'],
 ['کارمندان و مدیران', 'admin.staff.index', 'staff.manage', 'کارمندان و دسترسی‌ها', 'badge'],
 ['نقش‌ها و سطح دسترسی', 'admin.roles.index', 'staff.manage', 'کارمندان و دسترسی‌ها', 'shield'],
 ['گزارش فعالیت‌ها', 'admin.audit', 'staff.activity', 'کارمندان و دسترسی‌ها', 'activity'],
 ['ورود به‌جای کاربر', 'impersonate.index', 'staff.impersonate', 'کارمندان و دسترسی‌ها', 'eye'],
];
$last = null;
$me = auth('staff')->user();
@endphp
<a class="skip" href="#main">رفتن به محتوای اصلی</a>
<div class="shell">
<aside class="side" id="side" aria-label="منوی پنل مدیریت">
<div class="side-head"><a class="brand" href="{{ route('staff.dashboard') }}" aria-label="داشبورد it2000"><img class="brand-mark" src="{{ asset_v('favicon.svg') }}" alt="" width="34" height="34"><span>it<i>2000</i><u>.ir</u></span></a><span class="brand-sub">پنل مدیریت</span>
<button class="side-close" type="button" data-side-close aria-label="بستن منو">@include('admin._icon', ['i' => 'close'])</button></div>
<nav class="side-nav">
@foreach ($menu as [$t, $route, $perm, $grp, $ico])
@if (staff_can($perm))
@if ($grp !== $last)<div class="grp">{{ $grp }}</div>@php($last = $grp)@endif
@php($on = request()->routeIs(preg_replace('/\.index$/', '.*', $route)))
<a href="{{ route($route) }}" @class(['on' => $on]) @if ($on) aria-current="page" @endif>@include('admin._icon', ['i' => $ico])<span>{{ $t }}</span></a>
@endif
@endforeach
</nav>
<a class="side-site" href="{{ route('home') }}" target="_blank" rel="noopener">@include('admin._icon', ['i' => 'external'])<span>مشاهده سایت</span></a>
</aside>
<div class="backdrop" data-side-close></div>
<div class="main">
@include('partials.sys-bars', ['inPanel' => true])
<header class="top">
<button class="burger" type="button" data-side-open aria-label="باز کردن منو" aria-controls="side" aria-expanded="false">@include('admin._icon', ['i' => 'menu', 'px' => 22])</button>
<div class="top-title">@yield('title', 'پنل مدیریت')</div>
@include('admin._clock')
<div class="top-user">
<span class="avatar" aria-hidden="true">{{ mb_substr($me->name, 0, 1) }}</span>
<span class="who"><b>{{ $me->name }}</b><small>{{ $me->role->title }}</small></span>
<a class="btn sm ghost icon-only-m" href="{{ route('staff.password') }}" title="تغییر رمز">@include('admin._icon', ['i' => 'key', 'px' => 18])<span>تغییر رمز</span></a>
<form method="POST" action="{{ route('staff.logout') }}">@csrf<button class="btn sm ghost danger icon-only-m" type="submit" title="خروج">@include('admin._icon', ['i' => 'logout', 'px' => 18])<span>خروج</span></button></form>
</div>
</header>
<main class="content" id="main" tabindex="-1">
@php($payOff = \App\Support\SiteSwitch::paymentsPaused())
@if ($payOff)<div class="pay-bar" role="alert">@include('admin._icon', ['i' => 'card', 'px' => 20])<div><b>پرداخت آنلاین متوقف است</b><span>از {{ jd($payOff['at'], 'j F H:i') }} توسط {{ $payOff['by_name'] ?? '—' }}@if (! empty($payOff['reason'])) · {{ $payOff['reason'] }}@endif · مشتری‌ها نمی‌توانند پرداخت کنند.</span></div>@if (staff_can(\App\Support\SiteSwitch::PERM_PAYMENTS) && ! request()->routeIs('staff.dashboard'))<a class="btn sm light" href="{{ route('staff.dashboard') }}#quick-actions">مدیریت</a>@endif</div>@endif
@if (session('status'))<div class="flash ok" role="status">@include('admin._icon', ['i' => 'check'])<div>{{ session('status') }}</div></div>@endif
@if (session('error'))<div class="flash err" role="alert">@include('admin._icon', ['i' => 'alert'])<div>{{ session('error') }}</div></div>@endif
@if ($errors->any())<div class="flash err" role="alert">@include('admin._icon', ['i' => 'alert'])<div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
@yield('content')
</main></div></div>
<script>
// live clock on Tehran time; uses the server's time so a wrong clock on this computer does not matter
(function () {
  var box = document.getElementById('now-card'); if (!box || !window.Intl) { return; }
  var tz = box.dataset.tz, skew = Number(box.dataset.now) - Date.now();
  var clock = box.querySelector('[data-clock]'), wd = box.querySelector('[data-wd]'), date = box.querySelector('[data-date]'), gdate = box.querySelector('[data-gdate]');
  var fT, fD, fG;
  try {
    fT = new Intl.DateTimeFormat('fa-IR', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
    fD = new Intl.DateTimeFormat('fa-IR-u-ca-persian-nu-arabext', { timeZone: tz, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    fG = new Intl.DateTimeFormat('fa-IR-u-ca-gregory-nu-arabext', { timeZone: tz, day: 'numeric', month: 'long', year: 'numeric' });
  } catch (e) { return; }
  function part(parts, t) { for (var i = 0; i < parts.length; i++) { if (parts[i].type === t) { return parts[i].value; } } return ''; }
  function tick() {
    var d = new Date(Date.now() + skew), p = fT.formatToParts(d), q = fD.formatToParts(d), g = fG.formatToParts(d);
    clock.textContent = part(p, 'hour') + ':' + part(p, 'minute') + ':' + part(p, 'second');
    var y = part(q, 'year').replace(/\s*ه\.?\s*ش\.?/, '');
    if (y) { wd.textContent = part(q, 'weekday'); date.textContent = part(q, 'day') + ' ' + part(q, 'month') + ' ' + y; }
    var gy = part(g, 'year').replace(/\s*م\.?$/, '');
    if (gy) { gdate.textContent = part(g, 'day') + ' ' + part(g, 'month') + ' ' + gy; }
    setTimeout(tick, 1000 - (Date.now() + skew) % 1000 + 5);
  }
  tick();
})();
</script>
<script>
(function () {
  var side = document.getElementById('side'), btn = document.querySelector('[data-side-open]');
  function set(open) { document.body.classList.toggle('side-open', open); btn.setAttribute('aria-expanded', open ? 'true' : 'false'); if (open) { var a = side.querySelector('a'); a && a.focus(); } }
  btn.addEventListener('click', function () { set(true); });
  document.querySelectorAll('[data-side-close]').forEach(function (el) { el.addEventListener('click', function () { set(false); btn.focus(); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && document.body.classList.contains('side-open')) { set(false); btn.focus(); } });
  var on = side.querySelector('a.on'); if (on && on.scrollIntoView) { on.scrollIntoView({ block: 'nearest' }); }
})();
</script>
</body></html>
