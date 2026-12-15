@extends('shop.layout')
@section('title', $p->name)
@section('description', \Illuminate\Support\Str::limit(strip_tags($p->short_description ?: $p->name), 150))
@section('meta')
<meta property="og:title" content="{{ $p->name }}">
<meta property="og:type" content="product">
<meta property="og:url" content="{{ route('product.show', $p->slug) }}">
@if ($p->mainImage())<meta property="og:image" content="{{ upload_url($p->mainImage()) }}">@endif
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p->name, 'sku' => $p->sku, 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'IRT', 'price' => $p->currentPrice(), 'availability' => $p->inStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection
@section('content')
@php($url = route('product.show', $p->slug))
<main class="wrap">
<nav class="crumbs" aria-label="مسیر صفحه"><a href="{{ route('home') }}">خانه</a><span aria-hidden="true">/</span>@if ($p->category)<a href="{{ route('category.show', $p->category->slug) }}">{{ $p->category->name }}</a><span aria-hidden="true">/</span>@endif<span aria-current="page">{{ $p->name }}</span></nav>

<section class="card product-top">
<div class="gallery">
<div class="big">
@if ($p->mainImage())<img id="bigimg" src="{{ upload_url($p->mainImage()) }}" alt="{{ $p->name }}">@else @include('shop._placeholder') @endif
@if ($p->discountPercent())<span class="sale-badge" style="font-size:16px;padding:3px 14px">{{ fa($p->discountPercent()) }}٪ تخفیف</span>@endif
</div>
@if ($p->images->count() > 1)<div class="thumbs">@foreach ($p->images->take(8) as $im)<a href="{{ upload_url($im->path) }}" data-thumb="{{ upload_url($im->path) }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="نمایش تصویر {{ fa($loop->iteration) }}"><img src="{{ upload_url($im->path) }}" alt="{{ $im->alt }}"></a>@endforeach</div>@endif
</div>

<div class="pinfo">
<div class="pmeta">
<span>{{ $p->brand?->name }} @if ($p->sku)· کد کالا: <span class="ltr">{{ $p->sku }}</span>@endif</span>
@if ($p->allow_share)
<details class="share"><summary><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 10.6l6.8-4.2M8.6 13.4l6.8 4.2"/></svg>اشتراک‌گذاری</summary>
<div class="menu">
<button type="button" data-native-share="{{ $url }}" data-title="{{ $p->name }}">اشتراک‌گذاری با برنامه‌های گوشی</button>
<a target="_blank" rel="noopener" href="https://t.me/share/url?url={{ urlencode($url) }}&text={{ urlencode($p->name) }}">ارسال در تلگرام</a>
<a target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($p->name.' '.$url) }}">ارسال در واتساپ</a>
<a target="_blank" rel="noopener" href="https://eitaa.com/share/url?url={{ urlencode($url) }}&text={{ urlencode($p->name) }}">ارسال در ایتا</a>
<button type="button" data-copy="{{ $url }}">کپی لینک محصول</button>
</div></details>
@endif
</div>
<h1 class="ptitle">{{ $p->name }}</h1>
<div>@if ($p->inStock())<span class="tag t-ok">موجود در انبار</span>@else<span class="tag t-bad">ناموجود</span>@endif @if ($avg)<span class="stars" style="margin-right:10px"><span aria-hidden="true">★</span> <span class="sr-only">امتیاز</span>{{ fa($avg) }}</span>@endif</div>

<div class="pricebox">
@if ($p->hasActiveSale())
<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center"><span class="old" style="font-size:16px"><span class="sr-only">قیمت قبل: </span>{{ toman($p->price) }}</span><span class="sale-badge" style="position:static;display:inline-block">{{ fa($p->discountPercent()) }}٪ تخفیف</span></div>
@endif
<span class="bigprice">{{ toman($p->currentPrice()) }}</span>
@if ($p->showTimer())<div class="timer-box"><span>زمان باقی‌مانده تا پایان تخفیف:</span><span data-countdown="{{ $p->sale_ends_at->toIso8601String() }}">--</span></div>@endif
</div>

