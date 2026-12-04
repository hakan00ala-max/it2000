@extends('shop.layout')
@section('title', 'سبد خرید')
@section('content')
<main class="wrap">
<h1 class="h1">سبد خرید شما</h1>
@if ($s['lines']->isEmpty())
<div class="card" style="text-align:center;padding:40px">سبد خرید شما خالی است.<br><br><a class="btn" href="{{ route('home') }}">ادامه خرید</a></div>
@else
<div class="row">
<section style="flex:2 1 560px;min-width:0;display:flex;flex-direction:column;gap:14px">
@foreach ($s['lines'] as $l)
@php($p = $l['product'])
<article class="card row" style="align-items:center;padding:14px 18px;{{ $l['available'] ? '' : 'opacity:.6' }}">
<div style="width:90px;height:90px;border-radius:14px;background:radial-gradient(circle,#fff,#d6e4fb);display:flex;align-items:center;justify-content:center;flex-shrink:0">@if ($p->mainImage())<img src="{{ upload_url($p->mainImage()) }}" alt="" style="max-height:80px">@endif</div>
<div style="flex:1 1 220px;min-width:0"><a href="{{ route('product.show', $p->slug) }}" style="color:#14213d;font-weight:800">{{ $p->name }}</a>
@if ($l['unit'] < $l['list'])<div class="old">{{ toman($l['list']) }}</div>@endif
<div class="now">{{ toman($l['unit']) }}</div>
@unless ($l['available'])<span class="tag t-bad">ناموجود (از محاسبه خارج شد)</span>@endunless
@if ($l['trimmed'])<span class="tag t-warn">تعداد به موجودی انبار کاهش یافت</span>@endif</div>
@if ($l['available'])
<form method="POST" action="{{ route('cart.update', $p->id) }}" style="display:flex;gap:6px;align-items:center">@csrf
<input type="number" name="qty" value="{{ $l['qty'] }}" min="0" max="{{ $p->stock_quantity }}" aria-label="تعداد" style="width:70px;height:44px;border:2px solid #d6deec;border-radius:12px;text-align:center;font-weight:800"><button class="btn sm out" type="submit">بروزرسانی</button></form>
@endif
<form method="POST" action="{{ route('cart.remove', $p->id) }}">@csrf<button class="btn sm red" type="submit">حذف</button></form>
</article>
@endforeach
</section>
<aside class="card" style="flex:1 1 340px;min-width:0">
<h2 style="margin:0 0 12px;font-size:20px;font-weight:900;color:#0d2152">خلاصه سفارش</h2>
<div class="sum"><span>جمع قیمت کالاها</span><b>{{ toman($s['subtotal']) }}</b></div>
@if ($s['discount'])<div class="sum"><span>تخفیف</span><b style="color:#c2410c">−{{ toman($s['discount']) }}</b></div>@endif
@if ($s['tax_enabled'])<div class="sum"><span>مالیات بر ارزش افزوده</span><b>{{ toman($s['tax']) }}</b></div>@endif
<div class="sum"><span>هزینه ارسال</span><b>پس‌کرایه</b></div>
<div class="sum total"><span>مبلغ قابل پرداخت</span><span>{{ toman($s['grand']) }}</span></div>
<div style="background:#f1f5fc;border-radius:12px;padding:12px;font-size:13px;color:#4a5568;line-height:1.9;margin:12px 0">هزینه ارسال هنگام تحویل، طبق تعرفه شرکت حمل‌کننده پرداخت می‌شود. تحویل حضوری رایگان است.</div>
@if ($s['empty'])<span class="btn gray block">کالای قابل خرید در سبد نیست</span>@else<a class="btn block" href="{{ route('checkout') }}">ادامه و ثبت سفارش</a>@endif
</aside>
</div>
@endif
</main>
@endsection
