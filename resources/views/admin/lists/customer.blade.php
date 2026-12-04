@extends('admin.layout')
@section('title', 'مشتری')
@section('content')
<h1>{{ trim($c->first_name.' '.$c->last_name) ?: 'مشتری' }} <small class="ltr">{{ fa($c->mobile) }}</small></h1>
@if (staff_can('customers.edit'))<form method="POST" action="{{ route('admin.customers.toggle', $c->id) }}" style="margin-bottom:12px">@csrf<button class="btn sm {{ $c->status === 'active' ? 'red' : 'green' }}">{{ $c->status === 'active' ? 'مسدود کردن مشتری' : 'رفع مسدودی' }}</button></form>@endif
<div class="card"><h2>آدرس‌ها</h2>@forelse ($c->addresses as $a)<div>{{ $a->receiver_name }}: {{ $a->province }}، {{ $a->city }}، {{ $a->address }}</div>@empty—@endforelse</div>
<div class="card"><h2>سفارش‌ها</h2><div class="tw"><table>@foreach ($c->orders as $o)<tr><td>{{ $o->order_number }}</td><td>{{ jd($o->created_at) }}</td><td>{{ toman($o->grand_total) }}</td><td>{{ $o->statusTitle() }}</td><td><a href="{{ route('admin.orders.show', $o->id) }}">مشاهده</a></td></tr>@endforeach</table></div></div>
@endsection
