@extends('admin.layout')
@section('title', 'داشبورد')
@section('content')
@php
    use App\Support\DashboardRange;
    use App\Support\TrafficSource;
    use App\Support\UserAgent;
    use App\Services\DashboardStats;

    $pct = fn ($n, $t) => $t ? round($n * 100 / $t) : 0;
    // change vs the previous period: null when there is nothing to compare
    $delta = function ($cur, $old) {
        if ($cur === null || $old === null || (! $cur && ! $old)) {
            return null;
        }
        if (! $old) {
            return ['dir' => 'up', 'text' => 'جدید'];
        }
        $p = round(($cur - $old) * 100 / $old);

        return ['dir' => $p > 0 ? 'up' : ($p < 0 ? 'down' : 'flat'), 'text' => $p == 0 ? 'بدون تغییر' : fa(abs($p)).'٪'];
    };
    $chip = function ($d) {
        if (! $d) {
            return '';
        }
        $arrow = ['up' => '▲', 'down' => '▼', 'flat' => '■'][$d['dir']];

        return '<span class="delta '.$d['dir'].'" title="نسبت به دوره قبل">'.$arrow.' '.e($d['text']).'</span>';
    };
    $rangeName = $range->key === 'custom' ? 'در این بازه' : DashboardRange::PRESETS[$range->key];
    $devTotal = array_sum($devices);
    $devColor = ['android' => 'c6', 'iphone' => 'c1', 'desktop' => 'c7', 'tablet' => 'c2', 'other' => 'cm', 'unknown' => 'cf'];
    $devIcons = ['android' => 'android', 'iphone' => 'phone', 'desktop' => 'monitor'];
    $srcColor = ['google' => 'c1', 'instagram' => 'c5', 'telegram' => 'c3', 'whatsapp' => 'c6', 'torob' => 'c2', 'emalls' => 'c4', 'search' => 'c7', 'referral' => 'c8', 'direct' => 'cm', 'unknown' => 'cf'];
    $provMax = max(1, (int) ($provinces->max('c') ?? 0));
    $prodMax = max(1, (int) ($products->max('q') ?? 0));
    $srcMax = max(1, (int) collect($sources)->max('c'));
    $trendMax = max(1, (int) collect($trend)->max('s'));
    $trendStep = max(1, (int) ceil(count($trend) / 16));
    $heatMax = max(1, max(array_map('max', $heat)));
    $custTotal = $customers['new'] + $customers['returning'];
    $custSales = $customers['newSales'] + $customers['retSales'];
    $funnelTop = max(1, $funnel['steps'][0]['n'], ...array_column($funnel['steps'], 'n'));
    $catColors = ['c1', 'c2', 'c3', 'c4', 'c7'];
    $empty = fn ($icon, $text = 'در این بازه سفارشی نیست') => '<div class="empty sm"><div class="ei">'.view('admin._icon', ['i' => $icon, 'px' => 24])->render().'</div><b>'.e($text).'</b><p>بازه دیگری را انتخاب کنید.</p></div>';
    // busiest weekday/hour block
    $best = null;
    foreach ($heat as $wd => $row) {
        foreach ($row as $b => $n) {
            if ($n && (! $best || $n > $best[2])) {
                $best = [$wd, $b, $n];
            }
        }
    }
    $blockH = 24 / DashboardStats::BLOCKS;
@endphp
@php $nowT = now()->setTimezone(\App\Support\Jalali::tz()); @endphp
<div class="page-head"><div><h1>سلام {{ auth('staff')->user()->name }}</h1><p class="sub">گزارش فروشگاه · {{ $range->label() }}</p></div>
<div class="head-side">
<div class="now-card" id="now-card" data-now="{{ now()->getTimestampMs() }}" data-tz="{{ \App\Support\Jalali::tz() }}" role="timer" aria-label="تاریخ و ساعت تهران">
<span class="now-date">@include('admin._icon', ['i' => 'calendar', 'px' => 18])<b data-date>{{ \App\Support\Jalali::WEEKDAYS[$nowT->dayOfWeek] }} {{ jd($nowT, 'j F Y') }}</b></span>
<span class="now-clock"><time data-clock dir="ltr" aria-live="off">{{ fa($nowT->format('H:i:s')) }}</time><small>به وقت تهران</small></span>
</div>
@if (staff_can('orders.view'))<a class="btn out" href="{{ route('admin.orders.index') }}">@include('admin._icon', ['i' => 'receipt', 'px' => 18])همه سفارش‌ها</a>@endif</div></div>

