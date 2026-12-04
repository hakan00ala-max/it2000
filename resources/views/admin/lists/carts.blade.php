@extends('admin.layout')
@section('title', 'سفارش‌های ناتمام')
@section('content')
<h1>سفارش‌های ناتمام (سبدهای رهاشده)</h1>
<div class="tools"><a class="btn sm out" href="{{ route('admin.carts.index') }}">همه</a><a class="btn sm out" href="{{ route('admin.carts.index', ['f' => 'new']) }}">پیگیری‌نشده</a></div>
<div class="tw"><table><tr><th>مشتری</th><th>کالاها</th><th>جمع</th><th>آخرین فعالیت</th><th>پیگیری</th></tr>
@forelse ($carts as $c)@php($sum = $c->items->sum(fn ($i) => $i->quantity * ($i->product?->currentPrice() ?? 0)))
<tr><td><a href="{{ route('admin.customers.show', $c->customer_id) }}"><span class="ltr">{{ fa($c->customer?->mobile) }}</span></a> {{ $c->customer?->first_name }}</td>
<td>@foreach ($c->items as $i){{ $i->product?->name }} × {{ fa($i->quantity) }}<br>@endforeach</td><td>{{ toman($sum) }}</td><td>{{ jd($c->last_activity_at) }}</td>
<td><form method="POST" action="{{ route('admin.carts.followup', $c->id) }}" style="display:flex;gap:4px">@csrf<select name="followup_status"><option value="none" @selected($c->followup_status === 'none')>پیگیری‌نشده</option><option value="followed_up" @selected($c->followup_status === 'followed_up')>تماس گرفته شد</option><option value="purchased" @selected($c->followup_status === 'purchased')>خرید کرد</option></select><button class="btn sm">ثبت</button></form></td></tr>
@empty<tr><td colspan="5">موردی نیست.</td></tr>@endforelse</table></div>{{ $carts->links() }}
@endsection
