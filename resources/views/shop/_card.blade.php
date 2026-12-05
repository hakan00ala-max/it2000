@php($img = $p->mainImage())
<article class="pcard">
<a class="pimg" href="{{ route('product.show', $p->slug) }}" tabindex="-1" aria-hidden="true">
@if ($img)<img src="{{ upload_url($img) }}" alt="" loading="lazy">@else @include('shop._placeholder') @endif
@if ($p->discountPercent())<span class="sale-badge">{{ fa($p->discountPercent()) }}٪ تخفیف</span>@endif
</a>
<div class="pbody">
<h3 style="margin:0;font-size:inherit"><a class="pname" href="{{ route('product.show', $p->slug) }}">{{ $p->name }}</a></h3>
<div class="price-box">
@if ($p->hasActiveSale())<span class="old"><span class="sr-only">قیمت قبل: </span>{{ toman($p->price) }}</span>@endif
<span class="now">@if ($p->hasActiveSale())<span class="sr-only">قیمت با تخفیف: </span>@endif{{ toman($p->currentPrice()) }}</span>
</div>
@if ($p->inStock())
<form method="POST" action="{{ route('cart.add', $p->id) }}">@csrf<button class="btn sm block" type="submit" aria-label="افزودن {{ $p->name }} به سبد خرید">افزودن به سبد خرید</button></form>
@else<span class="btn sm block gray" aria-disabled="true">ناموجود</span>@endif
</div>
</article>
