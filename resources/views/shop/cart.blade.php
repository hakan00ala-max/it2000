@extends('shop.layout')
@section('title', 'سبد خرید')
@section('content')
<main class="wrap">
<h1 class="h1">سبد خرید شما</h1>
@if ($s['lines']->isEmpty())
<div class="card empty"><svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#9aa5b8" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin:0 auto 8px"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h11l2-8H6"/></svg><p style="margin:0">سبد خرید شما خالی است.</p><a class="btn" href="{{ route('home') }}">ادامه خرید</a></div>
@else
<div class="split">
<section class="stack" aria-label="کالاهای سبد">
@foreach ($s['lines'] as $l)
@php($p = $l['product'])
<article class="card cart-item {{ $l['available'] ? '' : 'off' }}">
<div class="cart-thumb">@if ($p->mainImage())<img src="{{ upload_url($p->mainImage()) }}" alt="">@else @include('shop._placeholder') @endif</div>
<div style="min-width:0"><a class="cart-name" href="{{ route('product.show', $p->slug) }}">{{ $p->name }}</a>
@if ($l['unit'] < $l['list'])<div class="old">{{ toman($l['list']) }}</div>@endif
<div class="now">{{ toman($l['unit']) }}</div>
@unless ($l['available'])<span class="tag t-bad">ناموجود (از محاسبه خارج شد)</span>@endunless
@if ($l['trimmed'])<span class="tag t-warn">تعداد به موجودی انبار کاهش یافت</span>@endif</div>
<div class="cart-actions">
@if ($l['available'])
<form method="POST" action="{{ route('cart.update', $p->id) }}">@csrf
<label class="sr-only" for="qty-{{ $p->id }}">تعداد {{ $p->name }}</label><input id="qty-{{ $p->id }}" class="qty-in" type="number" name="qty" value="{{ $l['qty'] }}" min="0" max="{{ max($l['qty'], $p->availableStock()) }}" inputmode="numeric"><button class="btn sm out" type="submit">بروزرسانی</button></form>
@endif
<form method="POST" action="{{ route('cart.remove', $p->id) }}">@csrf<button class="btn sm red" type="submit" aria-label="حذف {{ $p->name }} از سبد">حذف</button></form>
</div>
</article>
@endforeach
</section>
<aside class="card summary" aria-labelledby="sum-title">
<h2 id="sum-title">خلاصه سفارش</h2>
<div class="sum"><span>جمع قیمت کالاها</span><b>{{ toman($s['subtotal']) }}</b></div>
@if ($s['discount'])<div class="sum"><span>تخفیف کالاها</span><b class="neg">−{{ toman($s['discount']) }}</b></div>@endif
@if ($s['coupon']['amount'] ?? 0)<div class="sum"><span>کد تخفیف <span class="ltr">{{ $s['coupon']['code'] }}</span></span><b class="neg">−{{ toman($s['coupon']['amount']) }}</b></div>@endif
@if ($s['tax_enabled'])<div class="sum"><span>مالیات بر ارزش افزوده</span><b>{{ toman($s['tax']) }}</b></div>@endif
<div class="sum"><span>هزینه ارسال</span><b>پس‌کرایه</b></div>
<div class="sum total"><span>مبلغ قابل پرداخت</span><span>{{ toman($s['grand']) }}</span></div>
@unless ($s['empty'])@include('shop._coupon', ['s' => $s])@endunless
<div class="note-box" style="margin:12px 0;font-size:13px">هزینه ارسال هنگام تحویل، طبق تعرفه شرکت حمل‌کننده پرداخت می‌شود. تحویل حضوری رایگان است.</div>
@if (! $s['empty'] && \App\Support\SiteSwitch::paymentsPaused())@include('shop._payments_paused')@endif
@if ($s['empty'])<span class="btn gray block" aria-disabled="true">کالای قابل خرید در سبد نیست</span>@else<a class="btn lg block" href="{{ route('checkout') }}">ادامه و ثبت سفارش</a>@endif
</aside>
</div>
@endif
</main>
@endsection
