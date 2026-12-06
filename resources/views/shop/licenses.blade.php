@extends('shop.layout')
@section('title', 'مجوزها و نمادها')
@section('content')
<main class="wrap"><h1 class="h1">مجوزها و نمادها</h1>
<div class="grid">@forelse ($licenses as $l)
<div class="card" style="text-align:center">@if ($l->image_path)<img src="{{ upload_url($l->image_path) }}" alt="{{ $l->title }}" style="max-height:140px;margin:0 auto 8px">@endif
<b>{{ $l->title }}</b><div class="muted" style="font-size:13px">{{ $l->description }}</div>
@if ($l->expires_at)<small>اعتبار تا {{ jd($l->expires_at, 'Y/m/d') }}</small>@endif
@if ($l->verification_url)<div><a target="_blank" rel="noopener" href="{{ safe_url($l->verification_url) }}">استعلام اعتبار</a></div>@endif</div>
@empty<div class="card">مجوزی ثبت نشده است.</div>@endforelse</div></main>
@endsection
