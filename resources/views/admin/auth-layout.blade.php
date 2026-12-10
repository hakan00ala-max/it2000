<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0b1636">
<title>@yield('title', 'پنل مدیریت') | IT2000</title>
@include('partials.favicons')
<link rel="stylesheet" href="{{ asset_v('css/tokens.css') }}"><link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">
</head>
<body>
<div class="auth">
<aside class="auth-art">
<a class="brand" href="{{ url('/') }}" aria-label="بازگشت به فروشگاه it2000"><img class="brand-mark" src="{{ asset_v('favicon.svg') }}" alt="" width="34" height="34"><span>it<i>2000</i><u>.ir</u></span></a>
<div>
<h2>پنل مدیریت فروشگاه</h2>
<p>سفارش‌ها، محصولات، موجودی انبار و گزارش فروش را از یک جا مدیریت کنید.</p>
<ul class="auth-feats">
<li><span class="si">@include('admin._icon', ['i' => 'receipt'])</span>پیگیری سفارش‌ها و ارسال</li>
<li><span class="si">@include('admin._icon', ['i' => 'box'])</span>مدیریت محصولات و موجودی</li>
<li><span class="si">@include('admin._icon', ['i' => 'chart'])</span>گزارش فروش و بازدید</li>
<li><span class="si">@include('admin._icon', ['i' => 'shield'])</span>ورود امن با رمز دومرحله‌ای</li>
</ul>
</div>
<small>ورود فقط برای کارمندان فروشگاه</small>
</aside>
<div class="auth-main">
<main class="auth-card">
<span class="lock" aria-hidden="true">@include('admin._icon', ['i' => 'lock', 'px' => 26])</span>
@if (session('status'))<div class="ok" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="err" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@yield('content')
</main>
<a class="auth-back" href="{{ url('/') }}">→ بازگشت به فروشگاه</a>
</div>
</div>
</body>
</html>
