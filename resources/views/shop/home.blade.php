@extends('shop.layout')
@section('title', 'فروشگاه اینترنتی تجهیزات IT')
@section('content')
@php($hero = $sliders->first())
@php($cats = \App\Models\Category::where('is_active', true)->where('show_in_menu', true)->whereNull('parent_id')->orderBy('sort_order')->get())
@php($homeBrands = \App\Models\Brand::where('is_active', true)->orderBy('sort_order')->orderBy('name')->limit(12)->get())
@php($tel = preg_replace('/\D/', '', digits_en(setting('phone', '02141603'))))

<section class="hero-band" aria-label="معرفی فروشگاه">
<div class="wrap hero-grid">
<div class="hero-copy">
@if ($hero)
<span class="eyebrow">پیشنهاد ویژه</span>
<h1 class="hero-title">{{ $hero->text }}</h1>
@if ($hero->button_text)<div class="hero-cta"><a class="btn lg glow" href="{{ safe_url($hero->button_url ?: '/') }}">{{ $hero->button_text }}</a></div>@endif
@else
<span class="eyebrow">فروشگاه تخصصی تجهیزات IT</span>
<h1 class="hero-title">تجهیزات حرفه‌ای کامپیوتر،<br><span class="grad-text">با ضمانت اصالت و مشاوره تخصصی</span></h1>
<p class="hero-sub">مانیتور، قطعات کامپیوتر، کیبورد و ماوس و لوازم جانبی از برندهای معتبر؛ ارسال سریع به سراسر کشور.</p>
<div class="hero-cta">
<a class="btn lg glow" href="{{ route('discounts') }}">مشاهده تخفیف‌ها</a>
<a class="btn lg glass" href="tel:{{ $tel }}" data-track="call_click">مشاوره خرید: <span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></a>
</div>
@endif
<ul class="hero-stats" aria-label="مزایا">
<li><b>اصل</b><span>ضمانت اصالت کالا</span></li>
<li><b>سریع</b><span>ارسال به سراسر کشور</span></li>
<li><b>امن</b><span>پرداخت با درگاه بانکی</span></li>
</ul>
</div>
<div class="hero-art">
@if ($hero && $hero->image)<img src="{{ upload_url($hero->image) }}" alt="" class="hero-photo">
@else<img src="{{ asset('images/hero-setup.svg') }}" alt="" width="560" height="420">@endif
</div>
</div>
</section>

<main class="wrap home">
@if ($sides->count())
<section class="promo-tiles" aria-label="پیشنهادها">
@foreach ($sides as $b)
<a class="promo-tile t{{ $loop->index % 3 }}" href="{{ safe_url($b->button_url ?: '/') }}">@if ($b->image)<img src="{{ upload_url($b->image) }}" alt="{{ $b->text }}">@else<span>{{ $b->text }}</span><b aria-hidden="true">←</b>@endif</a>
@endforeach
</section>
@endif

@if ($cats->count())
<section aria-labelledby="h-cats">
<div class="sec-head"><div><h2 class="h2" id="h-cats">دسته‌بندی کالاها</h2><p class="sec-sub">هر چیزی برای میز کار و سیستم‌تان</p></div></div>
<div class="cat-scroller" data-scroller>
<div class="cat-grid" id="cat-grid" data-scroller-track>@foreach ($cats as $c)<a class="cat-tile c{{ $loop->index % 6 }}" href="{{ route('category.show', $c->slug) }}"><span class="ic">@include('shop._cat_icon', ['slug' => $c->slug])</span><span>{{ $c->name }}</span></a>@endforeach</div>
<div class="scroll-nav" data-scroller-nav hidden>
<button type="button" class="scroll-btn" data-scroll="prev" aria-controls="cat-grid" aria-label="دسته‌بندی‌های قبلی"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
<div class="scroll-dots" data-scroller-dots aria-hidden="true"></div>
<button type="button" class="scroll-btn" data-scroll="next" aria-controls="cat-grid" aria-label="دسته‌بندی‌های بعدی"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
</div>
</div>
</section>
@endif

