@extends('shop.layout')
@section('title', 'کالای دست دوم')
@section('content')
<main class="wrap"><h1 class="h1">کالای دست دوم تاییدشده</h1>
<p class="muted" style="margin:0">کالاهای دست دوم این بخش توسط کارشناسان IT2000 بررسی و تایید شده‌اند.</p>
<div class="grid">@forelse ($items as $u)@include('shop._used_card', ['u' => $u])@empty<div class="card">فعلاً کالایی ثبت نشده است.</div>@endforelse</div>
{{ $items->links() }}</main>
@endsection
