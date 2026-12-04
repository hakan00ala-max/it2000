@extends('shop.layout')
@section('title', 'مجله')
@section('content')
<main class="wrap"><h1 class="h1">مجله IT2000</h1>
<div class="grid">@forelse ($articles as $a)<a class="card" href="{{ route('blog.show', $a->slug) }}" style="color:inherit">@if ($a->cover_image)<img src="{{ upload_url($a->cover_image) }}" alt="" style="border-radius:12px;margin-bottom:8px">@endif<b>{{ $a->title }}</b><p style="color:#4a5568;font-size:14px">{{ $a->summary }}</p><small>{{ jd($a->published_at, 'j F Y') }}</small></a>@empty<div class="card">هنوز مطلبی منتشر نشده است.</div>@endforelse</div>
{{ $articles->links() }}</main>
@endsection
