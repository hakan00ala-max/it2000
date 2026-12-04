@extends('shop.layout')
@section('title', 'نتیجه پرداخت')
@section('content')
<main class="wrap"><div class="card" style="max-width:640px;margin:0 auto;text-align:center;display:flex;flex-direction:column;gap:12px">
@if ($order->payment_status === 'paid')
<div style="font-size:56px">✅</div><h1 style="margin:0;color:#166534">پرداخت با موفقیت انجام شد</h1>
<p>سفارش شما با شماره <b>{{ $order->order_number }}</b> ثبت شد. مبلغ پرداختی: <b>{{ toman($order->grand_total) }}</b></p>
<p style="color:#4a5568">هزینه ارسال هنگام تحویل کالا (پس‌کرایه) پرداخت می‌شود.</p>
@else
<div style="font-size:56px">⚠️</div><h1 style="margin:0;color:#be123c">پرداخت انجام نشد</h1>
<p>سفارش <b>{{ $order->order_number }}</b> هنوز پرداخت نشده است. اگر مبلغی از حساب شما کم شده، تا ۷۲ ساعت به حساب برمی‌گردد یا با پشتیبانی تماس بگیرید.</p>
<form method="POST" action="{{ route('account.orders.pay', $order->order_number) }}">@csrf<button class="btn" type="submit">تلاش دوباره برای پرداخت</button></form>
@endif
<a class="btn out" href="{{ route('account.orders.show', $order->order_number) }}">مشاهده سفارش</a>
</div></main>
@endsection
