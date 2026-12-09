{{-- site visits for the selected range: page views, unique visitors, trend, top pages, devices --}}
@php
    $vTop = max(1, (int) collect($visits['trend'])->max('v'));
    $vStep = max(1, (int) ceil(count($visits['trend']) / 16));
    $vPageMax = max(1, (int) collect($visits['pages'])->max('n'));
    $vDev = $visits['mobile'] + $visits['desktop'];
    $per = $visits['visitors'] ? $visits['views'] / $visits['visitors'] : 0;
    $prevPer = $visits['prevVisitors'] ? $visits['prevViews'] / $visits['prevVisitors'] : 0;
@endphp
<div class="card accent tone-c1" id="visits"><div class="card-head"><h2>@include('admin._icon', ['i' => 'eye'])بازدید سایت {{ $rangeName }}</h2>
<span class="live" title="بازدیدکننده‌های یکتا در ۵ دقیقه گذشته"><i></i>{{ fa($visits['online']) }} نفر آنلاین</span></div>
<div class="v-tiles">
<div class="v-tile tone-c1"><span>بازدیدکننده یکتا</span><b>{{ fa(number_format($visits['visitors'])) }}</b>{!! $chip($delta($visits['visitors'], $visits['prevVisitors'])) !!}</div>
<div class="v-tile tone-c7"><span>بازدید صفحه</span><b>{{ fa(number_format($visits['views'])) }}</b>{!! $chip($delta($visits['views'], $visits['prevViews'])) !!}</div>
<div class="v-tile tone-c3"><span>صفحه برای هر بازدیدکننده</span><b>{{ $visits['visitors'] ? fa(number_format($per, 1)) : '—' }}</b>{!! $chip($delta($visits['visitors'] ? round($per, 1) : null, $visits['prevVisitors'] ? round($prevPer, 1) : null)) !!}</div>
<div class="v-tile tone-c6"><span>از موبایل</span><b>{{ $vDev ? fa($pct($visits['mobile'], $vDev)).'٪' : '—' }}</b><small class="muted">{{ fa($visits['mobile']) }} موبایل · {{ fa($visits['desktop']) }} کامپیوتر</small></div>
</div>
@if ($visits['views'])
<div class="dash-two v-two">
<div>
<div class="v-legend"><span><i class="dot bg-c7"></i>بازدید صفحه</span><span><i class="dot bg-c1"></i>بازدیدکننده یکتا</span>@if ($trendUnit === 'hour')<span class="muted">محور پایین: ساعت شبانه‌روز به وقت تهران (۰ = نیمه‌شب)</span>@endif</div>
<div class="trend v-trend" role="img" aria-label="روند بازدید">
<div class="trend-max">{{ fa(number_format($vTop)) }}</div>
<div class="trend-bars">@foreach ($visits['trend'] as $i => $t)<div class="tb" tabindex="0" data-tip="{{ $t['tip'] }} · {{ fa($t['u']) }} بازدیدکننده · {{ fa($t['v']) }} بازدید"><i class="vv" style="height:{{ $t['v'] ? max(2, round($t['v'] * 100 / $vTop)) : 0 }}%"></i><i class="vu" style="height:{{ $t['u'] ? max(2, round($t['u'] * 100 / $vTop)) : 0 }}%"></i><small>{{ $i % $vStep === 0 ? $t['label'] : '' }}</small></div>@endforeach</div>
</div>
</div>
<div>
<div class="split-label"><span>پربازدیدترین صفحه‌ها</span></div>
@foreach ($visits['pages'] as $i => $p)<div class="rank-row"><span class="rank">{{ fa($i + 1) }}</span><a class="pn" href="{{ url($p['path']) }}" target="_blank" rel="noopener" title="{{ $p['path'] }}">{{ $p['label'] }}</a><div class="bar"><i class="bg-c7" style="width:{{ round($p['n'] * 100 / $vPageMax) }}%"></i></div><b class="nowrap">{{ fa(number_format($p['n'])) }}</b></div>@endforeach
</div>
</div>
<p class="hint sm">هر مرورگر یک «بازدیدکننده یکتا» حساب می‌شود. یک بازدید فقط وقتی شمرده می‌شود که صفحه واقعاً در مرورگر باز و دیده شود؛ ربات‌ها، اسکنرها، موتورهای جستجو، پیش‌نمایش لینک در پیام‌رسان‌ها و بازدید خود شما و همکاران (وقتی وارد پنل هستید) شمرده نمی‌شوند. آی‌پی کامل بازدیدکننده‌ها ذخیره نمی‌شود.</p>
@else{!! $empty('eye', 'در این بازه بازدیدی ثبت نشده') !!}@endif
</div>
