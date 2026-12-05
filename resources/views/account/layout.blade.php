@extends('shop.layout')
@section('title', 'حساب کاربری')
@section('content')
<main class="wrap"><div class="acc-grid">
<nav class="card acc-menu" aria-label="منوی حساب کاربری">
@foreach (['account' => 'داشبورد', 'account.orders' => 'سفارش‌های من', 'account.addresses' => 'آدرس‌ها', 'account.profile' => 'اطلاعات حساب'] as $r => $label)
@php($on = $r === 'account' ? request()->routeIs('account') : request()->routeIs($r.'*'))
<a href="{{ route($r) }}" class="{{ $on ? 'on' : '' }}" @if ($on) aria-current="page" @endif>{{ $label }}</a>
@endforeach
<form method="POST" action="{{ route('logout') }}">@csrf<button class="btn sm red block" type="submit">خروج از حساب</button></form></nav>
<section style="min-width:0">@yield('account')</section></div></main>
@endsection
