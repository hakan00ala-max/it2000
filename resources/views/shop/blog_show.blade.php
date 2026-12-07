@extends('shop.layout')
@section('title', $a->seoTitle())
@section('description', $a->seoDescription())
@section('meta')
@if ($kw = $a->keywordList())<meta name="keywords" content="{{ implode('، ', $kw) }}">@endif
<link rel="canonical" href="{{ route('blog.show', $a->slug) }}">
<meta property="og:type" content="article">
<meta property="og:title" content="{{ $a->seoTitle() }}">
<meta property="og:description" content="{{ $a->seoDescription() }}">
<meta property="og:url" content="{{ route('blog.show', $a->slug) }}">
@if ($thumb = $a->thumbnailUrl())<meta property="og:image" content="{{ $thumb }}">@endif
@if ($a->author_name)<meta name="author" content="{{ $a->author_name }}">@endif
{{-- '@'.'context' is split so Blade does not compile it as its context directive --}}
<script type="application/ld+json">{!! json_encode(array_filter([
    '@'.'context' => 'https://schema.org', '@type' => 'Article',
    'headline' => $a->title, 'description' => $a->seoDescription(),
    'image' => $a->thumbnailUrl(),
    'author' => $a->author_name ? ['@type' => 'Person', 'name' => $a->author_name] : null,
    'datePublished' => $a->published_at?->toIso8601String(), 'dateModified' => $a->updated_at?->toIso8601String(),
    'keywords' => $a->keywordList() ? implode(', ', $a->keywordList()) : null,
    'mainEntityOfPage' => route('blog.show', $a->slug),
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection
@section('content')
@php([$bodyHtml, $toc] = $a->bodyWithToc())
@php($url = route('blog.show', $a->slug))
<section class="post-hero"><div class="wrap">
<nav class="crumbs" aria-label="مسیر صفحه"><a href="{{ route('home') }}">خانه</a><span aria-hidden="true">/</span><a href="{{ route('blog.index') }}">مجله</a><span aria-hidden="true">/</span><span aria-current="page">{{ \Illuminate\Support\Str::limit($a->title, 40) }}</span></nav>
<span class="post-chip">{{ $a->category?->name ?: 'راهنمای خرید' }}</span>
<h1 class="post-title">{{ $a->title }}</h1>
@if ($lead = $a->summary ?: $a->meta_description)<p class="post-lead">{{ $lead }}</p>@endif
<div class="post-meta">
@if ($a->author_name)<span class="post-author"><span class="avatar" aria-hidden="true">{{ mb_substr($a->author_name, 0, 1) }}</span><span><small>نویسنده</small><b>{{ $a->author_name }}</b></span></span>@endif
<span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>{{ jd($a->published_at ?? $a->created_at, 'j F Y') }}</span>
<span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>{{ fa($a->readingMinutes()) }} دقیقه مطالعه</span>
@if ($a->view_count > 1)<span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>{{ fa(number_format($a->view_count)) }} بازدید</span>@endif
</div></div></section>

<main class="wrap post-layout">
<article class="post-main">
@if ($a->cover_image)<img class="post-cover" src="{{ upload_url($a->cover_image) }}" alt="{{ $a->title }}">@endif
@if (count($toc) > 1)<details class="post-toc-m"><summary>فهرست مطالب <small>({{ fa(count($toc)) }} بخش)</small></summary><ol>@foreach ($toc as $t)<li><a href="#{{ $t['id'] }}">{{ $t['text'] }}</a></li>@endforeach</ol></details>@endif
<div class="article-body">{!! $bodyHtml !!}</div>

@if ($kw = $a->keywordList())<div class="post-tags" aria-label="برچسب‌ها">@foreach ($kw as $k)<span>#{{ str_replace(' ', '_', $k) }}</span>@endforeach</div>@endif
<div class="post-share"><span>این مطلب را به اشتراک بگذارید:</span>
<a href="https://t.me/share/url?url={{ urlencode($url) }}&text={{ urlencode($a->title) }}" target="_blank" rel="noopener" data-track="share_telegram">تلگرام</a>
<a href="https://wa.me/?text={{ urlencode($a->title.' '.$url) }}" target="_blank" rel="noopener" data-track="share_whatsapp">واتس‌اپ</a></div>

@if (\App\Support\BlogCta::enabled())@include('shop._blog_cta', ['c' => \App\Support\BlogCta::data()])@endif
</article>

<aside class="post-side">
@if (count($toc) > 1)<nav class="post-toc" aria-label="فهرست مطالب"><b>فهرست مطالب</b><ol>@foreach ($toc as $t)<li><a href="#{{ $t['id'] }}">{{ $t['text'] }}</a></li>@endforeach</ol></nav>@endif
<div class="post-help"><b>سؤالی دارید؟</b><p>برای خرید، از کارشناسان ما مشاوره رایگان بگیرید.</p>
<a class="btn sm block" href="tel:{{ preg_replace('/\D/', '', digits_en(setting('phone', '02141603'))) }}" data-track="call_click">تماس: <span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span></a></div>
</aside>
</main>

@if ($related->count())<section class="wrap post-related" aria-labelledby="h-related"><div class="sec-head"><h2 class="h2" id="h-related">مطالب بیشتر از مجله</h2><a class="more" href="{{ route('blog.index') }}">همه مطالب <span aria-hidden="true">←</span></a></div>
<div class="acard-grid">@foreach ($related as $r)@include('shop._article_card', ['a' => $r])@endforeach</div></section>@endif
@endsection
