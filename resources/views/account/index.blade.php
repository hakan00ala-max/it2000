@extends('account.layout')
@section('account')
<div class="card"><h1 class="h1">سلام {{ trim($c->first_name.' '.$c->last_name) ?: 'مشتری گرامی' }}</h1><p>شماره موبایل: <span class="ltr">{{ fa($c->mobile) }}</span></p>
@include('account._orders', ['orders' => $orders])<p><a href="{{ route('account.orders') }}">همه سفارش‌ها</a></p></div>
@endsection
