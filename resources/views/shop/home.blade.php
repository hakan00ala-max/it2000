@extends('shop.layout')
@section('title', 'فروشگاه اینترنتی تجهیزات IT')
@section('content')
<main class="wrap">
@php($hero = $sliders->first())
<section class="hero-row {{ $sides->count() ? '' : 'solo' }}" aria-label="معرفی فروشگاه">
<div class="hero {{ $hero && $hero->image ? 'has-img' : '' }}">
@if ($hero && $hero->image)<img class="bg" src="{{ upload_url($hero->image) }}" alt="">@endif
@if ($hero)
<h1 class="hero-title">{{ $hero->text }}</h1>
@if ($hero->button_text)<a class="btn lg" href="{{ url($hero->button_url ?: '/') }}">{{ $hero->button_text }}</a>@endif
@else
<div class="hero-brand" aria-hidden="true">it<i>2000</i><u>.ir</u></div>
<h1 class="hero-title">فروشگاه اینترنتی تجهیزات IT</h1>
<div class="hero-sub">{{ setting('company', 'تامین اندیشه میهن') }}</div>
<ul class="hero-list"><li>مشاوره تخصصی خرید</li><li>ارسال سریع به سراسر کشور</li><li>ضمانت اصالت کالا</li></ul>
<a class="btn lg" href="{{ route('discounts') }}">دیدن تخفیف‌ها</a>
@endif
</div>
@if ($sides->count())
<div class="side-banners">
@foreach ($sides as $b)
<a class="card" href="{{ url($b->button_url ?: '/') }}">@if ($b->image)<img src="{{ upload_url($b->image) }}" alt="{{ $b->text }}">@else<span>{{ $b->text }}</span>@endif</a>
@endforeach
</div>
@endif
</section>

<section class="features" aria-label="مزایای خرید">
<div class="card feature"><span class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span><div><b>ضمانت اصالت کالا</b><small>همراه با گارانتی معتبر</small></div></div>
<div class="card feature"><span class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg></span><div><b>ارسال به سراسر کشور</b><small>تحویل حضوری رایگان</small></div></div>
<div class="card feature"><span class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 13a8 8 0 0116 0v4a2 2 0 01-2 2h-1v-6h3M4 13v4a2 2 0 002 2h1v-6H4"/></svg></span><div><b>مشاوره تخصصی</b><small><span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></small></div></div>
<div class="card feature"><span class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/></svg></span><div><b>پرداخت امن</b><small>درگاه بانکی معتبر</small></div></div>
</section>

@php($cats = \App\Models\Category::where('is_active', true)->where('show_in_menu', true)->whereNull('parent_id')->orderBy('sort_order')->get())
@if ($cats->count())
<section aria-labelledby="h-cats"><div class="sec-head"><h2 class="h2" id="h-cats">دسته‌بندی کالاها</h2></div>
<div class="cat-grid">@foreach ($cats as $c)<a class="cat-tile" href="{{ route('category.show', $c->slug) }}"><span class="ic" aria-hidden="true">{{ mb_substr($c->name, 0, 1) }}</span>{{ $c->name }}</a>@endforeach</div></section>
@endif

@if ($sale->count())<section aria-labelledby="h-sale"><div class="sec-head"><h2 class="h2" id="h-sale">تخفیف‌های ویژه</h2><a href="{{ route('discounts') }}">همه تخفیف‌ها <span aria-hidden="true">←</span></a></div><div class="grid">@foreach ($sale as $p)@include('shop._card', ['p' => $p])@endforeach</div></section>@endif
@if ($featured->count())<section aria-labelledby="h-feat"><div class="sec-head"><h2 class="h2" id="h-feat">پیشنهاد فروشگاه</h2></div><div class="grid">@foreach ($featured as $p)@include('shop._card', ['p' => $p])@endforeach</div></section>@endif
@if ($latest->count())<section aria-labelledby="h-new"><div class="sec-head"><h2 class="h2" id="h-new">جدیدترین کالاها</h2></div><div class="grid">@foreach ($latest as $p)@include('shop._card', ['p' => $p])@endforeach</div></section>@endif

@if ($used->count())<section aria-labelledby="h-used"><div class="sec-head"><h2 class="h2" id="h-used">کالای دست دوم تاییدشده</h2><a href="{{ route('used.index') }}">همه <span aria-hidden="true">←</span></a></div>
<div class="grid">@foreach ($used as $u)@include('shop._used_card', ['u' => $u])@endforeach</div></section>@endif

@if ($articles->count())<section aria-labelledby="h-blog"><div class="sec-head"><h2 class="h2" id="h-blog">مجله</h2><a href="{{ route('blog.index') }}">همه مطالب <span aria-hidden="true">←</span></a></div>
<div class="grid">@foreach ($articles as $a)<a class="card article-card" href="{{ route('blog.show', $a->slug) }}">@if ($a->cover_image)<img src="{{ upload_url($a->cover_image) }}" alt="" loading="lazy">@endif<strong>{{ $a->title }}</strong><p>{{ \Illuminate\Support\Str::limit($a->summary, 110) }}</p></a>@endforeach</div></section>@endif
</main>
@endsection
