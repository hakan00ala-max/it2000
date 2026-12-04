@extends('shop.layout')
@section('title', $a->title)
@section('description', \Illuminate\Support\Str::limit(strip_tags($a->summary), 150))
@section('content')
<main class="wrap"><article class="card" style="max-width:800px;margin:0 auto"><h1 class="h1">{{ $a->title }}</h1>
<small style="color:#6b7686">{{ jd($a->published_at, 'j F Y') }}</small>
@if ($a->cover_image)<img src="{{ upload_url($a->cover_image) }}" alt="" style="border-radius:14px;margin:12px 0">@endif
<div style="line-height:2.2">{!! nl2br(e($a->body)) !!}</div></article></main>
@endsection
