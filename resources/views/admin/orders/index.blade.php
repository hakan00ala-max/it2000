@extends('admin.layout')
@section('title', 'سفارش‌ها')
@section('content')
<h1>سفارش‌ها</h1>
<form class="tools" method="GET"><input name="q" value="{{ $q }}" placeholder="شماره سفارش / نام / موبایل">
<select name="status" onchange="this.form.submit()"><option value="">همه وضعیت‌ها</option>@foreach (\App\Models\Order::STATUSES as $k => [$t])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $t }}</option>@endforeach</select><button class="btn sm">جستجو</button></form>
<div class="tw"><table><tr><th>شماره</th><th>مشتری</th><th>تاریخ</th><th>مبلغ</th><th>پرداخت</th><th>وضعیت</th><th></th></tr>
@forelse ($orders as $o)<tr><td>{{ $o->order_number }}</td><td>{{ $o->ship_receiver_name }}<br><small class="ltr">{{ fa($o->customer?->mobile) }}</small></td><td>{{ jd($o->created_at) }}</td><td>{{ toman($o->grand_total) }}</td>
<td><span class="b {{ $o->payment_status === 'paid' ? 'b-ok' : 'b-warn' }}">{{ ['unpaid' => 'پرداخت‌نشده', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'refunded' => 'بازپرداخت'][$o->payment_status] }}</span></td>
<td><span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></td><td><a class="btn sm out" href="{{ route('admin.orders.show', $o->id) }}">مشاهده</a></td></tr>@empty<tr><td colspan="7">سفارشی نیست.</td></tr>@endforelse</table></div>
{{ $orders->links() }}
@endsection
