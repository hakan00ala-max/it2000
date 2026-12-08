@extends('admin.layout')
@section('title', 'داشبورد')
@section('content')
@php
    $devTotal = array_sum($devices);
    $pct = fn ($n, $t) => $t ? round($n * 100 / $t) : 0;
    $devIcons = ['android' => ['android', 't-ok'], 'iphone' => ['phone', ''], 'desktop' => ['monitor', 't-violet']];
    $provTotal = $orders;
    $provMax = max(1, (int) ($provinces->max('c') ?? 0));
@endphp
<div class="page-head"><div><h1>سلام {{ auth('staff')->user()->name }}</h1><p class="sub">گزارش فروشگاه · {{ $range->label() }}</p></div>
@if (staff_can('orders.view'))<a class="btn out" href="{{ route('admin.orders.index') }}">@include('admin._icon', ['i' => 'receipt', 'px' => 18])همه سفارش‌ها</a>@endif</div>

<div class="card range-card" id="range">
<div class="range-row">
<nav class="seg" aria-label="بازه زمانی">@foreach (\App\Support\DashboardRange::PRESETS as $k => $t)<a href="{{ route('staff.dashboard', $k === 'today' ? [] : ['range' => $k]) }}" @class(['on' => $range->key === $k]) @if ($range->key === $k) aria-current="true" @endif>{{ $t }}</a>@endforeach</nav>
<form method="GET" action="{{ route('staff.dashboard') }}" class="range-form">
<input type="hidden" name="range" value="custom">
<label><span>از</span><input name="from" value="{{ $range->fromInput }}" placeholder="۱۴۰۵/۰۹/۰۱" inputmode="numeric" dir="ltr" maxlength="10" aria-label="از تاریخ (شمسی)" required></label>
<label><span>تا</span><input name="to" value="{{ $range->toInput }}" placeholder="۱۴۰۵/۰۹/۳۰" inputmode="numeric" dir="ltr" maxlength="10" aria-label="تا تاریخ (شمسی)"></label>
<button class="btn sm @if ($range->key !== 'custom') out @endif">@include('admin._icon', ['i' => 'calendar', 'px' => 16])نمایش</button>
</form>
</div>
@if ($range->error)<div class="flash err" role="alert">{{ $range->error }}</div>@endif
<p class="range-note">@include('admin._icon', ['i' => 'check', 'px' => 14])<span>فقط سفارش‌های <b>پرداخت‌شده</b> در این بازه شمرده می‌شوند (بر اساس زمان پرداخت). سفارش‌های پرداخت‌نشده، لغوشده و بازپرداخت‌شده حساب نمی‌شوند. هفته از شنبه شروع می‌شود و ماه و سال شمسی است.</span></p>
</div>

<div class="stats">
<div class="stat hero"><span class="si">@include('admin._icon', ['i' => 'wallet', 'px' => 24])</span><span class="st"><b>{{ toman($sales) }}</b><span>فروش {{ $range->key === 'custom' ? 'در این بازه' : \App\Support\DashboardRange::PRESETS[$range->key] }}</span></span></div>
<div class="stat"><span class="si t-ok">@include('admin._icon', ['i' => 'receipt', 'px' => 24])</span><span class="st"><b>{{ fa($orders) }}</b><span>سفارش پرداخت‌شده</span></span></div>
<div class="stat"><span class="si t-violet">@include('admin._icon', ['i' => 'trend', 'px' => 24])</span><span class="st"><b>{{ toman($avg) }}</b><span>میانگین مبلغ هر سفارش</span></span></div>
<div class="stat"><span class="si t-warn">@include('admin._icon', ['i' => 'clock', 'px' => 24])</span><span class="st"><b>{{ fa($unpaid) }}</b><span>سفارش پرداخت‌نشده در این بازه</span></span></div>
</div>

<div class="dash-two">
<div class="card" id="devices"><div class="card-head"><h2>@include('admin._icon', ['i' => 'phone'])سفارش‌ها بر اساس دستگاه</h2><span class="muted sm">{{ fa($devTotal) }} سفارش</span></div>
<div class="dev-tiles">@foreach ($devIcons as $k => [$ic, $tone])<div class="dev-tile dev-{{ $k }}"><span class="si {{ $tone }}">@include('admin._icon', ['i' => $ic, 'px' => 22])</span><b>{{ fa($devices[$k]) }}</b><span>{{ \App\Support\UserAgent::BUCKETS[$k] }}</span><small>{{ fa($pct($devices[$k], $devTotal)) }}٪</small></div>@endforeach</div>
@if ($devTotal)<div class="dev-bar" role="img" aria-label="سهم دستگاه‌ها">@foreach ($devices as $k => $n)@if ($n)<i class="d-{{ $k }}" style="width:{{ $n * 100 / $devTotal }}%" title="{{ \App\Support\UserAgent::BUCKETS[$k] }}: {{ fa($n) }}"></i>@endif @endforeach</div>@endif
@php($rest = array_filter(['tablet' => $devices['tablet'], 'other' => $devices['other'], 'unknown' => $devices['unknown']]))
@if ($rest)<div class="dev-rest">@foreach ($rest as $k => $n)<span><i class="dot d-{{ $k }}"></i>{{ \App\Support\UserAgent::BUCKETS[$k] }}: <b>{{ fa($n) }}</b></span>@endforeach</div>@endif
@if ($devices['unknown'])<p class="hint sm">«نامشخص» سفارش‌هایی هستند که پیش از فعال شدن ثبت دستگاه در سایت گرفته شده‌اند.</p>@endif
@if (! $devTotal)<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'phone', 'px' => 24])</div><b>در این بازه سفارشی نیست</b><p>بازه دیگری را انتخاب کنید.</p></div>@endif
</div>

