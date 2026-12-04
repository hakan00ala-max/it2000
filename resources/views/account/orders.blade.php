@extends('account.layout')
@section('account')
<div class="card"><h1 class="h1">سفارش‌های من</h1>@include('account._orders')<div style="margin-top:10px">{{ $orders->links() }}</div></div>
@endsection
