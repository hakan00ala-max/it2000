@extends('admin.layout')
@section('title', 'داشبورد')
@section('content')
<div class="page-head"><div><h1>سلام {{ auth('staff')->user()->name }}</h1><p class="sub">خلاصه وضعیت امروز فروشگاه · {{ jd(now(), 'Y/m/d') }}</p></div>
@if (staff_can('orders.view'))<a class="btn out" href="{{ route('admin.orders.index') }}">@include('admin._icon', ['i' => 'receipt', 'px' => 18])همه سفارش‌ها</a>@endif</div>
<div class="stats">
<div class="stat hero"><span class="si">@include('admin._icon', ['i' => 'wallet', 'px' => 24])</span><span class="st"><b>{{ toman($todaySales) }}</b><span>فروش امروز</span></span></div>
<div class="stat"><span class="si t-ok">@include('admin._icon', ['i' => 'receipt', 'px' => 24])</span><span class="st"><b>{{ fa($todayOrders) }}</b><span>سفارش پرداخت‌شده امروز</span></span></div>
<div class="stat"><span class="si t-violet">@include('admin._icon', ['i' => 'trend', 'px' => 24])</span><span class="st"><b>{{ toman($monthSales) }}</b><span>فروش ۳۰ روز اخیر</span></span></div>
<a class="stat" href="{{ route('admin.orders.index', ['status' => 'paid']) }}"><span class="si">@include('admin._icon', ['i' => 'box', 'px' => 24])</span><span class="st"><b>{{ fa($toProcess) }}</b><span>سفارش در انتظار پردازش</span></span><span class="go">مشاهده ←</span></a>
<div class="stat"><span class="si t-warn">@include('admin._icon', ['i' => 'clock', 'px' => 24])</span><span class="st"><b>{{ fa($unpaid) }}</b><span>سفارش پرداخت‌نشده (۲۴ ساعت)</span></span></div>
@if (staff_can('comments.moderate'))<a class="stat" href="{{ route('admin.comments.index') }}"><span class="si t-violet">@include('admin._icon', ['i' => 'chat', 'px' => 24])</span><span class="st"><b>{{ fa($pendingComments) }}</b><span>نظر در انتظار تایید</span></span><span class="go">بررسی ←</span></a>@endif
@if (staff_can('carts.view'))<a class="stat" href="{{ route('admin.carts.index', ['f' => 'new']) }}"><span class="si t-warn">@include('admin._icon', ['i' => 'cart', 'px' => 24])</span><span class="st"><b>{{ fa($abandoned) }}</b><span>سبد رهاشده برای پیگیری</span></span><span class="go">پیگیری ←</span></a>@endif
<div @class(['stat', 'alert' => $outOfStock > 0])><span class="si t-bad">@include('admin._icon', ['i' => 'alert', 'px' => 24])</span><span class="st"><b>{{ fa($outOfStock) }}</b><span>محصول ناموجود</span></span></div>
</div>
<div class="dash-grid">
<div class="card"><div class="card-head"><h2>@include('admin._icon', ['i' => 'receipt'])آخرین سفارش‌ها</h2>@if (staff_can('orders.view'))<a href="{{ route('admin.orders.index') }}">همه ←</a>@endif</div>
@if ($latest->isEmpty())<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'inbox', 'px' => 24])</div><b>هنوز سفارشی ثبت نشده</b><p>سفارش‌های جدید اینجا نمایش داده می‌شوند.</p></div>
@else<div class="tw"><table><thead><tr><th>شماره</th><th class="hide-m">مشتری</th><th>مبلغ</th><th>وضعیت</th></tr></thead><tbody>@foreach ($latest as $o)<tr><td><a class="ref ltr" href="{{ route('admin.orders.show', $o->id) }}">{{ $o->order_number }}</a></td><td class="hide-m">{{ $o->ship_receiver_name }}</td><td class="num nowrap">{{ toman($o->grand_total) }}</td><td><span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></td></tr>@endforeach</tbody></table></div>@endif
</div>
<div class="card"><div class="card-head"><h2>@include('admin._icon', ['i' => 'alert'])کم‌موجودی‌ها</h2>@if (staff_can('products.view'))<a href="{{ route('admin.products.index', ['stock' => 'low']) }}">همه ←</a>@endif</div>
@forelse ($low as $p)<div class="list-row"><span>{{ $p->name }}</span><span class="b b-warn">{{ fa($p->stock_quantity) }} عدد</span></div>
@empty<div class="empty sm"><div class="ei">@include('admin._icon', ['i' => 'check', 'px' => 24])</div><b>همه چیز مرتب است</b><p>همه محصولات موجودی کافی دارند.</p></div>@endforelse</div>
</div>
@endsection