@include('admin.dashboard._quick')

<div class="card range-card" id="range">
<div class="range-row">
<nav class="seg" aria-label="بازه زمانی">@foreach (DashboardRange::PRESETS as $k => $t)<a href="{{ route('staff.dashboard', $k === 'today' ? [] : ['range' => $k]) }}" @class(['on' => $range->key === $k]) @if ($range->key === $k) aria-current="true" @endif>{{ $t }}</a>@endforeach</nav>
<form method="GET" action="{{ route('staff.dashboard') }}" class="range-form">
<input type="hidden" name="range" value="custom">
<label><span>از</span><input name="from" value="{{ $range->fromInput }}" placeholder="۱۴۰۵/۰۹/۰۱" inputmode="numeric" dir="ltr" maxlength="10" aria-label="از تاریخ (شمسی)" required></label>
<label><span>تا</span><input name="to" value="{{ $range->toInput }}" placeholder="۱۴۰۵/۰۹/۳۰" inputmode="numeric" dir="ltr" maxlength="10" aria-label="تا تاریخ (شمسی)"></label>
<button class="btn sm @if ($range->key !== 'custom') out @endif">@include('admin._icon', ['i' => 'calendar', 'px' => 16])نمایش</button>
</form>
</div>
@if ($range->error)<div class="flash err" role="alert">{{ $range->error }}</div>@endif
<p class="range-note">@include('admin._icon', ['i' => 'check', 'px' => 14])<span>فقط سفارش‌های <b>پرداخت‌شده</b> در این بازه شمرده می‌شوند (بر اساس زمان پرداخت). سفارش‌های پرداخت‌نشده، لغوشده و بازپرداخت‌شده حساب نمی‌شوند. همه ساعت‌ها به وقت تهران است؛ هفته از شنبه شروع می‌شود و ماه و سال شمسی است. درصدهای ▲▼ مقایسه با دوره قبل است: <b>{{ $prev->span() }}</b>.</span></p>
</div>

{{-- KPI --}}
@php
    // a card is a link when the staff member may open the list behind it, otherwise a plain box
    $tag = fn (?string $href, string $class, string $title = '') => $href
        ? '<a class="'.$class.'" href="'.e($href).'"'.($title ? ' title="'.e($title).'"' : '').'>'
        : '<div class="'.$class.'">';
    $end = fn (?string $href, string $go = 'مشاهده') => $href ? '<span class="go">'.e($go).' ←</span></a>' : '</div>';
    $rangeQuery = ['counted' => 1, 'range' => $range->key] + ($range->key === 'custom' ? ['from' => $range->fromInput, 'to' => $range->toInput] : []);
    $paidLink = staff_can('orders.view') ? route('admin.orders.index', $rangeQuery) : null;
    $openLink = staff_can('orders.view') ? route('admin.orders.index', ['status' => 'open']) : null;
    $zeroLink = staff_can('products.view') ? route('admin.products.index', ['stock' => 'zero', 'status' => 'active']) : null;
