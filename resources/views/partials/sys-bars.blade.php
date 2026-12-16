{{-- Notice bars: staging copy (everyone), viewing as someone else, and "site is closed for customers" (staff). Used by the panel and the storefront. --}}
@php
    $impS = \App\Support\Impersonation::staffSession();
    $impC = \App\Support\Impersonation::customerSession();
    $mOn = auth('staff')->check() && \App\Support\Maintenance::on();
    $inPanel = $inPanel ?? false;
@endphp
@if ($impS)
@php($realAdmin = \App\Support\Impersonation::admin())
<div class="sys-bar imp" role="status"><div class="sys-in">
<span class="sys-ic" aria-hidden="true">👁</span>
<span class="sys-t">شما ({{ $realAdmin?->name }}) پنل را <b>به‌جای «{{ auth('staff')->user()->name }}»</b> با نقش {{ auth('staff')->user()->role?->title }} می‌بینید · <u>فقط مشاهده</u></span>
<form method="POST" action="{{ route('impersonate.stop') }}">@csrf<button type="submit">بازگشت به حساب خودم</button></form>
</div></div>
@elseif ($impC && auth('web')->check())
@php($cu = auth('web')->user())
<div class="sys-bar imp" role="status"><div class="sys-in">
<span class="sys-ic" aria-hidden="true">👁</span>
<span class="sys-t">{{ $inPanel ? 'در سایت' : 'سایت را' }} <b>به‌جای مشتری «{{ trim($cu->first_name.' '.$cu->last_name) ?: fa($cu->mobile) }}»</b> {{ $inPanel ? 'وارد هستید' : 'می‌بینید' }} · <u>فقط مشاهده</u></span>
@if ($inPanel)<a href="{{ route('account') }}" target="_blank" rel="noopener">رفتن به سایت</a>@endif
<form method="POST" action="{{ route('impersonate.stop') }}">@csrf<button type="submit">پایان و بازگشت به پنل</button></form>
</div></div>
@endif
@if ($mOn)
<div class="sys-bar maint" role="status"><div class="sys-in">
<span class="sys-ic" aria-hidden="true">🛠</span>
<span class="sys-t"><b>سایت برای مشتریان بسته است</b> و صفحه «در حال به‌روزرسانی» را می‌بینند. {{ $inPanel ? '' : 'شما چون وارد پنل هستید سایت را عادی می‌بینید.' }}</span>
@if (staff_can('site.maintenance'))<a href="{{ route('admin.maintenance.preview') }}" target="_blank" rel="noopener">صفحه مشتری</a><a href="{{ route('staff.dashboard') }}#maintenance">باز کردن سایت</a>@endif
</div></div>
@endif
@if (app()->environment('staging'))
<div class="sys-bar imp" role="status"><div class="sys-in">
<span class="sys-ic" aria-hidden="true">🧪</span>
<span class="sys-t"><b>نسخه آزمایشی سایت</b> · سفارش‌های اینجا واقعی نیستند و ارسال نمی‌شوند. خرید واقعی فقط در it2000.ir</span>
</div></div>
@endif