<div class="card" id="provinces"><div class="card-head"><h2>@include('admin._icon', ['i' => 'pin'])استان‌های پرسفارش</h2><span class="muted sm">۷ استان اول</span></div>
@forelse ($provinces as $i => $p)<div class="prov-row"><span class="rank">{{ fa($i + 1) }}</span><span class="pn">{{ $p->p ?: 'نامشخص' }}</span><div class="bar"><i style="width:{{ round($p->c * 100 / $provMax) }}%"></i></div><b class="nowrap">{{ fa($p->c) }} <small>سفارش</small></b><small class="muted nowrap pp">{{ fa($pct($p->c, $provTotal)) }}٪</small></div>
@empty<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'pin', 'px' => 24])</div><b>در این بازه سفارشی نیست</b><p>بازه دیگری را انتخاب کنید.</p></div>@endforelse
</div>
</div>

<h2 class="sec-title">@include('admin._icon', ['i' => 'activity'])کارهای باز فروشگاه <small class="muted">(وضعیت همین الان، مستقل از بازه)</small></h2>
<div class="stats">
<a class="stat" href="{{ route('admin.orders.index', ['status' => 'paid']) }}"><span class="si">@include('admin._icon', ['i' => 'box', 'px' => 24])</span><span class="st"><b>{{ fa($toProcess) }}</b><span>سفارش در انتظار پردازش</span></span><span class="go">مشاهده ←</span></a>
@if (staff_can('comments.moderate'))<a class="stat" href="{{ route('admin.comments.index') }}"><span class="si t-violet">@include('admin._icon', ['i' => 'chat', 'px' => 24])</span><span class="st"><b>{{ fa($pendingComments) }}</b><span>نظر در انتظار تایید</span></span><span class="go">بررسی ←</span></a>@endif
@if (staff_can('carts.view'))<a class="stat" href="{{ route('admin.carts.index', ['f' => 'new']) }}"><span class="si t-warn">@include('admin._icon', ['i' => 'cart', 'px' => 24])</span><span class="st"><b>{{ fa($abandoned) }}</b><span>سبد رهاشده برای پیگیری</span></span><span class="go">پیگیری ←</span></a>@endif
<div @class(['stat', 'alert' => $outOfStock > 0])><span class="si t-bad">@include('admin._icon', ['i' => 'alert', 'px' => 24])</span><span class="st"><b>{{ fa($outOfStock) }}</b><span>محصول ناموجود</span></span></div>
</div>

<div class="dash-grid">
<div class="card"><div class="card-head"><h2>@include('admin._icon', ['i' => 'receipt'])آخرین سفارش‌های این بازه</h2>@if (staff_can('orders.view'))<a href="{{ route('admin.orders.index') }}">همه ←</a>@endif</div>
@if ($latest->isEmpty())<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'inbox', 'px' => 24])</div><b>در این بازه سفارشی ثبت نشده</b><p>سفارش‌های جدید اینجا نمایش داده می‌شوند.</p></div>
@else<div class="tw"><table><thead><tr><th>شماره</th><th class="hide-m">مشتری</th><th>مبلغ</th><th>وضعیت</th></tr></thead><tbody>@foreach ($latest as $o)<tr><td><a class="ref ltr" href="{{ route('admin.orders.show', $o->id) }}">{{ $o->order_number }}</a></td><td class="hide-m">{{ $o->ship_receiver_name }}</td><td class="num nowrap">{{ toman($o->grand_total) }}</td><td><span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></td></tr>@endforeach</tbody></table></div>@endif
</div>
<div class="card"><div class="card-head"><h2>@include('admin._icon', ['i' => 'alert'])کم‌موجودی‌ها</h2>@if (staff_can('products.view'))<a href="{{ route('admin.products.index', ['stock' => 'low']) }}">همه ←</a>@endif</div>
@forelse ($low as $p)<div class="list-row"><span>{{ $p->name }}</span><span class="b b-warn">{{ fa($p->stock_quantity) }} عدد</span></div>
@empty<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'check', 'px' => 24])</div><b>همه چیز مرتب است</b><p>همه محصولات موجودی کافی دارند.</p></div>@endforelse</div>
</div>
@endsection
