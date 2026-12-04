@php($img = $p->mainImage())
<article class="pcard">
<a class="pimg" href="{{ route('product.show', $p->slug) }}">
@if ($img)<img src="{{ upload_url($img) }}" alt="{{ $p->name }}" loading="lazy">@else @include('shop._placeholder') @endif
@if ($p->discountPercent())<span class="sale-badge">{{ fa($p->discountPercent()) }}٪ تخفیف</span>@endif
</a>
<div class="pbody">
<a class="pname" href="{{ route('product.show', $p->slug) }}">{{ $p->name }}</a>
<div class="price-box">
@if ($p->hasActiveSale())<span class="old">{{ toman($p->price) }}</span>@endif
<span class="now">{{ toman($p->currentPrice()) }}</span>
</div>
@if ($p->inStock())
<form method="POST" action="{{ route('cart.add', $p->id) }}">@csrf<button class="btn sm block" type="submit">افزودن به سبد خرید</button></form>
@else<span class="btn sm block gray">ناموجود</span>@endif
</div>
</article>
