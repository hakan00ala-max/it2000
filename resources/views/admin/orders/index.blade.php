@extends('admin.layout')
@section('title', 'سفارش‌ها')
@section('content')
<div class="page-head"><div><h1>سفارش‌ها</h1><p class="sub">{{ fa($orders->total()) }} سفارش</p></div></div>
<div class="tools"><form method="GET" role="search"><input name="q" value="{{ $q }}" placeholder="شماره سفارش / نام / موبایل" aria-label="جستجوی سفارش">
<select name="status" aria-label="وضعیت" onchange="this.form.submit()"><option value="">همه وضعیت‌ها</option>@foreach (\App\Models\Order::STATUSES as $k => [$t])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $t }}</option>@endforeach</select><button class="btn sm">جستجو</button>@if (request()->filled('q') || request()->filled('status'))<a class="btn sm ghost" href="{{ route('admin.orders.index') }}">حذف فیلترها</a>@endif</form></div>
<div class="tw"><table><thead><tr><th>شماره</th><th>مشتری</th><th class="hide-m">تاریخ</th><th>مبلغ</th><th class="hide-m">پرداخت</th><th>وضعیت</th><th><span class="sr">عملیات</span></th></tr></thead><tbody>
@forelse ($orders as $o)<tr><td><a class="ref ltr" href="{{ route('admin.orders.show', $o->id) }}">{{ $o->order_number }}</a></td><td>{{ $o->ship_receiver_name }}<br><small class="ltr">{{ fa($o->customer?->mobile) }}</small></td><td class="nowrap hide-m">{{ jd($o->created_at) }}</td><td class="num nowrap">{{ toman($o->grand_total) }}</td>
<td class="hide-m"><span class="b {{ ['paid' => 'b-ok', 'failed' => 'b-bad', 'refunded' => 'b-gray'][$o->payment_status] ?? 'b-warn' }}">{{ ['unpaid' => 'پرداخت‌نشده', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'refunded' => 'بازپرداخت'][$o->payment_status] }}</span></td>
<td><span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></td><td class="act"><a class="btn sm out" href="{{ route('admin.orders.show', $o->id) }}">@include('admin._icon', ['i' => 'eye', 'px' => 16])مشاهده</a></td></tr>@empty<tr><td class="empty-cell" colspan="7"><div class="empty"><div class="ei">@include('admin._icon', ['i' => 'inbox', 'px' => 28])</div><b>سفارشی پیدا نشد</b><p>@if (request()->filled('q') || request()->filled('status'))با این فیلترها سفارشی نیست.@else هنوز سفارشی ثبت نشده است.@endif</p></div></td></tr>@endforelse</tbody></table></div>
{{ $orders->links() }}
@endsection
