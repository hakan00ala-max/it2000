@extends('admin.layout')
@section('title', 'تنظیمات')
@section('content')
<h1>تنظیمات فروشگاه</h1>
@php
$chk = fn ($k, $label) => '<div class="f chk"><input type="checkbox" name="'.$k.'" value="1" id="c_'.$k.'" '.(($v[$k] ?? '') === '1' ? 'checked' : '').'><label for="c_'.$k.'">'.$label.'</label></div>';
@endphp
<form method="POST" action="{{ route('admin.settings.save', 'general') }}" class="card">@csrf<h2>اطلاعات فروشگاه و تماس</h2><div class="grid2">
<div class="f"><label>نام فروشگاه</label><input name="store_name" value="{{ $v['store_name'] }}"></div>
<div class="f"><label>نام شرکت</label><input name="company" value="{{ $v['company'] }}"></div>
<div class="f"><label>تلفن</label><input name="phone" value="{{ $v['phone'] }}"></div>
<div class="f"><label>ساعت کاری</label><input name="working_hours" value="{{ $v['working_hours'] }}"></div>
<div class="f" style="grid-column:1/-1"><label>آدرس</label><input name="address" value="{{ $v['address'] }}"></div>
<div class="f"><label>لینک گوگل‌مپ</label><input class="ltr" name="map_google" value="{{ $v['map_google'] }}"></div>
<div class="f"><label>لینک نشان</label><input class="ltr" name="map_neshan" value="{{ $v['map_neshan'] }}"></div>
<div class="f"><label>لینک بلد</label><input class="ltr" name="map_balad" value="{{ $v['map_balad'] }}"></div></div><button class="btn">ذخیره</button></form>

<form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.save', 'branding') }}" class="card">@csrf<h2>لوگو و فاویکون</h2><div class="grid2">
@foreach (['logo' => 'لوگوی اصلی (برای هدر روشن)', 'logo_light' => 'لوگوی روشن (برای فوتر تیره)', 'favicon' => 'فاویکون (png/ico، مربع)'] as $k => $t)
<div class="f"><label>{{ $t }}</label>@if ($v[$k])<img src="{{ upload_url($v[$k]) }}" alt="" style="height:50px;background:#e5e7eb;padding:4px;border-radius:8px"><label style="font-weight:400"><input type="checkbox" name="{{ $k }}_remove" value="1" style="width:auto"> حذف</label>@endif<input type="file" name="{{ $k }}" accept="image/*"></div>@endforeach</div>
{!! $chk('logo_in_header', 'نمایش لوگو در هدر') !!}{!! $chk('logo_in_footer', 'نمایش لوگو در فوتر') !!}{!! $chk('logo_in_invoice', 'نمایش لوگو در فاکتور') !!}<button class="btn">ذخیره</button></form>

<form method="POST" action="{{ route('admin.settings.save', 'tax') }}" class="card">@csrf<h2>مالیات بر ارزش افزوده</h2>{!! $chk('tax_enabled', 'محاسبه مالیات فعال باشد (پیش‌فرض خاموش)') !!}<div class="f"><label>درصد مالیات</label><input name="tax_percent" value="{{ $v['tax_percent'] }}" class="ltr"></div><button class="btn">ذخیره</button></form>

<form method="POST" action="{{ route('admin.settings.save', 'alerts') }}" class="card">@csrf<h2>هشدارها</h2><div class="grid2"><div class="f"><label>آستانه پیش‌فرض کم‌موجودی</label><input type="number" name="low_stock_default" value="{{ $v['low_stock_default'] }}"></div><div class="f"><label>هشدار سفارش پرداخت‌نشده پس از (دقیقه)</label><input type="number" name="unpaid_order_alert_minutes" value="{{ $v['unpaid_order_alert_minutes'] }}"></div></div><button class="btn">ذخیره</button></form>

<form method="POST" action="{{ route('admin.settings.save', 'sms') }}" class="card">@csrf<h2>پیامک (کاوه‌نگار)</h2>
{!! $chk('sms_enabled', 'ارسال پیامک فعال باشد') !!}{!! $chk('sms_dev_mode', 'حالت آزمایشی (پیامک واقعی نرود؛ فقط در لاگ ثبت شود). قبل از انتشار سایت خاموش شود.') !!}
<div class="grid2"><div class="f"><label>کلید API کاوه‌نگار {{ $v['sms_api_key'] ? '(ثبت شده؛ برای تغییر کلید جدید را وارد کنید)' : '' }}</label><input type="password" name="sms_api_key" autocomplete="new-password" class="ltr"></div><div class="f"><label>شماره فرستنده</label><input name="sms_sender" value="{{ $v['sms_sender'] }}" class="ltr"></div></div><button class="btn">ذخیره</button></form>
<form method="POST" action="{{ route('admin.settings.test_sms') }}" class="card" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">@csrf<b>تست پیامک:</b><input name="mobile" placeholder="09123456789" class="ltr" style="border:2px solid #d6deec;border-radius:10px;padding:8px"><button class="btn out">ارسال پیامک آزمایشی</button></form>

<form method="POST" action="{{ route('admin.settings.save', 'telegram') }}" class="card">@csrf<h2>اعلان تلگرام</h2>
{!! $chk('telegram_enabled', 'ارسال اعلان به تلگرام فعال باشد') !!}
<div class="grid2"><div class="f"><label>توکن ربات {{ $v['telegram_bot_token'] ? '(ثبت شده؛ برای تغییر، جدید را وارد کنید)' : '' }}</label><input type="password" name="telegram_bot_token" autocomplete="new-password" class="ltr"></div>
<div class="f"><label>شناسه چت (Chat ID) شما یا گروه</label><input name="telegram_chat_id" value="{{ $v['telegram_chat_id'] }}" class="ltr"></div>
<div class="f"><label>آدرس واسط (اگر هاست به تلگرام دسترسی ندارد)</label><input name="telegram_proxy_url" value="{{ $v['telegram_proxy_url'] }}" class="ltr" placeholder="https://..."></div></div>
{!! $chk('telegram_on_paid_order', 'پیام برای سفارش جدید پرداخت‌شده') !!}{!! $chk('telegram_on_new_comment', 'پیام برای نظر جدید') !!}{!! $chk('telegram_on_low_stock', 'پیام برای کم‌موجودی') !!}<button class="btn">ذخیره</button></form>
<form method="POST" action="{{ route('admin.settings.test_telegram') }}" class="card">@csrf<button class="btn out">ارسال پیام آزمایشی به تلگرام</button></form>
@endsection
