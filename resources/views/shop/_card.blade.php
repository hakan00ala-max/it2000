@php($img = $p->mainImage())
<article class="pcard">
<a class="pimg" href="{{ route('product.show', $p->slug) }}" tabindex="-1" aria-hidden="true">
@if ($img)<img src="{{ upload_url($img) }}" alt="" loading="lazy">@else<span class="ph">@include('shop._cat_icon', ['slug' => $p->category?->slug])</span>@endif
@if ($p->discountPercent())<span class="sale-badge">{{ fa($p->discountPercent()) }}٪−</span>@endif
@unless ($p->inStock())<span class="oos-badge">ناموجود</span>@endunless
</a>
<div class="pbody">
@if ($p->brand)<span class="pbrand">{{ $p->brand->name }}</span>@endif
<h3 class="pname-h"><a class="pname" href="{{ route('product.show', $p->slug) }}">{{ $p->name }}</a></h3>
<div class="pfoot">
<div class="price-box">
@if ($p->hasActiveSale())<span class="old"><span class="sr-only">قیمت قبل: </span>{{ num($p->price) }}</span>@endif
<span class="now">@if ($p->hasActiveSale())<span class="sr-only">قیمت با تخفیف: </span>@endif{{ num($p->currentPrice()) }} <small>تومان</small></span>
</div>
@if ($p->inStock())
<form method="POST" action="{{ route('cart.add', $p->id) }}">@csrf<button class="cart-btn" type="submit" aria-label="افزودن {{ $p->name }} به سبد خرید" title="افزودن به سبد خرید"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.5 12h11l2-8H6"/><path d="M14 5v4M12 7h4"/></svg></button></form>
@endif
</div>
</div>
</article>
