@extends('admin.layout')
@section('title', 'گزارش‌ها')
@section('content')
<h1>گزارش‌های ۳۰ روز اخیر</h1>
<div class="stats"><div class="stat hero"><span class="si">@include('admin._icon', ['i' => 'wallet', 'px' => 24])</span><span class="st"><b>{{ toman($total) }}</b><span>جمع فروش</span></span></div><div class="stat"><span class="si t-ok">@include('admin._icon', ['i' => 'receipt', 'px' => 24])</span><span class="st"><b>{{ fa($orders) }}</b><span>تعداد سفارش پرداخت‌شده</span></span></div><div class="stat"><span class="si t-warn">@include('admin._icon', ['i' => 'cart', 'px' => 24])</span><span class="st"><b>{{ fa($abandoned) }}</b><span>سبد رهاشده</span></span></div></div>
<div class="card"><h2>@include('admin._icon', ['i' => 'chart'])فروش روزانه</h2><div class="tw"><table>@foreach ($days as $d)<tr><td class="nowrap" style="width:70px">{{ $d['label'] }}</td><td style="width:60%"><div class="bar"><i style="width:{{ round($d['sum'] / $max * 100) }}%"></i></div></td><td class="num nowrap">{{ toman($d['sum']) }}</td><td class="nowrap muted">{{ fa($d['count']) }} سفارش</td></tr>@endforeach</table></div></div>
<div class="grid2">
<div class="card"><h2>@include('admin._icon', ['i' => 'trend'])پرفروش‌ترین محصولات</h2>@forelse ($top as $t)<div class="list-row"><span>{{ $t->n }}</span><b>{{ fa($t->q) }} عدد · {{ toman($t->s) }}</b></div>@empty<p class="hint">هنوز داده‌ای ثبت نشده.</p>@endforelse</div>
<div class="card"><h2>@include('admin._icon', ['i' => 'receipt'])وضعیت سفارش‌ها (کل)</h2>@foreach ($statuses as $s => $c)<div class="list-row"><span>{{ \App\Models\Order::STATUSES[$s][0] ?? $s }}</span><b>{{ fa($c) }}</b></div>@endforeach</div>
<div class="card"><h2>@include('admin._icon', ['i' => 'eye'])بازدید سایت</h2>@forelse ($views->take(-10) as $v)<div class="list-row"><span>{{ jd($v->d, 'm/d') }}</span><b>{{ fa($v->v) }} بازدید · {{ fa($v->u) }} بازدیدکننده</b></div>@empty<p class="hint">هنوز داده‌ای ثبت نشده.</p>@endforelse</div>
<div class="card"><h2>@include('admin._icon', ['i' => 'external'])منابع ورود و کلیک‌ها</h2>@foreach ($sources as $s)<div class="list-row"><span class="ltr">{{ $s->r }}</span><b>{{ fa($s->c) }}</b></div>@endforeach<hr>@foreach ($clicks as $c)<div class="list-row"><span>{{ ['call_click' => 'کلیک روی تلفن', 'map_google' => 'گوگل‌مپ', 'map_neshan' => 'نشان', 'map_balad' => 'بلد', 'share_click' => 'اشتراک‌گذاری', 'share_copy' => 'کپی لینک'][$c->event] ?? $c->event }}</span><b>{{ fa($c->c) }}</b></div>@endforeach</div>
</div>
@endsection
