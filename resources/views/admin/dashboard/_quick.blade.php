{{-- emergency buttons: pause online payments (admin + manager) next to the maintenance card (admin) --}}
@php($canPay = staff_can(\App\Support\SiteSwitch::PERM_PAYMENTS))
@php($canSite = staff_can('site.maintenance'))
@if ($canPay || $canSite)
@php($payOff = \App\Support\SiteSwitch::paymentsPaused())
<h2 class="sec-title tone-c5">@include('admin._icon', ['i' => 'alert'])دکمه‌های اضطراری <small class="muted">(فقط مدیران این بخش را می‌بینند)</small></h2>
<section @class(['quick', 'one' => ! ($canPay && $canSite)]) id="quick-actions" aria-label="دکمه‌های اضطراری">
@if ($canPay)
<div @class(['qa', 'off' => $payOff, 'on' => ! $payOff])>
<span class="qa-ic">@include('admin._icon', ['i' => 'card', 'px' => 26])</span>
<div class="qa-body">
<span class="qa-state"><i></i>{{ $payOff ? 'پرداخت آنلاین متوقف است' : 'پرداخت آنلاین فعال است' }}</span>
<b>درگاه پرداخت</b>
<small>@if ($payOff)از {{ jd($payOff['at'], 'j F ساعت H:i') }} توسط {{ $payOff['by_name'] ?? '—' }}@if (! empty($payOff['reason'])) · {{ $payOff['reason'] }}@endif @else اگر درگاه یا قیمت‌ها مشکل دارند، با یک کلیک همه پرداخت‌های جدید را متوقف کنید.@endif</small>
</div>
<div class="qa-btns">
<button type="button" class="btn qa-btn {{ $payOff ? 'go' : 'stop' }}" data-dialog="dlg-pay">@include('admin._icon', ['i' => $payOff ? 'check' : 'lock', 'px' => 18]){{ $payOff ? 'فعال‌سازی دوباره پرداخت' : 'توقف فوری پرداخت' }}</button>
</div>
</div>
<dialog class="qa-dlg" id="dlg-pay" aria-labelledby="dlg-pay-t">
<form method="POST" action="{{ route('admin.switch.payments') }}">@csrf
<input type="hidden" name="action" value="{{ $payOff ? 'resume' : 'pause' }}">
<div @class(['dlg-ic', 'stop' => ! $payOff, 'go' => $payOff])>@include('admin._icon', ['i' => $payOff ? 'check' : 'alert', 'px' => 28])</div>
<h2 id="dlg-pay-t">{{ $payOff ? 'پرداخت آنلاین دوباره فعال شود؟' : 'پرداخت آنلاین همین الان متوقف شود؟' }}</h2>
@if ($payOff)
<p>از این لحظه مشتری‌ها دوباره می‌توانند سفارش ثبت کنند و به درگاه بروند. مطمئن شوید مشکل برطرف شده است.</p>
@else
<ul class="dlg-list"><li>هیچ مشتری نمی‌تواند پرداخت جدیدی انجام دهد و دکمه پرداخت در صفحه تکمیل سفارش و سفارش‌های من غیرفعال می‌شود.</li><li>به مشتری‌ها پیام روشنی نشان داده می‌شود که پرداخت موقتاً متوقف است و سبدشان محفوظ است.</li><li>پرداخت‌هایی که همین الان در صفحه بانک هستند، عادی تایید می‌شوند و پولی گم نمی‌شود.</li></ul>
<div class="f"><label for="pay-reason">دلیل (اختیاری، در گزارش فعالیت‌ها ثبت می‌شود)</label><input id="pay-reason" name="reason" maxlength="200" placeholder="مثلاً: قطعی درگاه زرین‌پال"></div>
@endif
<div class="dlg-act"><button type="submit" class="btn {{ $payOff ? 'green' : 'solid-red' }}">{{ $payOff ? 'بله، فعال شود' : 'بله، متوقف شود' }}</button><button type="button" class="btn out" data-close>انصراف</button></div>
</form>
</dialog>
@endif

@if ($canSite)@include('admin._maintenance_cta')@endif
</section>
<script>
document.querySelectorAll('[data-dialog]').forEach(function (b) {
  var d = document.getElementById(b.dataset.dialog); if (!d || !d.showModal) { return; }
  b.addEventListener('click', function () { d.showModal(); });
  d.querySelectorAll('[data-close]').forEach(function (c) { c.addEventListener('click', function () { d.close(); }); });
  d.addEventListener('click', function (e) { if (e.target === d) { d.close(); } });
});
</script>
@endif
