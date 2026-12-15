@extends('admin.layout')
@section('title', 'سفارش '.$o->order_number)
@section('content')
<div class="page-head"><div><h1>سفارش <span class="ltr">{{ $o->order_number }}</span> <span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></h1><p class="sub">ثبت: {{ jd($o->created_at) }} @if ($o->paid_at)· پرداخت: {{ jd($o->paid_at) }}@endif</p></div>
<a class="btn ghost" href="{{ route('admin.orders.index') }}">→ بازگشت به سفارش‌ها</a></div>
@if ($o->payment_issue)<div class="flash err" role="alert">@include('admin._icon', ['i' => 'alert'])<div><b>{{ $o->paymentIssueTitle() }}</b> — برای این پرداخت از موجودی انبار چیزی کم نشده است. مبلغ را از بخش «ثبت بازپرداخت» برگردانید یا با مشتری هماهنگ کنید.</div></div>@endif
@if ($o->hasActiveReservation())<div class="flash ok" role="status">@include('admin._icon', ['i' => 'clock'])<div>مشتری در حال پرداخت است؛ کالاهای این سفارش تا ساعت {{ jd($o->stock_reserved_until, 'H:i') }} برایش رزرو شده‌اند.</div></div>@elseif ($o->status === 'pending_payment' && $o->paymentDeadline())<p class="hint">مهلت پرداخت مشتری: {{ jd($o->paymentDeadline()) }}@if ($o->isPaymentExpired()) (تمام شده؛ به‌زودی خودکار لغو می‌شود)@endif</p>@endif
<div class="grid2">
<div class="card"><h2>@include('admin._icon', ['i' => 'users'])مشتری و آدرس</h2>
<dl class="kv"><dt>گیرنده</dt><dd>{{ $o->ship_receiver_name }} · <span class="ltr">{{ fa($o->ship_receiver_mobile) }}</span></dd>
<dt>آدرس</dt><dd>{{ $o->ship_province }}، {{ $o->ship_city }}، {{ $o->ship_address }} @if ($o->ship_postal_code)(کدپستی {{ fa($o->ship_postal_code) }})@endif</dd>
<dt>حساب مشتری</dt><dd><a href="{{ route('admin.customers.show', $o->customer_id) }}"><span class="ltr">{{ fa($o->customer?->mobile) }}</span></a></dd>
<dt>روش دریافت</dt><dd>{{ $o->shippingMethod?->title }} (پس‌کرایه)</dd>
<dt>تاریخ ثبت</dt><dd>{{ jd($o->created_at) }} @if ($o->paid_at)· پرداخت: {{ jd($o->paid_at) }}@endif</dd></dl>
@if ($o->customer_note)<div class="note-box">توضیح مشتری: {{ $o->customer_note }}</div>@endif
@if ($o->ship_lat && $o->ship_lng)
<div class="order-map"><h3>موقعیت روی نقشه</h3>
<div id="order-map" class="order-map-canvas" data-lat="{{ $o->ship_lat }}" data-lng="{{ $o->ship_lng }}" aria-label="موقعیت تحویل روی نقشه"></div>
<p class="map-links">باز کردن در: @foreach (\App\Support\AddressForm::mapLinks((float) $o->ship_lat, (float) $o->ship_lng) as $label => $url)<a href="{{ $url }}" target="_blank" rel="noopener">{{ $label }}</a>@if (! $loop->last) · @endif @endforeach</p>
<small class="ltr muted">{{ $o->ship_lat }}, {{ $o->ship_lng }}</small></div>
<link rel="stylesheet" href="{{ asset_v('vendor/leaflet/leaflet.css') }}"><script src="{{ asset_v('vendor/leaflet/leaflet.js') }}"></script>
<script>(function () { var el = document.getElementById('order-map'); if (!el || typeof L === 'undefined') return; var ll = [+el.dataset.lat, +el.dataset.lng];
var m = L.map(el, { scrollWheelZoom: false }).setView(ll, 16); L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(m); L.marker(ll).addTo(m); })();</script>
@else
<p class="muted map-none">مشتری موقعیت روی نقشه انتخاب نکرده است.</p>
@endif</div>
<div class="card"><h2>@include('admin._icon', ['i' => 'card'])پرداخت</h2>
@forelse ($o->payments as $p)<div class="list-row"><span>{{ $p->gateway?->title }} — {{ toman($p->amount_toman) }} </span><span><span class="b {{ $p->status === 'success' ? 'b-ok' : ($p->status === 'failed' ? 'b-bad' : 'b-gray') }}">{{ ['initiated' => 'شروع‌شده', 'success' => 'موفق', 'failed' => 'ناموفق'][$p->status] }}</span> @if ($p->ref_id)<small class="ltr">ref: {{ $p->ref_id }}</small>@endif</span></div>@empty<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'card', 'px' => 24])</div><p>هنوز تلاشی برای پرداخت ثبت نشده است.</p></div>@endforelse
</div></div>
@php $ci = $o->client_info ?? []; @endphp
<div class="card client-info"><h2>@include('admin._icon', ['i' => 'activity'])دستگاه مشتری هنگام ثبت سفارش</h2>
@if ($o->client_ip || $ci)
<dl class="kv">
<dt>نوع دستگاه</dt><dd>{{ \App\Support\UserAgent::deviceLabel($ci['device'] ?? null) }}@if (! empty($ci['model'])) · <span class="ltr">{{ $ci['model'] }}</span>@endif @if (! empty($ci['touch']))<small class="muted">(صفحه لمسی)</small>@endif</dd>
<dt>سیستم‌عامل</dt><dd class="ltr-cell"><span class="ltr">{{ $ci['os'] ?? 'نامشخص' }}</span></dd>
<dt>مرورگر</dt><dd><span class="ltr">{{ $ci['browser'] ?? 'نامشخص' }}</span></dd>
<dt>آی‌پی</dt><dd>@if ($o->client_ip)<span class="ltr">{{ $o->client_ip }}</span> <a href="https://ipinfo.io/{{ urlencode($o->client_ip) }}" target="_blank" rel="noopener noreferrer"><small>(جزئیات بیشتر)</small></a>@else نامشخص @endif</dd>
@if ($o->client_ip)
<dt>موقعیت تقریبی آی‌پی</dt><dd class="ip-geo">@if ($geo)
{{ collect([$geo['country_fa'] ?? $geo['country'] ?? null, $geo['region_fa'] ?? $geo['region'] ?? null, $geo['city_fa'] ?? $geo['city'] ?? null])->filter()->unique()->implode('، ') }}
@if (($geo['country_code'] ?? null) !== 'IR')<br><small class="warn-note">آی‌پی خارج از ایران است؛ احتمالاً مشتری با فیلترشکن (VPN) یا پروکسی وصل بوده و موقعیت واقعی او نیست.</small>@endif
@elseif (! \App\Support\IpLookup::isPublic($o->client_ip))<span class="muted">آی‌پی داخلی یا خصوصی است (موقعیت ندارد)</span>
@else<span class="muted">نامشخص؛ سرویس استعلام آی‌پی در دسترس نبود. کمی بعد دوباره صفحه را باز کنید.</span>@endif</dd>
@if ($geo)<dt>اینترنت (ISP)</dt><dd>@if (! empty($geo['isp_fa'])){{ $geo['isp_fa'] }} @endif @if (! empty($geo['isp']))<small class="ltr muted">{{ $geo['isp'] }}@if (! empty($geo['asn'])) · {{ $geo['asn'] }}@endif</small>@elseif (empty($geo['isp_fa'])) نامشخص @endif</dd>@endif
@endif
@isset($ci['screen'])<dt>اندازه صفحه</dt><dd><span class="ltr">{{ $ci['screen'] }}</span></dd>@endisset
@isset($ci['language'])<dt>زبان مرورگر</dt><dd><span class="ltr">{{ $ci['language'] }}</span></dd>@endisset
@isset($ci['timezone'])<dt>منطقه زمانی</dt><dd><span class="ltr">{{ $ci['timezone'] }}</span></dd>@endisset
<dt>از کجا آمده</dt><dd>@if (! empty($ci['referrer']))<span class="ltr break">{{ $ci['referrer'] }}</span>@else ورود مستقیم یا نامشخص @endif</dd>
@isset($ci['landing'])<dt>اولین صفحه</dt><dd><span class="ltr break">{{ urldecode($ci['landing']) }}</span>@isset($ci['first_seen']) <small class="muted">({{ jd(\Illuminate\Support\Carbon::parse($ci['first_seen'])->setTimezone(config('app.timezone'))) }})</small>@endisset</dd>@endisset
@isset($ci['page_views'])<dt>صفحه‌های دیده‌شده</dt><dd>{{ fa($ci['page_views']) }} صفحه در ۳۰ روز اخیر</dd>@endisset
</dl>
@isset($ci['user_agent'])<details class="ua"><summary>مشخصات کامل مرورگر (User-Agent)</summary><code class="ltr">{{ $ci['user_agent'] }}</code></details>@endisset
<p class="muted small-note">این اطلاعات فقط برای کارکنان در پنل مدیریت دیده می‌شود.@if ($geo) موقعیت و اینترنت از روی آی‌پی و تقریبی است (منبع: <span class="ltr">{{ ['ipwhois' => 'ipwho.is', 'ipapi' => 'ip-api.com'][$geo['source'] ?? ''] ?? ($geo['source'] ?? '') }}</span>).@endif</p>
@else
<p class="muted">این سفارش قبل از فعال شدن ثبت اطلاعات دستگاه ثبت شده است.</p>
@endif
</div>
<div class="card"><h2>@include('admin._icon', ['i' => 'box'])اقلام سفارش</h2><div class="tw"><table><tr><th>کالا</th><th>قیمت واحد</th><th>تعداد</th><th>جمع</th></tr>
@foreach ($o->items as $i)<tr><td>{{ $i->product_name }}</td><td>{{ toman($i->unit_sale_price ?? $i->unit_price) }}</td><td>{{ fa($i->quantity) }}</td><td>{{ toman($i->line_total) }}</td></tr>@endforeach
@if ($o->coupon_amount)<tr><td colspan="3">کد تخفیف <span class="ltr">{{ $o->discount_code }}</span></td><td>−{{ toman($o->coupon_amount) }}</td></tr>@endif
@if ($o->tax_total)<tr><td colspan="3">مالیات بر ارزش افزوده</td><td>{{ toman($o->tax_total) }}</td></tr>@endif
<tr><th colspan="3">مبلغ کل پرداختی (بدون هزینه ارسال)</th><th>{{ toman($o->grand_total) }}</th></tr></table></div></div>

