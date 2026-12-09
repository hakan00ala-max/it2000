{{-- Dashboard quick action (permission site.maintenance): close the site for customers while updating it. --}}
@php($mOn = \App\Support\Maintenance::on())
<div @class(['card quick-cta', 'is-on' => $mOn]) id="maintenance">
<div class="qc-head">
<span class="qc-ic">@include('admin._icon', ['i' => $mOn ? 'lock' : 'gear', 'px' => 24])</span>
<div class="qc-text">
@if ($mOn)
<b>سایت برای مشتریان بسته است</b>
<span>مشتریان صفحه «در حال به‌روزرسانی هستیم» را می‌بینند.@if ($s = \App\Support\Maintenance::since()) از ساعت {{ jd($s, 'H:i') }}.@endif @if ($u = \App\Support\Maintenance::until()) بازگشت تقریبی: ساعت {{ jd($u, 'H:i') }}.@endif شما و همکاران واردشده سایت را عادی می‌بینید.</span>
@else
<b>حالت به‌روزرسانی سایت</b>
<span>وقتی می‌خواهید روی سایت تغییر بدهید، آن را موقتاً ببندید تا مشتریان یک صفحه زیبای «به زودی برمی‌گردیم» ببینند.</span>
@endif
</div>
@if ($mOn)
<div class="qc-actions"><a class="btn sm out" href="{{ route('home') }}" target="_blank" rel="noopener">@include('admin._icon', ['i' => 'external', 'px' => 16])دیدن سایت</a>
<form method="POST" action="{{ route('admin.maintenance.off') }}" onsubmit="return confirm('سایت دوباره برای همه مشتریان باز شود؟')">@csrf<button class="btn sm green" type="submit">@include('admin._icon', ['i' => 'check', 'px' => 16])باز کردن سایت</button></form></div>
@endif
</div>
@unless ($mOn)
<details class="qc-form">
<summary class="btn sm red">@include('admin._icon', ['i' => 'lock', 'px' => 16])بستن موقت سایت</summary>
<form method="POST" action="{{ route('admin.maintenance.on') }}" onsubmit="return confirm('سایت برای مشتریان بسته شود؟ تا وقتی دوباره بازش نکنید، کسی نمی‌تواند خرید کند.')">@csrf
<div class="grid2">
<div class="f"><label for="m_eta">زمان تقریبی بازگشت</label><select id="m_eta" name="eta">@foreach (\App\Support\Maintenance::ETA as $k => $t)<option value="{{ $k }}" @selected($k === 30)>{{ $t }}</option>@endforeach</select><small>به مشتری ساعت تقریبی بازگشت نشان داده می‌شود.</small></div>
<div class="f"><label for="m_msg">متن پیام (اختیاری)</label><textarea id="m_msg" name="message" rows="3" maxlength="400" placeholder="{{ \App\Support\Maintenance::DEFAULT_MESSAGE }}"></textarea><small>خالی بگذارید تا همین متن پیش‌فرض نمایش داده شود.</small></div>
</div>
<div class="form-foot"><button class="btn red-solid" type="submit">@include('admin._icon', ['i' => 'lock', 'px' => 18])بستن سایت و نمایش صفحه به‌روزرسانی</button></div>
</form>
</details>
@endunless
</div>