@endphp
<div class="stats kpis">
{!! $tag($paidLink, 'stat hero', 'سفارش‌های پرداخت‌شده این بازه') !!}<span class="si">@include('admin._icon', ['i' => 'wallet', 'px' => 24])</span><span class="st"><b>{{ toman($sales) }}</b><span>فروش {{ $rangeName }}</span>{!! $chip($delta($sales, $kpiPrev['sales'])) !!}</span>{!! $end($paidLink) !!}
{!! $tag($paidLink, 'stat fill g-ok', 'سفارش‌های پرداخت‌شده این بازه') !!}<span class="si">@include('admin._icon', ['i' => 'receipt', 'px' => 24])</span><span class="st"><b>{{ fa($orders) }}</b><span>سفارش پرداخت‌شده</span>{!! $chip($delta($orders, $kpiPrev['orders'])) !!}</span>{!! $end($paidLink) !!}
{!! $tag($paidLink, 'stat fill g-violet', 'سفارش‌های پرداخت‌شده این بازه') !!}<span class="si">@include('admin._icon', ['i' => 'trend', 'px' => 24])</span><span class="st"><b>{{ toman($avg) }}</b><span>میانگین مبلغ هر سفارش</span>{!! $chip($delta($avg, $kpiPrev['avg'])) !!}</span>{!! $end($paidLink) !!}
{!! $tag('#funnel', 'stat fill g-warn', 'قیف فروش پایین همین صفحه') !!}<span class="si">@include('admin._icon', ['i' => 'activity', 'px' => 24])</span><span class="st"><b>{{ $conversion === null ? '—' : fa(number_format($conversion, 1)).'٪' }}</b><span>نرخ تبدیل (خرید از هر ۱۰۰ بازدیدکننده)</span>{!! $chip($delta($conversion === null ? null : round($conversion, 1), $kpiPrev['conversion'] === null ? null : round($kpiPrev['conversion'], 1))) !!}</span>{!! $end('#funnel', 'قیف') !!}
</div>

{{-- open tasks: right under the KPI row --}}
<h2 class="sec-title tone-c8">@include('admin._icon', ['i' => 'activity'])کارهای باز فروشگاه <small class="muted">(وضعیت همین الان، مستقل از بازه)</small></h2>
<div class="stats tasks">
{!! $tag($openLink, 'stat tint tone-c1') !!}<span class="si">@include('admin._icon', ['i' => 'box', 'px' => 24])</span><span class="st"><b>{{ fa($toProcess) }}</b><span>سفارش در انتظار پردازش</span></span>{!! $end($openLink) !!}
@if (staff_can('comments.moderate'))<a class="stat tint tone-c7" href="{{ route('admin.comments.index', ['status' => 'pending']) }}"><span class="si">@include('admin._icon', ['i' => 'chat', 'px' => 24])</span><span class="st"><b>{{ fa($pendingComments) }}</b><span>نظر در انتظار تایید</span></span><span class="go">بررسی ←</span></a>@endif
@if (staff_can('carts.view'))<a class="stat tint tone-c2" href="{{ route('admin.carts.index', ['f' => 'new']) }}"><span class="si">@include('admin._icon', ['i' => 'cart', 'px' => 24])</span><span class="st"><b>{{ fa($abandoned) }}</b><span>سبد رهاشده برای پیگیری</span></span><span class="go">پیگیری ←</span></a>@endif
{!! $tag($zeroLink, 'stat tint tone-c8'.($outOfStock > 0 ? ' alert' : '')) !!}<span class="si">@include('admin._icon', ['i' => 'alert', 'px' => 24])</span><span class="st"><b>{{ fa($outOfStock) }}</b><span>محصول ناموجود</span></span>{!! $end($zeroLink) !!}
</div>