@if (staff_can('orders.update') && $o->payment_status === 'paid' && ! in_array($o->status, ['canceled', 'refunded']))
<div class="grid2">
<form method="POST" action="{{ route('admin.orders.status', $o->id) }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'activity'])تغییر وضعیت</h2>
<div class="f"><label for="o_status">وضعیت جدید</label><select id="o_status" name="status">@foreach (\App\Models\Order::MANUAL_STATUSES as $s)<option value="{{ $s }}" @selected($o->status === $s)>{{ \App\Models\Order::STATUSES[$s][0] }}</option>@endforeach</select></div>
<div class="f"><label for="o_note">توضیح (اختیاری)</label><input id="o_note" name="note"></div><button class="btn">ثبت وضعیت</button></form>
<form method="POST" action="{{ route('admin.orders.shipment', $o->id) }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'truck'])اطلاعات ارسال</h2>
<div class="f"><label>کد رهگیری</label><input name="tracking_code" value="{{ $o->shipment?->tracking_code }}" class="ltr"></div>
<div class="f"><label>نام پیک/باربری</label><input name="courier_name" value="{{ $o->shipment?->courier_name }}"></div>
<div class="f"><label>موبایل پیک</label><input name="courier_mobile" value="{{ $o->shipment?->courier_mobile }}" class="ltr"></div>
<div class="f"><label>توضیح</label><input name="shipping_note" value="{{ $o->shipment?->shipping_note }}"></div>
<div class="f"><label>اقدام</label><select name="mark"><option value="">فقط ذخیره</option><option value="shipped">ارسال شد (پیامک رهگیری به مشتری)</option><option value="ready_for_pickup">آماده تحویل حضوری</option><option value="delivered">تحویل شد</option></select></div>
<button class="btn">ذخیره</button></form></div>
@endif

