@extends('admin.layout')
@section('title', 'سفارش‌های ناتمام')
@section('content')
<h1>سفارش‌های ناتمام (سبدهای رهاشده)</h1>
<div class="tools"><nav class="seg" aria-label="فیلتر"><a @class(['on' => request('f') !== 'new']) href="{{ route('admin.carts.index') }}">همه</a><a @class(['on' => request('f') === 'new']) href="{{ route('admin.carts.index', ['f' => 'new']) }}">پیگیری‌نشده</a></nav></div>
<div class="tw"><table><thead><tr><th>مشتری</th><th>کالاها</th><th>جمع</th><th>آخرین فعالیت</th><th>پیگیری</th></tr></thead><tbody>
@forelse ($carts as $c)@php($sum = $c->items->sum(fn ($i) => $i->quantity * ($i->product?->currentPrice() ?? 0)))
<tr><td><a href="{{ route('admin.customers.show', $c->customer_id) }}"><span class="ltr">{{ fa($c->customer?->mobile) }}</span></a> {{ $c->customer?->first_name }}</td>
<td>@foreach ($c->items as $i){{ $i->product?->name }} × {{ fa($i->quantity) }}<br>@endforeach</td><td>{{ toman($sum) }}</td><td>{{ jd($c->last_activity_at) }}</td>
<td><form method="POST" action="{{ route('admin.carts.followup', $c->id) }}" class="inline-form">@csrf<select name="followup_status" aria-label="وضعیت پیگیری"><option value="none" @selected($c->followup_status === 'none')>پیگیری‌نشده</option><option value="followed_up" @selected($c->followup_status === 'followed_up')>تماس گرفته شد</option><option value="purchased" @selected($c->followup_status === 'purchased')>خرید کرد</option></select><button class="btn sm">ثبت</button></form></td></tr>
@empty<tr><td class="empty-cell" colspan="5"><div class="empty"><div class="ei">@include('admin._icon', ['i' => 'cart', 'px' => 28])</div><b>سبد رهاشده‌ای نیست</b><p>سبدهایی که مشتری خرید را تمام نکرده اینجا نمایش داده می‌شوند.</p></div></td></tr>@endforelse</tbody></table></div>{{ $carts->links() }}
@endsection