{{-- reminders: upcoming shop tasks by date (hosting, eNamad, domain...) --}}
@if ($reminders !== null)
<div class="card accent tone-c7" id="reminders"><div class="card-head"><h2>@include('admin._icon', ['i' => 'bell'])یادآورها و کارهای پیش رو @if ($remindersOpen)<span class="b b-info">{{ fa($remindersOpen) }}</span>@endif</h2>
<span class="head-links"><a href="{{ route('admin.reminders.create') }}">+ یادآور جدید</a><a href="{{ route('admin.reminders.index') }}">همه ←</a></span></div>
@if ($reminders->isEmpty())<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'bell', 'px' => 24])</div><b>یادآوری ثبت نشده</b><p>تاریخ تمدید هاست، دامنه، اینماد و هر کار دیگری را اضافه کنید تا اینجا به ترتیب تاریخ ببینید.</p></div>
@else<div class="rem-list">
@foreach ($reminders as $rm)
@php([$tone, $ic] = $rm->style())
<div class="rem u-{{ $rm->urgency() }} tone-{{ $tone }}">
<div class="rem-date"><b>{{ $rm->jdue('j') }}</b><span>{{ $rm->jdue('F') }}</span><small>{{ $rm->jdue('Y') }}</small></div>
<div class="rem-body">
<div class="rem-top"><span class="rem-kind">@include('admin._icon', ['i' => $ic, 'px' => 14]){{ $rm->kindTitle() }}</span><span class="rem-left">@if (in_array($rm->urgency(), ['overdue', 'today', 'soon']))@include('admin._icon', ['i' => 'alert', 'px' => 14])@endif{{ $rm->remainText() }}</span></div>
<b class="rem-title">{{ $rm->title }}</b>
<small class="rem-when">{{ $rm->dueText() }}@if ($rm->repeat !== 'none') · {{ \App\Models\Reminder::REPEATS[$rm->repeat] }}@endif</small>
@if ($rm->description)<p class="rem-desc">{{ $rm->description }}</p>@endif
<div class="rem-act"><form method="POST" action="{{ route('admin.reminders.done', $rm->id) }}">@csrf<button class="btn sm green" type="submit">@include('admin._icon', ['i' => 'check', 'px' => 14])انجام شد</button></form><a class="btn sm ghost" href="{{ route('admin.reminders.edit', $rm->id) }}">@include('admin._icon', ['i' => 'edit', 'px' => 14])ویرایش</a></div>
</div></div>
@endforeach
</div>@endif
</div>
@endif

{{-- site visits --}}
@include('admin.dashboard._visits')

<div class="dash-grid">
<div class="card accent tone-c1" id="latest"><div class="card-head"><h2>@include('admin._icon', ['i' => 'receipt'])آخرین سفارش‌های این بازه</h2>@if (staff_can('orders.view'))<a href="{{ route('admin.orders.index') }}">همه ←</a>@endif</div>
@if ($latest->isEmpty())<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'inbox', 'px' => 24])</div><b>در این بازه سفارشی ثبت نشده</b><p>سفارش‌های جدید اینجا نمایش داده می‌شوند.</p></div>
@else<div class="tw"><table><thead><tr><th>شماره</th><th class="hide-m">مشتری</th><th class="hide-m">زمان</th><th>مبلغ</th><th>وضعیت</th></tr></thead><tbody>@foreach ($latest as $o)<tr><td><a class="ref ltr" href="{{ route('admin.orders.show', $o->id) }}">{{ $o->order_number }}</a></td><td class="hide-m">{{ $o->ship_receiver_name }}</td><td class="hide-m nowrap">{{ jd($o->created_at, 'm/d H:i') }}</td><td class="num nowrap">{{ toman($o->grand_total) }}</td><td><span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></td></tr>@endforeach</tbody></table></div>@endif
</div>
<div class="card accent tone-c2" id="low-stock"><div class="card-head"><h2>@include('admin._icon', ['i' => 'alert'])کم‌موجودی‌ها</h2>@if (staff_can('products.view'))<a href="{{ route('admin.products.index', ['stock' => 'low']) }}">همه ←</a>@endif</div>
@forelse ($low as $p)<div class="list-row">@if (staff_can('products.edit'))<a href="{{ route('admin.products.edit', $p->id) }}">{{ $p->name }}</a>@else<span>{{ $p->name }}</span>@endif<span class="b b-warn">{{ fa($p->stock_quantity) }} عدد</span></div>
@empty<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'check', 'px' => 24])</div><b>همه چیز مرتب است</b><p>همه محصولات موجودی کافی دارند.</p></div>@endforelse</div>
</div>