@if ($p->inStock())
<form method="POST" action="{{ route('cart.add', $p->id) }}" class="buy">@csrf
<label for="qty" class="sr-only">تعداد</label><input id="qty" class="qty-in" type="number" name="qty" value="1" min="1" max="{{ $p->availableStock() }}" inputmode="numeric">
<button class="btn lg" type="submit">افزودن به سبد خرید</button>
</form>
@endif

@if ($p->warranty_months || $p->warranty_terms)
<div class="warranty"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#15803d" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg>
<div><strong>@if ($p->warranty_months)گارانتی {{ fa($p->warranty_months) }} ماهه@else شرایط گارانتی@endif</strong>@if ($p->warranty_provider)<div style="font-size:13px">شرکت گارانتی: {{ $p->warranty_provider }}</div>@endif</div></div>
@endif
<div class="note-box">هزینه ارسال به‌صورت پس‌کرایه است و توسط شرکت حمل‌کننده تعیین می‌شود.</div>
</div>
</section>

<section class="row" style="align-items:stretch">
<div class="card" style="flex:2 1 520px;min-width:0"><h2 class="h2" style="margin-bottom:12px">توضیحات محصول</h2><div class="prose">{!! nl2br(e($p->description ?: $p->short_description)) !!}</div></div>
@if ($specs->count())<div class="card" style="flex:1 1 320px;min-width:0"><h2 class="h2" style="margin-bottom:10px">مشخصات فنی</h2>@foreach ($specs as $s)<div class="spec"><span>{{ $s['k'] }}</span><b>{{ $s['v'] }}</b></div>@endforeach</div>@endif
</section>

@if ($p->warranty_terms)
<section class="card"><h2 class="h2" style="margin-bottom:10px">شرایط گارانتی</h2><ul class="prose">@foreach ($p->warrantyLines() as $line)<li>{{ $line }}</li>@endforeach</ul></section>
@endif

@if ($p->allow_comments)
<section class="card" style="display:flex;flex-direction:column;gap:14px">
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px"><h2 class="h2">نظرات کاربران</h2>@if ($avg)<b>میانگین امتیاز: <span class="stars">★ {{ fa($avg) }}</span> از ۵ ({{ fa($p->approvedComments->count()) }} نظر)</b>@endif</div>
@forelse ($p->approvedComments as $c)
<div class="cmt"><div style="display:flex;justify-content:space-between"><strong>{{ $c->author_name }}</strong><span class="stars" aria-label="امتیاز {{ fa($c->rating) }} از ۵">{{ str_repeat('★', $c->rating) }}{{ str_repeat('☆', 5 - $c->rating) }}</span></div>
<div style="line-height:2">{{ $c->body }}</div><small class="muted">{{ jd($c->created_at, 'j F Y') }}</small>
@if ($c->store_reply)<div class="reply"><b>پاسخ فروشگاه:</b> {{ $c->store_reply }}</div>@endif</div>
@empty<div class="muted">هنوز نظری ثبت نشده است. اولین نفر باشید.</div>@endforelse

@auth('web')
<form method="POST" action="{{ route('product.comment', $p->id) }}" class="cmt-form">@csrf
<h3 class="h3">نظر خود را بنویسید</h3>
<div class="f" style="margin-top:10px"><label for="rating">امتیاز</label><select id="rating" name="rating"><option value="5">★★★★★ عالی</option><option value="4">★★★★ خوب</option><option value="3">★★★ متوسط</option><option value="2">★★ ضعیف</option><option value="1">★ بد</option></select></div>
<div class="f"><label for="body">متن نظر</label><textarea id="body" name="body" rows="3" required minlength="5" maxlength="1000">{{ old('body') }}</textarea></div>
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px"><small class="muted">نظر شما پس از تایید مدیر فروشگاه نمایش داده می‌شود.</small><button class="btn" type="submit">ثبت نظر</button></div>
</form>
@else
<div class="note-box">برای ثبت نظر ابتدا <a href="{{ route('login') }}"><b>وارد شوید</b></a>.</div>
@endauth
</section>
@endif

@if ($similar->count())<section><div class="sec-head"><h2 class="h2">محصولات مشابه</h2></div><div class="grid">@foreach ($similar as $s)@include('shop._card', ['p' => $s])@endforeach</div></section>@endif
</main>
@endsection
