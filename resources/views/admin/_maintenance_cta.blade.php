{{-- Dashboard quick action (permission site.maintenance): close the site for customers while updating it.
     The confirm step is a <dialog> (opened by the [data-dialog] script in dashboard/_quick), not window.confirm(),
     which a browser can silently block after "don't show more dialogs" and then the button seems dead. --}}
@php($mOn = \App\Support\Maintenance::on())
<div @class(['card quick-cta', 'is-on' => $mOn]) id="maintenance">
<div class="qc-head">
<span class="qc-ic">@include('admin._icon', ['i' => $mOn ? 'lock' : 'gear', 'px' => 24])</span>
<div class="qc-text">
@if ($mOn)
<b>سایت برای مشتریان بسته است</b>
<span>مشتریان صفحه «در حال به‌روزرسانی» را می‌بینند.@if ($s = \App\Support\Maintenance::since()) از ساعت {{ jd($s, 'H:i') }}.@endif @if ($u = \App\Support\Maintenance::until()) بازگشت تقریبی: ساعت {{ jd($u, 'H:i') }}.@endif</span>
<span class="qc-note">@include('admin._icon', ['i' => 'eye', 'px' => 14])شما چون وارد پنل هستید، سایت را عادی می‌بینید. صفحه مشتری را با «پیش‌نمایش» یا در یک پنجره ناشناس (Incognito) ببینید.</span>
@else
<b>حالت به‌روزرسانی سایت</b>
<span>وقتی می‌خواهید روی سایت تغییر بدهید، آن را موقتاً ببندید تا مشتریان یک صفحه زیبای «به زودی برمی‌گردیم» ببینند.</span>
@endif
</div>
</div>
<div class="qc-actions">
@if ($mOn)
<button type="button" class="btn sm green" data-dialog="dlg-maint">@include('admin._icon', ['i' => 'check', 'px' => 16])باز کردن سایت</button>
@else
<button type="button" class="btn sm red-solid" data-dialog="dlg-maint">@include('admin._icon', ['i' => 'lock', 'px' => 16])بستن موقت سایت</button>
@endif
<a class="btn sm out" href="{{ route('admin.maintenance.preview') }}" target="_blank" rel="noopener">@include('admin._icon', ['i' => 'eye', 'px' => 16])پیش‌نمایش صفحه مشتری</a>
</div>
</div>
<dialog class="qa-dlg" id="dlg-maint" aria-labelledby="dlg-maint-t">
@if ($mOn)
<form method="POST" action="{{ route('admin.maintenance.off') }}">@csrf
<div class="dlg-ic go">@include('admin._icon', ['i' => 'check', 'px' => 28])</div>
<h2 id="dlg-maint-t">سایت دوباره برای همه باز شود؟</h2>
<p>از این لحظه مشتری‌ها دوباره فروشگاه را می‌بینند و می‌توانند خرید کنند.</p>
<div class="dlg-act"><button type="submit" class="btn green">بله، سایت باز شود</button><button type="button" class="btn out" data-close>انصراف</button></div>
</form>
@else
<form method="POST" action="{{ route('admin.maintenance.on') }}">@csrf
<div class="dlg-ic stop">@include('admin._icon', ['i' => 'lock', 'px' => 28])</div>
<h2 id="dlg-maint-t">سایت برای مشتریان بسته شود؟</h2>
<ul class="dlg-list"><li>مشتری‌ها به‌جای فروشگاه صفحه «در حال به‌روزرسانی» را می‌بینند و تا باز کردن دوباره نمی‌توانند خرید کنند.</li><li>پنل مدیریت و برگشت از بانک باز می‌ماند؛ شما و همکاران واردشده سایت را عادی می‌بینید.</li></ul>
<div class="f"><label for="m_eta">زمان تقریبی بازگشت</label><select id="m_eta" name="eta">@foreach (\App\Support\Maintenance::ETA as $k => $t)<option value="{{ $k }}" @selected($k === 30)>{{ $t }}</option>@endforeach</select></div>
<div class="f"><label for="m_msg">متن پیام (اختیاری)</label><textarea id="m_msg" name="message" rows="3" maxlength="400" placeholder="{{ \App\Support\Maintenance::DEFAULT_MESSAGE }}"></textarea><small>خالی بگذارید تا متن پیش‌فرض نمایش داده شود.</small></div>
<div class="dlg-act"><button type="submit" class="btn red-solid">بله، سایت بسته شود</button><button type="button" class="btn out" data-close>انصراف</button></div>
</form>
@endif
</dialog>