<div class="grid2">
<div class="card"><h2>@include('admin._icon', ['i' => 'edit'])یادداشت‌های داخلی</h2>
<form method="POST" action="{{ route('admin.orders.note', $o->id) }}">@csrf<div class="f"><textarea name="note" rows="2" required aria-label="یادداشت جدید" placeholder="یادداشت فقط برای کارمندان دیده می‌شود"></textarea></div><button class="btn sm">افزودن یادداشت</button></form>
@if ($o->notes->count())<ul class="tl" style="margin-top:var(--space-4)">@foreach ($o->notes as $n)<li>{{ $n->note }}<small>{{ jd($n->created_at) }}</small></li>@endforeach</ul>@endif</div>
<div class="card"><h2>@include('admin._icon', ['i' => 'clock'])تاریخچه وضعیت</h2>@if ($o->histories->count())<ul class="tl">@foreach ($o->histories as $h)<li><b>{{ \App\Models\Order::STATUSES[$h->to_status][0] ?? $h->to_status }}</b> @if ($h->note)<span class="muted">({{ $h->note }})</span>@endif<small>{{ jd($h->created_at) }}</small></li>@endforeach</ul>@else<p class="hint">هنوز تغییری ثبت نشده.</p>@endif</div></div>

<div class="grid2">
@if (staff_can('orders.cancel') && ! in_array($o->status, ['canceled', 'refunded', 'delivered']))
<form method="POST" action="{{ route('admin.orders.cancel', $o->id) }}" class="card danger" onsubmit="return confirm('سفارش لغو شود؟')">@csrf<h2>@include('admin._icon', ['i' => 'alert'])لغو سفارش</h2><div class="f"><label for="c_note">دلیل لغو</label><input id="c_note" name="note" required></div><button class="btn red">لغو سفارش</button></form>
@endif
@if (staff_can('orders.refund') && $o->payment_status === 'paid')
<form method="POST" action="{{ route('admin.orders.refund', $o->id) }}" class="card">@csrf<h2>@include('admin._icon', ['i' => 'wallet'])ثبت بازپرداخت</h2>
<div class="f"><label>مبلغ (تومان)</label><input type="number" name="amount" value="{{ $o->grand_total }}" max="{{ $o->grand_total }}" min="1" required></div>
<div class="f"><label>دلیل</label><input name="reason" required></div>
<div class="f chk"><input type="checkbox" name="done" value="1" id="dn"><label for="dn">وجه به مشتری واریز شده است</label></div><button class="btn">ثبت</button>
@foreach ($o->refunds as $rf)<div class="list-row">{{ toman($rf->amount) }} — {{ $rf->status === 'done' ? 'واریز شد' : 'در انتظار واریز' }} — {{ $rf->reason }}</div>@endforeach</form>
@endif
</div>
@endsection