{{-- 1. sales trend --}}
<div class="card accent tone-c1" id="trend"><div class="card-head"><h2>@include('admin._icon', ['i' => 'chart'])روند فروش {{ $rangeName }}</h2><span class="muted sm">دوره قبل: {{ toman($kpiPrev['sales']) }} · {{ fa($kpiPrev['orders']) }} سفارش</span></div>
@if ($orders)
<div class="trend" role="img" aria-label="فروش {{ ['hour' => 'ساعتی', 'day' => 'روزانه', 'month' => 'ماهانه'][$trendUnit] }}">
<div class="trend-max">{{ toman($trendMax) }}</div>
<div class="trend-bars">@foreach ($trend as $i => $t)<div class="tb" tabindex="0" data-tip="{{ $t['tip'] }} · {{ toman($t['s']) }} · {{ fa($t['c']) }} سفارش"><i style="height:{{ $t['s'] ? max(2, round($t['s'] * 100 / $trendMax)) : 0 }}%"></i><small>{{ $i % $trendStep === 0 ? $t['label'] : '' }}</small></div>@endforeach</div>
</div>
<details class="table-view"><summary>نمایش به صورت جدول</summary><div class="tw"><table><thead><tr><th>{{ ['hour' => 'ساعت', 'day' => 'روز', 'month' => 'ماه'][$trendUnit] }}</th><th>سفارش</th><th>فروش</th></tr></thead><tbody>@foreach ($trend as $t)@if ($t['c'])<tr><td>{{ $t['tip'] }}</td><td>{{ fa($t['c']) }}</td><td class="num">{{ toman($t['s']) }}</td></tr>@endif @endforeach</tbody></table></div></details>
@else{!! $empty('chart') !!}@endif
</div>

<div class="dash-two">
{{-- devices --}}
<div class="card accent tone-c3" id="devices"><div class="card-head"><h2>@include('admin._icon', ['i' => 'phone'])سفارش‌ها بر اساس دستگاه</h2><span class="muted sm">{{ fa($devTotal) }} سفارش</span></div>
<div class="dev-tiles">@foreach ($devIcons as $k => $ic)<div class="dev-tile tone-{{ $devColor[$k] }}"><span class="si">@include('admin._icon', ['i' => $ic, 'px' => 22])</span><b>{{ fa($devices[$k]) }}</b><span>{{ UserAgent::BUCKETS[$k] }}</span><small>{{ fa($pct($devices[$k], $devTotal)) }}٪</small></div>@endforeach</div>
@if ($devTotal)<div class="stack" role="img" aria-label="سهم دستگاه‌ها">@foreach ($devices as $k => $n)@if ($n)<i class="bg-{{ $devColor[$k] }}" style="width:{{ $n * 100 / $devTotal }}%" title="{{ UserAgent::BUCKETS[$k] }}: {{ fa($n) }}"></i>@endif @endforeach</div>@endif
@php($rest = array_filter(['tablet' => $devices['tablet'], 'other' => $devices['other'], 'unknown' => $devices['unknown']]))
@if ($rest)<div class="legend">@foreach ($rest as $k => $n)<span><i class="dot bg-{{ $devColor[$k] }}"></i>{{ UserAgent::BUCKETS[$k] }}: <b>{{ fa($n) }}</b></span>@endforeach</div>@endif
@if ($devices['unknown'])<p class="hint sm">«نامشخص» سفارش‌هایی هستند که پیش از فعال شدن ثبت دستگاه در سایت گرفته شده‌اند.</p>@endif
@if (! $devTotal){!! $empty('phone') !!}@endif
</div>

