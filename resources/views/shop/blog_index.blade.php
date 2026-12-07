@extends('shop.layout')
@section('title', 'مجله')
@section('description', 'مجله IT2000: راهنمای خرید، مقایسه و آموزش سخت‌افزار، لپ‌تاپ، مانیتور و تجهیزات شبکه به زبان ساده.')
@section('content')
<section class="blog-hero"><div class="wrap">
<nav class="crumbs" aria-label="مسیر صفحه"><a href="{{ route('home') }}">خانه</a><span aria-hidden="true">/</span><span aria-current="page">مجله</span></nav>
<h1>مجله <span class="ltr">IT2000</span></h1>
<p>راهنمای خرید، مقایسه و آموزش؛ هر آنچه پیش از خرید تجهیزات کامپیوتری باید بدانید، به زبان ساده.</p>
</div></section>
<main class="wrap blog-list">
@if ($articles->count())
@php($first = $articles->onFirstPage() ? $articles->first() : null)
@if ($first)@include('shop._article_card', ['a' => $first, 'feat' => true, 'lvl' => 'h2'])@endif
@php($rest = $first ? $articles->slice(1) : $articles)
@if ($rest->count())<div class="acard-grid">@foreach ($rest as $a)@include('shop._article_card', ['a' => $a, 'lvl' => 'h2'])@endforeach</div>@endif
{{ $articles->links() }}
@else
<div class="card empty">هنوز مطلبی منتشر نشده است.</div>
@endif
</main>
@endsection
