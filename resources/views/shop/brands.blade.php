@extends('shop.layout')
@section('title', 'برندها')
@section('content')
<main class="wrap"><h1 class="h1">برندها</h1>
<div class="cat-grid">@forelse ($brands as $b)<a class="cat-tile" href="{{ route('search', ['brand' => [$b->id]]) }}">@if ($b->logo)<img src="{{ upload_url($b->logo) }}" alt="" loading="lazy">@else<span class="ic" aria-hidden="true">{{ mb_substr($b->name, 0, 1) }}</span>@endif{{ $b->name }}</a>@empty<div class="card">هنوز برندی ثبت نشده است.</div>@endforelse</div></main>
@endsection
