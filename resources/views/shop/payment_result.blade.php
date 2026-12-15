@extends('shop.layout')
@section('title', 'نتیجه پرداخت')
@section('content')
<main class="wrap"><div class="card" style="max-width:640px;margin:0 auto;text-align:center;display:flex;flex-direction:column;gap:12px">
@if ($order->payment_status === 'paid' && $order->payment_issue)
<div class="result-ic bad" aria-hidden="true"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 7v6M12 17h.01"/></svg></div><h1 style="margin:0;color:var(--c-danger-600)">پرداخت دریافت شد، ولی سفارش نیاز به بررسی دارد</h1>
<div class="alert err" role="alert">{{ $order->paymentIssueText() }}</div>
<p>شماره سفارش: <b>{{ $order->order_number }}</b> · مبلغ پرداختی: <b>{{ toman($order->grand_total) }}</b></p>
@elseif ($order->payment_status === 'paid')
<div class="result-ic ok" aria-hidden="true"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div><h1 style="margin:0;color:var(--c-success-700)">پرداخت با موفقیت انجام شد</h1>
<p>سفارش شما با شماره <b>{{ $order->order_number }}</b> ثبت شد. مبلغ پرداختی: <b>{{ toman($order->grand_total) }}</b></p>
<p class="muted">هزینه ارسال هنگام تحویل کالا (پس‌کرایه) پرداخت می‌شود.</p>
@else
<div class="result-ic bad" aria-hidden="true"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 7v6M12 17h.01"/></svg></div><h1 style="margin:0;color:var(--c-danger-600)">پرداخت انجام نشد</h1>
<p>سفارش <b>{{ $order->order_number }}</b> هنوز پرداخت نشده است. اگر مبلغی از حساب شما کم شده، تا ۷۲ ساعت به حساب برمی‌گردد یا با پشتیبانی تماس بگیرید.</p>
@if (! $order->isPayable())<p class="alert err" role="alert">{{ $order->status === 'pending_payment' ? \App\Models\Order::EXPIRED_TEXT : 'این سفارش دیگر قابل پرداخت نیست.' }}</p>@elseif (\App\Support\SiteSwitch::paymentsPaused())@include('shop._payments_paused', ['compact' => true])@else<form method="POST" action="{{ route('account.orders.pay', $order->order_number) }}">@csrf<button class="btn" type="submit">تلاش دوباره برای پرداخت</button></form>@endif
@endif
<a class="btn out" href="{{ route('account.orders.show', $order->order_number) }}">مشاهده سفارش</a>
</div></main>
@endsection