{{-- provinces --}}
<div class="card accent tone-c6" id="provinces"><div class="card-head"><h2>@include('admin._icon', ['i' => 'pin'])استان‌های پرسفارش</h2><span class="muted sm">۷ استان اول</span></div>
@forelse ($provinces as $i => $p)<div class="rank-row"><span class="rank">{{ fa($i + 1) }}</span><span class="pn">{{ $p->p ?: 'نامشخص' }}</span><div class="bar"><i style="width:{{ round($p->c * 100 / $provMax) }}%"></i></div><b class="nowrap">{{ fa($p->c) }} <small>سفارش</small></b><small class="muted nowrap pp">{{ fa($pct($p->c, $orders)) }}٪</small></div>
@empty{!! $empty('pin') !!}@endforelse
</div>
</div>

<div class="dash-two">
{{-- 2. top products --}}
<div class="card accent tone-c2" id="products"><div class="card-head"><h2>@include('admin._icon', ['i' => 'award'])محصولات پرفروش</h2><span class="muted sm">بر اساس تعداد فروش</span></div>
@forelse ($products as $i => $p)<div class="rank-row prod"><span class="rank">{{ fa($i + 1) }}</span><span class="pn" title="{{ $p->n }}">{{ $p->n }}</span><div class="bar alt"><i style="width:{{ round($p->q * 100 / $prodMax) }}%"></i></div><b class="nowrap">{{ fa($p->q) }} <small>عدد</small></b><small class="muted nowrap pp">{{ toman($p->s) }}</small></div>
@empty{!! $empty('award') !!}@endforelse
</div>

{{-- 2b. top categories --}}
<div class="card accent tone-c4" id="categories"><div class="card-head"><h2>@include('admin._icon', ['i' => 'folder'])سهم دسته‌ها از فروش</h2><span class="muted sm">{{ toman($categories['total']) }}</span></div>
@if ($categories['rows']->isNotEmpty())
<div class="stack tall" role="img" aria-label="سهم دسته‌ها">@foreach ($categories['rows'] as $i => $c)@if ($c->s)<i class="bg-{{ ! empty($c->other) ? 'cm' : $catColors[$i] }}" style="width:{{ $c->s * 100 / max(1, $categories['total']) }}%" title="{{ $c->n ?: 'بدون دسته' }}"></i>@endif @endforeach</div>
@foreach ($categories['rows'] as $i => $c)<div class="list-row"><span><i class="dot bg-{{ ! empty($c->other) ? 'cm' : $catColors[$i] }}"></i>{{ $c->n ?: 'بدون دسته' }}</span><span class="nowrap"><b>{{ fa($pct($c->s, $categories['total'])) }}٪</b> <small class="muted">· {{ toman($c->s) }} · {{ fa($c->q) }} عدد</small></span></div>@endforeach
@else{!! $empty('folder') !!}@endif
</div>
</div>

<div class="dash-two">
{{-- 4. traffic sources --}}
<div class="card accent tone-c5" id="sources"><div class="card-head"><h2>@include('admin._icon', ['i' => 'external'])خریداران از کجا آمدند؟</h2><span class="muted sm">اولین ورود به سایت</span></div>
@forelse ($sources as $k => $s)<div class="src-row"><span class="pn"><i class="dot bg-{{ $srcColor[$k] }}"></i>{{ TrafficSource::LABELS[$k] }}</span><div class="bar"><i class="bg-{{ $srcColor[$k] }}" style="width:{{ round($s['c'] * 100 / $srcMax) }}%"></i></div><b class="nowrap">{{ fa($s['c']) }} <small>سفارش</small></b><small class="muted nowrap pp">{{ toman($s['s']) }}</small></div>
@empty{!! $empty('external') !!}@endforelse
@if ($sources)<p class="hint sm">«مستقیم» یعنی آدرس را تایپ کرده، از ذخیره‌شده‌ها یا از پیام‌رسانی آمده که منبع را نمی‌فرستد. برای دیدن نتیجه هر تبلیغ، به لینک‌هایش <span class="ltr">?utm_source=instagram</span> اضافه کنید.</p>@endif
</div>

