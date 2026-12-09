@extends('admin.layout')
@section('title', 'ورود به‌جای کاربر')
@section('content')
@php($isStaff = $kind === 'staff')
<div class="page-head"><div><h1>ورود به‌جای {{ $isStaff ? 'کارمند' : 'مشتری' }}</h1><p class="sub">دیدن {{ $isStaff ? 'پنل' : 'سایت' }} دقیقاً همان‌طور که این شخص می‌بیند</p></div>
<a class="btn ghost" href="{{ $isStaff ? route('admin.staff.index') : route('admin.customers.show', $target->id) }}">→ بازگشت</a></div>

<div class="card imp-card">
<div class="imp-who"><span class="avatar lg" aria-hidden="true">{{ mb_substr($name, 0, 1) }}</span><div><b>{{ $name }}</b><small>{{ $detail }}</small></div></div>

@if ($refusal)
<div class="flash err" role="alert">@include('admin._icon', ['i' => 'lock'])<div>{{ $refusal }}</div></div>
@else
<ul class="imp-rules">
<li>@include('admin._icon', ['i' => 'eye', 'px' => 18])<span>{{ $isStaff ? 'منو، صفحه‌ها و دسترسی‌های پنل را با نقش «'.$detail.'» می‌بینید.' : 'حساب کاربری، سفارش‌ها، آدرس‌ها و سبد خرید این مشتری را در سایت می‌بینید.' }}</span></li>
<li>@include('admin._icon', ['i' => 'lock', 'px' => 18])<span><b>فقط مشاهده:</b> هیچ فرمی ثبت نمی‌شود؛ پرداخت، تغییر سفارش، ویرایش اطلاعات و حذف در این حالت بسته است.</span></li>
<li>@include('admin._icon', ['i' => 'activity', 'px' => 18])<span>شروع و پایان این کار با نام شما در «گزارش فعالیت‌ها» ثبت می‌شود.</span></li>
<li>@include('admin._icon', ['i' => 'logout', 'px' => 18])<span>هر وقت خواستید، با دکمه «بازگشت به حساب خودم» در نوار بالای صفحه برمی‌گردید.</span></li>
</ul>
<form method="POST" action="{{ route($isStaff ? 'impersonate.staff.start' : 'impersonate.customer.start', $target->id) }}">@csrf
<div class="f"><label for="imp_code">{{ $needsCode ? 'کد ورود دومرحله‌ای خودتان (از برنامه Authenticator)' : 'رمز عبور خودتان' }}</label>
@if ($needsCode)<input id="imp_code" name="code" class="ltr code-input" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus>
@else<input id="imp_code" name="code" type="password" class="ltr" autocomplete="current-password" required autofocus>@endif
<small>برای امنیت بیشتر، پیش از ورود به‌جای دیگران هویت خودتان دوباره تایید می‌شود.</small></div>
<div class="form-foot"><button class="btn" type="submit">@include('admin._icon', ['i' => 'eye', 'px' => 18])ورود به‌جای {{ $name }}</button></div>
</form>
@endif
</div>
@endsection
