@extends('shop.layout')
@section('title', 'مجله')
@section('content')
<main class="wrap"><h1 class="h1">مجله IT2000</h1>
<div class="grid">@forelse ($articles as $a)<a class="card article-card" href="{{ route('blog.show', $a->slug) }}">@if ($a->cover_image)<img src="{{ upload_url($a->cover_image) }}" alt="" loading="lazy">@endif<b>{{ $a->title }}</b><p>{{ $a->summary }}</p><small class="muted">{{ jd($a->published_at, 'j F Y') }}</small></a>@empty<div class="card">هنوز مطلبی منتشر نشده است.</div>@endforelse</div>
{{ $articles->links() }}</main>
@endsection