{{-- 3. new vs returning --}}
<div class="card accent tone-c7" id="customers"><div class="card-head"><h2>@include('admin._icon', ['i' => 'users'])مشتری جدید و برگشتی</h2><span class="muted sm">{{ fa($custTotal) }} خریدار</span></div>
@if ($custTotal)
<div class="split">
<div class="split-box tone-c1"><b>{{ fa($customers['new']) }}</b><span>مشتری جدید</span><small>اولین خریدشان در همین بازه بود · {{ fa($customers['newOrders']) }} سفارش</small></div>
<div class="split-box tone-c7"><b>{{ fa($customers['returning']) }}</b><span>مشتری برگشتی</span><small>قبلاً هم خرید کرده بودند · {{ fa($customers['retOrders']) }} سفارش</small></div>
</div>
<div class="split-label"><span>سهم از فروش</span></div>
<div class="stack tall" role="img" aria-label="سهم فروش مشتری جدید و برگشتی">@if ($customers['newSales'])<i class="bg-c1" style="width:{{ $customers['newSales'] * 100 / max(1, $custSales) }}%"></i>@endif @if ($customers['retSales'])<i class="bg-c7" style="width:{{ $customers['retSales'] * 100 / max(1, $custSales) }}%"></i>@endif</div>
<div class="legend"><span><i class="dot bg-c1"></i>جدید: <b>{{ fa($pct($customers['newSales'], $custSales)) }}٪</b> · {{ toman($customers['newSales']) }}</span><span><i class="dot bg-c7"></i>برگشتی: <b>{{ fa($pct($customers['retSales'], $custSales)) }}٪</b> · {{ toman($customers['retSales']) }}</span></div>
@else{!! $empty('users') !!}@endif
</div>
</div>

<div class="dash-two">
{{-- 5. funnel --}}
<div class="card accent tone-c3" id="funnel"><div class="card-head"><h2>@include('admin._icon', ['i' => 'sliders'])قیف فروش</h2><span class="muted sm">از بازدید تا پرداخت</span></div>
@foreach ($funnel['steps'] as $i => $s)
<div class="fn-step fn-{{ $i }}"><div class="fn-bar"><i style="width:{{ max(3, round($s['n'] * 100 / $funnelTop)) }}%"></i></div><span>{{ $s['label'] }}@if ($i > 0 && $funnel['steps'][0]['n']) <small class="muted">· {{ fa(number_format($s['n'] * 100 / $funnel['steps'][0]['n'], 1)) }}٪ بازدیدکننده‌ها</small>@endif</span><b>{{ fa($s['n']) }}</b></div>
@endforeach
<div class="fn-foot">
@if (staff_can('carts.view'))<a class="mini-stat warn" href="{{ route('admin.carts.index') }}">@else<div class="mini-stat warn">@endif<span>@include('admin._icon', ['i' => 'cart', 'px' => 18])سبد رهاشده در این بازه</span><b>{{ fa($funnel['abandoned']) }} سبد · {{ toman($funnel['abandonedValue']) }}</b>@if (staff_can('carts.view'))</a>@else</div>@endif
<div class="mini-stat"><span>@include('admin._icon', ['i' => 'clock', 'px' => 18])سفارش پرداخت‌نشده</span><b>{{ fa($funnel['unpaid']) }}</b></div>
</div>
</div>

{{-- 6. coupons --}}
<div class="card accent tone-c8" id="coupons"><div class="card-head"><h2>@include('admin._icon', ['i' => 'tag'])کدهای تخفیف</h2>@if (staff_can('discounts.manage'))<a href="{{ route('admin.discounts.index') }}">مدیریت ←</a>@endif</div>
@if ($coupons['rows']->isNotEmpty())
<div class="coupon-sum"><div><b>{{ fa($coupons['orders']) }}</b><span>سفارش با کد تخفیف ({{ fa($pct($coupons['orders'], $orders)) }}٪)</span></div><div><b>{{ toman($coupons['discount']) }}</b><span>جمع تخفیف داده‌شده</span></div></div>
<div class="tw"><table><thead><tr><th>کد</th><th>استفاده</th><th>تخفیف</th><th class="hide-m">فروش با این کد</th></tr></thead><tbody>@foreach ($coupons['rows'] as $c)<tr><td><span class="b b-info ltr">{{ $c->code }}</span></td><td class="num">{{ fa($c->c) }}</td><td class="num nowrap">{{ toman($c->d) }}</td><td class="num nowrap hide-m">{{ toman($c->s) }}</td></tr>@endforeach</tbody></table></div>
@else{!! $empty('tag', 'در این بازه کد تخفیفی استفاده نشده') !!}@endif
</div>
</div>

