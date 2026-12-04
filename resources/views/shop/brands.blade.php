@extends('shop.layout')
@section('title', 'برندها')
@section('content')
<main class="wrap"><h1 class="h1">برندها</h1>
<div class="cat-grid">@forelse ($brands as $b)<a class="cat-tile" href="{{ route('search', ['brand' => [$b->id]]) }}">@if ($b->logo)<img src="{{ upload_url($b->logo) }}" alt="" style="max-height:48px;margin:0 auto 8px">@endif{{ $b->name }}</a>@empty<div class="card">هنوز برندی ثبت نشده است.</div>@endforelse</div></main>
@endsection
