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
@if ($a->cover_image)<meta property="og:image" content="{{ upload_url($a->cover_image) }}">@endif
@if ($a->author_name)<meta name="author" content="{{ $a->author_name }}">@endif
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Article',
    'headline' => $a->title, 'description' => $a->seoDescription(),
    'image' => $a->cover_image ? upload_url($a->cover_image) : null,
    'author' => $a->author_name ? ['@type' => 'Person', 'name' => $a->author_name] : null,
    'datePublished' => $a->published_at?->toIso8601String(), 'dateModified' => $a->updated_at?->toIso8601String(),
    'keywords' => $a->keywordList() ? implode(', ', $a->keywordList()) : null,
    'mainEntityOfPage' => route('blog.show', $a->slug),
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection
@section('content')
<main class="wrap"><article class="card article-page"><h1 class="h1">{{ $a->title }}</h1>
<p class="article-meta">@if ($a->author_name)<span>نویسنده: <b>{{ $a->author_name }}</b></span>@endif<span>{{ jd($a->published_at, 'j F Y') }}</span></p>
@if ($a->cover_image)<img class="article-cover" src="{{ upload_url($a->cover_image) }}" alt="{{ $a->title }}">@endif
<div class="article-body">{!! $a->bodyHtml() !!}</div></article></main>
@endsection
