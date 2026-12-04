@extends('shop.layout')
@section('title', 'حساب کاربری')
@section('content')
<main class="wrap"><div class="row">
<aside class="card" style="flex:0 0 240px;display:flex;flex-direction:column;gap:6px;align-self:flex-start">
<a href="{{ route('account') }}"><b>داشبورد</b></a><a href="{{ route('account.orders') }}">سفارش‌های من</a><a href="{{ route('account.addresses') }}">آدرس‌ها</a><a href="{{ route('account.profile') }}">اطلاعات حساب</a>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="btn sm gray" type="submit">خروج</button></form></aside>
<section style="flex:1 1 520px;min-width:0">@yield('account')</section></div></main>
@endsection
