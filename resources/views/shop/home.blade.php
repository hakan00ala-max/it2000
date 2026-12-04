@extends('shop.layout')
@section('title', 'فروشگاه اینترنتی تجهیزات IT')
@section('content')
<main class="wrap">
<section class="row" style="align-items:stretch">
<div style="flex:3 1 640px;min-width:0">
@php($hero = $sliders->first())
<div class="hero" style="height:100%">
@if ($hero && $hero->image)<img class="bg" src="{{ upload_url($hero->image) }}" alt="">@endif
@if ($hero)
<div style="font-size:30px;font-weight:900;color:#0d2152">{{ $hero->text }}</div>
@if ($hero->button_text)<a class="btn" style="align-self:flex-start" href="{{ url($hero->button_url ?: '/') }}">{{ $hero->button_text }}</a>@endif
@else
<div style="font-size:44px;font-weight:900;color:#0d2152;direction:ltr;text-align:right">it<span style="color:#1b7fe0">2000</span><span style="color:#6b7686">.ir</span></div>
<div style="font-size:22px;font-weight:800;color:#0d2152">{{ setting('company', 'تامین اندیشه میهن') }}</div>
<div style="align-self:flex-start;background:#0d2152;color:#fff;padding:8px 22px;border-radius:12px;font-weight:800">فروشگاه اینترنتی تجهیزات IT</div>
<ul style="list-style:none;margin:0;padding:0;font-weight:700"><li>✓ مشاوره تخصصی خرید</li><li>✓ ارسال سریع به سراسر کشور</li><li>✓ ضمانت اصالت کالا</li></ul>
<a class="btn" style="align-self:flex-start" href="{{ route('discounts') }}">دیدن تخفیف‌ها</a>
@endif
</div>
</div>
@if ($sides->count())
<div style="flex:1 1 260px;display:flex;flex-direction:column;gap:14px">
@foreach ($sides as $b)
<a class="card" href="{{ url($b->button_url ?: '/') }}" style="padding:0;overflow:hidden;min-height:90px;display:flex;align-items:center;justify-content:center;text-align:center">@if ($b->image)<img src="{{ upload_url($b->image) }}" alt="{{ $b->text }}">@else<span style="padding:18px;font-weight:800">{{ $b->text }}</span>@endif</a>
@endforeach
</div>
@endif
</section>

<section><div class="sec-head"><h2 class="h2">دسته‌بندی کالاها</h2></div>
<div class="cat-grid">@foreach (\App\Models\Category::where("is_active", true)->where("show_in_menu", true)->whereNull("parent_id")->orderBy("sort_order")->get() as $c)<a class="cat-tile" href="{{ route('category.show', $c->slug) }}">{{ $c->name }}</a>@endforeach</div></section>

@if ($sale->count())<section><div class="sec-head"><h2 class="h2">تخفیف‌های ویژه</h2><a href="{{ route('discounts') }}">همه تخفیف‌ها ←</a></div><div class="grid">@foreach ($sale as $p)@include('shop._card', ['p' => $p])@endforeach</div></section>@endif
@if ($featured->count())<section><div class="sec-head"><h2 class="h2">پیشنهاد فروشگاه</h2></div><div class="grid">@foreach ($featured as $p)@include('shop._card', ['p' => $p])@endforeach</div></section>@endif
@if ($latest->count())<section><div class="sec-head"><h2 class="h2">جدیدترین کالاها</h2></div><div class="grid">@foreach ($latest as $p)@include('shop._card', ['p' => $p])@endforeach</div></section>@endif

@if ($used->count())<section><div class="sec-head"><h2 class="h2">کالای دست دوم تاییدشده</h2><a href="{{ route('used.index') }}">همه ←</a></div>
<div class="grid">@foreach ($used as $u)@include('shop._used_card', ['u' => $u])@endforeach</div></section>@endif

@if ($articles->count())<section><div class="sec-head"><h2 class="h2">مجله</h2><a href="{{ route('blog.index') }}">همه مطالب ←</a></div>
<div class="grid">@foreach ($articles as $a)<a class="card" href="{{ route('blog.show', $a->slug) }}" style="color:inherit"><strong>{{ $a->title }}</strong><p style="color:#4a5568;font-size:14px">{{ \Illuminate\Support\Str::limit($a->summary, 110) }}</p></a>@endforeach</div></section>@endif
</main>
@endsection
