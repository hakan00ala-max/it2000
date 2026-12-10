@extends('shop.layout')
@section('title', 'درگاه آزمایشی')
@section('content')
<main class="wrap"><div class="card" style="max-width:520px;margin:0 auto;text-align:center;display:flex;flex-direction:column;gap:12px">
<h1 style="margin:0">درگاه پرداخت آزمایشی</h1><p style="color:var(--color-text-muted)">فقط برای تست روی کامپیوتر خودتان. در سایت واقعی این صفحه وجود ندارد.</p>
<a class="btn" href="{{ route('payment.callback', ['code' => 'test', 'authority' => $authority, 'status' => 'OK']) }}">پرداخت موفق</a>
<a class="btn red" href="{{ route('payment.callback', ['code' => 'test', 'authority' => $authority, 'status' => 'NOK']) }}">پرداخت ناموفق</a>
<a class="btn ghost" href="{{ route('payment.callback', ['code' => 'test', 'authority' => $authority, 'status' => 'CANCEL']) }}">انصراف از پرداخت</a>
</div></main>
@endsection
