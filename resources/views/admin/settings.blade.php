@extends('admin.layout')
@section('title', 'تنظیمات')
@section('content')
<div class="page-head"><div><h1>تنظیمات فروشگاه</h1><p class="sub">هر بخش جداگانه ذخیره می‌شود.</p></div></div>
@php
$chk = fn ($k, $label) => '<div class="f chk"><input type="checkbox" name="'.$k.'" value="1" id="c_'.$k.'" '.(($v[$k] ?? '') === '1' ? 'checked' : '').'><label for="c_'.$k.'">'.$label.'</label></div>';
@endphp
<form method="POST" action="{{ route('admin.settings.save', 'general') }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'home'])اطلاعات فروشگاه و تماس</h2><div class="grid2">
<div class="f"><label for="store_name">نام فروشگاه</label><input id="store_name" name="store_name" value="{{ $v['store_name'] }}"></div>
<div class="f"><label for="company">نام شرکت</label><input id="company" name="company" value="{{ $v['company'] }}"></div>
<div class="f"><label for="whatsapp">شماره واتس‌اپ</label><input id="whatsapp" class="ltr" name="whatsapp" value="{{ $v['whatsapp'] }}" placeholder="09121234567" aria-describedby="whatsapp_help"><small id="whatsapp_help" class="muted">اگر پر شود، دکمه «مشاوره در واتس‌اپ» پایین مقاله‌ها نشان داده می‌شود.</small></div></div>
@foreach ([['', '', 'آدرس اول', 'مثلاً: دفتر مرکزی', 'تلفن این آدرس، شماره اصلی سایت هم هست (بالای صفحه، فوتر و دکمه‌های تماس).'], ['2', '2', 'آدرس دوم (اختیاری)', 'مثلاً: انبار تحویل کالا', 'اگر آدرس و تلفن خالی باشند، آدرس دوم در سایت نشان داده نمی‌شود.']] as [$a, $m, $legend, $ph, $help])
<fieldset class="card loc-set"><legend>{{ $legend }}</legend><p class="muted">{{ $help }}</p><div class="grid2">
<div class="f"><label for="address{{ $a }}_title">عنوان</label><input id="address{{ $a }}_title" name="address{{ $a }}_title" value="{{ $v['address'.$a.'_title'] }}" placeholder="{{ $ph }}" maxlength="60"></div>
<div class="f"><label for="phone{{ $a }}">تلفن</label><input id="phone{{ $a }}" name="phone{{ $a }}" value="{{ $v['phone'.$a] }}"></div>
<div class="f"><label for="working_hours{{ $a }}">ساعت کاری</label><input id="working_hours{{ $a }}" name="working_hours{{ $a }}" value="{{ $v['working_hours'.$a] }}" placeholder="شنبه تا چهارشنبه ۹ تا ۱۸"></div>
<div class="f" style="grid-column:1/-1"><label for="address{{ $a }}">آدرس</label><input id="address{{ $a }}" name="address{{ $a }}" value="{{ $v['address'.$a] }}"></div>
<div class="f"><label for="map{{ $m }}_google">لینک گوگل‌مپ</label><input id="map{{ $m }}_google" class="ltr" name="map{{ $m }}_google" value="{{ $v['map'.$m.'_google'] }}"></div>
<div class="f"><label for="map{{ $m }}_neshan">لینک نشان</label><input id="map{{ $m }}_neshan" class="ltr" name="map{{ $m }}_neshan" value="{{ $v['map'.$m.'_neshan'] }}"></div>
<div class="f"><label for="map{{ $m }}_balad">لینک بلد</label><input id="map{{ $m }}_balad" class="ltr" name="map{{ $m }}_balad" value="{{ $v['map'.$m.'_balad'] }}"></div>
<div class="f" style="grid-column:1/-1"><label for="map{{ $m }}_embed">نقشه صفحه تماس با ما</label><input id="map{{ $m }}_embed" class="ltr" name="map{{ $m }}_embed" value="{{ $v['map'.$m.'_embed'] }}" placeholder="35.7006, 51.4100" aria-describedby="map{{ $m }}_embed_help"><small id="map{{ $m }}_embed_help" class="muted">مختصات (عرض، طول)، نام محل، یا لینک «Embed a map» از گوگل‌مپ (https://www.google.com/maps/embed?pb=...). اگر خالی باشد، نقشه بر اساس آدرس بالا نشان داده می‌شود؛ اگر آدرس شهر و خیابان نداشته باشد (مثلاً فقط «طبقه همکف، واحد ۲»)، نقشه از مختصات داخل لینک بلد ساخته می‌شود.</small></div></div>
<div class="f chk"><input type="checkbox" name="map{{ $m }}_show" value="1" id="c_map{{ $m }}_show" @checked(($v['map'.$m.'_show'] ?? '') !== '0')><label for="c_map{{ $m }}_show">نمایش نقشه این آدرس در صفحه تماس با ما</label></div></fieldset>
@endforeach
<div class="form-foot"><button class="btn">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره</button></div></form>

<form method="POST" action="{{ route('admin.settings.save', 'blog') }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'book'])کادر دعوت به اقدام پایین مقاله‌ها</h2>
<p class="muted">این کادر پایین همه مقاله‌های مجله نشان داده می‌شود. خانه‌های خالی متن پیش‌فرض را نشان می‌دهند. دکمه تماس از «تلفن» و دکمه واتس‌اپ از «شماره واتس‌اپ» بالا ساخته می‌شود.</p>
@php($v['blog_cta_enabled'] ??= '1'){!! $chk('blog_cta_enabled', 'نمایش کادر پایین مقاله‌ها') !!}
<div class="grid2"><div class="f"><label for="blog_cta_title">عنوان</label><input id="blog_cta_title" name="blog_cta_title" value="{{ $v['blog_cta_title'] }}" placeholder="{{ \App\Support\BlogCta::DEFAULT_TITLE }}"></div>
<div class="f"><label for="blog_cta_button">متن دکمه اصلی</label><input id="blog_cta_button" name="blog_cta_button" value="{{ $v['blog_cta_button'] }}" placeholder="{{ \App\Support\BlogCta::DEFAULT_BUTTON }}"></div>
<div class="f" style="grid-column:1/-1"><label for="blog_cta_text">توضیح</label><textarea id="blog_cta_text" name="blog_cta_text" rows="2" placeholder="{{ \App\Support\BlogCta::DEFAULT_TEXT }}">{{ $v['blog_cta_text'] }}</textarea></div>
<div class="f" style="grid-column:1/-1"><label for="blog_cta_link">لینک دکمه اصلی</label><input id="blog_cta_link" class="ltr" name="blog_cta_link" value="{{ $v['blog_cta_link'] }}" placeholder="/discounts" aria-describedby="blog_cta_link_help"><small id="blog_cta_link_help" class="muted">مثلاً /category/monitor یا آدرس کامل. اگر خالی باشد به صفحه تخفیف‌ها می‌رود.</small></div></div>
<div class="form-foot"><button class="btn">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره</button></div></form>

<form method="POST" action="{{ route('admin.settings.save', 'trust') }}" class="card" id="enamad">@csrf<h2>@include('admin._icon', ['i' => 'award'])نماد اعتماد الکترونیکی (اینماد)</h2>
<p class="muted">کدی را که سایت اینماد (enamad.ir) برای «نصب نماد» می‌دهد، کامل کپی کنید و اینجا بچسبانید. نماد در پایین همه صفحه‌های سایت (ستون «مجوزها») نشان داده می‌شود. برای برداشتن نماد، این خانه را خالی کنید و ذخیره بزنید.</p>
@if ($v['enamad_id'])<p class="flash ok">@include('admin._icon', ['i' => 'check', 'px' => 18])<span>نماد فعال است (شناسه <span class="ltr">{{ $v['enamad_id'] }}</span>). نماد فقط روی دامنه ثبت‌شده در اینماد (it2000.ir) تصویر و تأیید را نشان می‌دهد.</span></p>@endif
<div class="f"><label for="enamad_input">کد نماد اینماد</label><textarea id="enamad_input" class="ltr code-input" name="enamad" rows="4" dir="ltr" placeholder="<a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=...&amp;Code=...'>..." aria-describedby="enamad_help">{{ old('enamad', $v['enamad']) }}</textarea><small id="enamad_help" class="muted">فقط شناسه و کد از این متن برداشته می‌شود؛ هر چیز دیگری نادیده گرفته می‌شود.</small></div>
<div class="form-foot"><button class="btn">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره</button></div></form>

<form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.save', 'branding') }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'image'])لوگو و فاویکون</h2><div class="grid2">
@foreach (['logo' => 'لوگوی اصلی (برای هدر روشن)', 'logo_light' => 'لوگوی روشن (برای فوتر تیره)', 'favicon' => 'فاویکون (png/ico، مربع)'] as $k => $t)
<div class="f"><label>{{ $t }}</label>@if ($v[$k])<img class="thumb-preview" src="{{ upload_url($v[$k]) }}" alt=""><label class="muted" style="font-weight:400"><input type="checkbox" name="{{ $k }}_remove" value="1"> حذف</label>@endif<input type="file" name="{{ $k }}" accept="image/*"></div>@endforeach</div>
{!! $chk('logo_in_header', 'نمایش لوگو در هدر') !!}{!! $chk('logo_in_footer', 'نمایش لوگو در فوتر') !!}{!! $chk('logo_in_invoice', 'نمایش لوگو در فاکتور') !!}<div class="form-foot"><button class="btn">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره</button></div></form>

<form method="POST" action="{{ route('admin.settings.save', 'tax') }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'receipt'])مالیات بر ارزش افزوده</h2>{!! $chk('tax_enabled', 'محاسبه مالیات فعال باشد (پیش‌فرض خاموش)') !!}<div class="f"><label>درصد مالیات</label><input name="tax_percent" value="{{ $v['tax_percent'] }}" class="ltr"></div><div class="form-foot"><button class="btn">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره</button></div></form>

<form method="POST" action="{{ route('admin.settings.save', 'alerts') }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'alert'])هشدارها</h2><div class="grid2"><div class="f"><label>آستانه پیش‌فرض کم‌موجودی</label><input type="number" name="low_stock_default" value="{{ $v['low_stock_default'] }}"></div><div class="f"><label>هشدار سفارش پرداخت‌نشده پس از (دقیقه)</label><input type="number" name="unpaid_order_alert_minutes" value="{{ $v['unpaid_order_alert_minutes'] }}"></div></div><div class="form-foot"><button class="btn">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره</button></div></form>

<form method="POST" action="{{ route('admin.settings.save', 'sms') }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'sms'])پیامک (کاوه‌نگار)</h2>
{!! $chk('sms_enabled', 'ارسال پیامک فعال باشد') !!}{!! $chk('sms_dev_mode', 'حالت آزمایشی (پیامک واقعی نرود؛ فقط در لاگ ثبت شود). قبل از انتشار سایت خاموش شود.') !!}
<div class="grid2"><div class="f"><label>کلید API کاوه‌نگار {{ $v['sms_api_key'] ? '(ثبت شده؛ برای تغییر کلید جدید را وارد کنید)' : '' }}</label><input type="password" name="sms_api_key" autocomplete="new-password" class="ltr"></div><div class="f"><label>شماره فرستنده</label><input name="sms_sender" value="{{ $v['sms_sender'] }}" class="ltr"></div></div><div class="form-foot"><button class="btn">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره</button></div></form>
<form method="POST" action="{{ route('admin.settings.test_sms') }}" class="card inline-form">@csrf<label for="test_mobile"><b>تست پیامک:</b></label><input id="test_mobile" name="mobile" placeholder="09123456789" class="ltr input-inline"><button class="btn out">ارسال پیامک آزمایشی</button></form>

<form method="POST" action="{{ route('admin.settings.save', 'telegram') }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'chat'])اعلان تلگرام</h2>
{!! $chk('telegram_enabled', 'ارسال اعلان به تلگرام فعال باشد') !!}
<div class="grid2"><div class="f"><label>توکن ربات {{ $v['telegram_bot_token'] ? '(ثبت شده؛ برای تغییر، جدید را وارد کنید)' : '' }}</label><input type="password" name="telegram_bot_token" autocomplete="new-password" class="ltr"></div>
<div class="f"><label>شناسه چت (Chat ID) شما یا گروه</label><input name="telegram_chat_id" value="{{ $v['telegram_chat_id'] }}" class="ltr"></div>
<div class="f"><label>آدرس واسط (اگر هاست به تلگرام دسترسی ندارد)</label><input name="telegram_proxy_url" value="{{ $v['telegram_proxy_url'] }}" class="ltr" placeholder="https://..."></div></div>
{!! $chk('telegram_on_paid_order', 'پیام برای سفارش جدید پرداخت‌شده') !!}{!! $chk('telegram_on_new_comment', 'پیام برای نظر جدید') !!}{!! $chk('telegram_on_low_stock', 'پیام برای کم‌موجودی (بعد از هر فروش که موجودی به حد هشدار برسد)') !!}{!! $chk('telegram_on_failed_payment', 'پیام برای پرداخت ناموفق یا لغوشده') !!}<div class="form-foot"><button class="btn">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره</button></div></form>
<form method="POST" action="{{ route('admin.settings.test_telegram') }}" class="card inline-form"><b>تست تلگرام:</b>@csrf<button class="btn out">ارسال پیام آزمایشی به تلگرام</button></form>
@endsection
