@extends('admin.layout')
@section('title', 'داشبورد')
@section('content')
<h1>داشبورد</h1>
<div class="stats">
<div class="stat"><b>{{ fa($todayOrders) }}</b><span>سفارش پرداخت‌شده امروز</span></div>
<div class="stat"><b>{{ toman($todaySales) }}</b><span>فروش امروز</span></div>
<div class="stat"><b>{{ toman($monthSales) }}</b><span>فروش ۳۰ روز اخیر</span></div>
<a class="stat" href="{{ route('admin.orders.index', ['status' => 'paid']) }}"><b>{{ fa($toProcess) }}</b><span>سفارش در انتظار پردازش</span></a>
<div class="stat"><b>{{ fa($unpaid) }}</b><span>سفارش پرداخت‌نشده (۲۴ ساعت)</span></div>
@if (staff_can('comments.moderate'))<a class="stat" href="{{ route('admin.comments.index') }}"><b>{{ fa($pendingComments) }}</b><span>نظر در انتظار تایید</span></a>@endif
@if (staff_can('carts.view'))<a class="stat" href="{{ route('admin.carts.index', ['f' => 'new']) }}"><b>{{ fa($abandoned) }}</b><span>سبد رهاشده برای پیگیری</span></a>@endif
<div class="stat"><b>{{ fa($outOfStock) }}</b><span>محصول ناموجود</span></div>
</div>
<div class="grid2">
<div class="card"><h2>آخرین سفارش‌ها</h2><div class="tw"><table>@foreach ($latest as $o)<tr><td><a href="{{ route('admin.orders.show', $o->id) }}">{{ $o->order_number }}</a></td><td>{{ $o->ship_receiver_name }}</td><td>{{ toman($o->grand_total) }}</td><td><span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></td></tr>@endforeach</table></div></div>
<div class="card"><h2>کم‌موجودی‌ها</h2>@forelse ($low as $p)<div>{{ $p->name }} — <b>{{ fa($p->stock_quantity) }}</b> عدد</div>@empty<div style="color:#64748b">همه محصولات موجودی کافی دارند.</div>@endforelse</div>
</div>
@endsection