@if ($sale->count())
<section class="deal-band" aria-labelledby="h-sale">
<div class="sec-head"><div><h2 class="h2 light" id="h-sale">تخفیف‌های ویژه</h2><p class="sec-sub">قیمت‌های استثنایی برای مدت محدود</p></div><a class="more light" href="{{ route('discounts') }}">همه تخفیف‌ها <span aria-hidden="true">←</span></a></div>
<div class="grid rail">@foreach ($sale as $p)@include('shop._card', ['p' => $p])@endforeach</div>
</section>
@endif

<section class="trust" aria-label="چرا از ما بخرید">
<div class="trust-item"><span class="ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span><div><b>ضمانت اصالت کالا</b><small>همه کالاها با گارانتی معتبر</small></div></div>
<div class="trust-item"><span class="ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg></span><div><b>ارسال به سراسر کشور</b><small>تحویل حضوری در تهران رایگان</small></div></div>
<div class="trust-item"><span class="ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 13a8 8 0 0116 0v4a2 2 0 01-2 2h-1v-6h3M4 13v4a2 2 0 002 2h1v-6H4"/></svg></span><div><b>مشاوره تخصصی</b><small>قبل از خرید با کارشناس صحبت کنید</small></div></div>
<div class="trust-item"><span class="ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/></svg></span><div><b>پرداخت امن</b><small>درگاه بانکی معتبر</small></div></div>
</section>

@if ($featured->count())<section aria-labelledby="h-feat"><div class="sec-head"><div><h2 class="h2" id="h-feat">پیشنهاد فروشگاه</h2><p class="sec-sub">انتخاب کارشناسان IT2000</p></div></div><div class="grid">@foreach ($featured as $p)@include('shop._card', ['p' => $p])@endforeach</div></section>@endif

<section class="cta-band" aria-labelledby="h-cta">
<div><h2 id="h-cta">نمی‌دانید کدام را بخرید؟</h2><p>کارشناسان ما کمک می‌کنند بهترین گزینه را برای کار، بازی یا اداره‌تان انتخاب کنید.</p></div>
<div class="cta-actions"><a class="btn lg glow" href="tel:{{ $tel }}" data-track="call_click">تماس: <span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></a><a class="btn lg glass" href="{{ route('contact') }}">ارسال پیام</a></div>
</section>

@if ($latest->count())<section aria-labelledby="h-new"><div class="sec-head"><div><h2 class="h2" id="h-new">جدیدترین کالاها</h2><p class="sec-sub">تازه‌های فروشگاه</p></div><a class="more" href="{{ route('search', ['sort' => 'newest']) }}">همه کالاها <span aria-hidden="true">←</span></a></div><div class="grid">@foreach ($latest as $p)@include('shop._card', ['p' => $p])@endforeach</div></section>@endif

@if ($homeBrands->count() > 1)
<section aria-labelledby="h-brands"><div class="sec-head"><div><h2 class="h2" id="h-brands">برندها</h2></div><a class="more" href="{{ route('brands') }}">همه برندها <span aria-hidden="true">←</span></a></div>
<div class="brand-strip">@foreach ($homeBrands as $b)<a href="{{ route('search', ['brand' => [$b->id]]) }}">@if ($b->logo)<img src="{{ upload_url($b->logo) }}" alt="{{ $b->name }}" loading="lazy">@else{{ $b->name }}@endif</a>@endforeach</div></section>
@endif

@if ($used->count())<section aria-labelledby="h-used"><div class="sec-head"><div><h2 class="h2" id="h-used">کالای دست دوم تاییدشده</h2><p class="sec-sub">بررسی‌شده توسط کارشناسان، با گارانتی</p></div><a class="more" href="{{ route('used.index') }}">همه <span aria-hidden="true">←</span></a></div>
<div class="grid cols-4">@foreach ($used as $u)@include('shop._used_card', ['u' => $u])@endforeach</div></section>@endif

@if ($articles->count())<section aria-labelledby="h-blog"><div class="sec-head"><div><h2 class="h2" id="h-blog">مجله</h2><p class="sec-sub">راهنمای خرید، مقایسه و آموزش به زبان ساده</p></div><a class="more" href="{{ route('blog.index') }}">همه مطالب <span aria-hidden="true">←</span></a></div>
<div class="acard-grid">@foreach ($articles as $a)@include('shop._article_card', ['a' => $a])@endforeach</div></section>@endif
</main>
@endsection