{{-- 7. weekday x hour heatmap --}}
<div class="card accent tone-c7" id="heatmap"><div class="card-head"><h2>@include('admin._icon', ['i' => 'clock'])چه روز و ساعتی بیشتر خرید می‌کنند؟</h2>@if ($best)<span class="muted sm">پرسفارش‌ترین: <b>{{ DashboardStats::WEEKDAYS[$best[0]] }} ساعت {{ fa($best[1] * $blockH) }} تا {{ fa(($best[1] + 1) * $blockH) }}</b></span>@endif</div>
@if ($orders)
<div class="heat" role="table" aria-label="تعداد سفارش در هر روز هفته و بازه ساعت">
<div class="hrow head" role="row"><span role="columnheader"></span>@for ($b = 0; $b < DashboardStats::BLOCKS; $b++)<span role="columnheader">{{ fa($b * $blockH) }}–{{ fa(($b + 1) * $blockH) }}</span>@endfor</div>
@foreach ($heat as $wd => $row)<div class="hrow" role="row"><span class="hday" role="rowheader">{{ DashboardStats::WEEKDAYS[$wd] }}</span>@foreach ($row as $b => $n)<span role="cell" class="hc h{{ $n ? min(5, (int) ceil($n * 5 / $heatMax)) : 0 }}" title="{{ DashboardStats::WEEKDAYS[$wd] }} ساعت {{ fa($b * $blockH) }} تا {{ fa(($b + 1) * $blockH) }}: {{ fa($n) }} سفارش">{{ $n ? fa($n) : '' }}</span>@endforeach</div>@endforeach
</div>
<div class="heat-legend"><span>کم</span>@for ($h = 1; $h <= 5; $h++)<i class="hc h{{ $h }}"></i>@endfor<span>زیاد</span><small class="muted">· بهترین زمان برای ارسال پیامک تبلیغاتی و انتشار پست کمی قبل از ساعت‌های پررنگ است.</small></div>
@else{!! $empty('clock') !!}@endif
</div>

<script>
// live clock on Tehran time; uses the server's time so a wrong clock on this computer does not matter
(function () {
  var box = document.getElementById('now-card'); if (!box || !window.Intl) { return; }
  var tz = box.dataset.tz, skew = Number(box.dataset.now) - Date.now();
  var clock = box.querySelector('[data-clock]'), date = box.querySelector('[data-date]');
  var fT, fD;
  try {
    fT = new Intl.DateTimeFormat('fa-IR', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
    fD = new Intl.DateTimeFormat('fa-IR-u-ca-persian-nu-arabext', { timeZone: tz, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  } catch (e) { return; }
  function part(parts, t) { for (var i = 0; i < parts.length; i++) { if (parts[i].type === t) { return parts[i].value; } } return ''; }
  function tick() {
    var d = new Date(Date.now() + skew), p = fT.formatToParts(d), q = fD.formatToParts(d);
    clock.textContent = part(p, 'hour') + ':' + part(p, 'minute') + ':' + part(p, 'second');
    var y = part(q, 'year').replace(/\s*ه\.?\s*ش\.?/, '');
    if (y) { date.textContent = part(q, 'weekday') + ' ' + part(q, 'day') + ' ' + part(q, 'month') + ' ' + y; }
    setTimeout(tick, 1000 - (Date.now() + skew) % 1000 + 5);
  }
  tick();
})();
</script>
@endsection
