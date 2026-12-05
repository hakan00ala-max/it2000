@extends('shop.layout')
@section('title', $item->name)
@section('content')
<main class="wrap"><nav class="crumbs" aria-label="مسیر صفحه"><a href="{{ route('home') }}">خانه</a><span aria-hidden="true">/</span><a href="{{ route('used.index') }}">کالای دست دوم</a></nav>
<section class="card product-top">
<div class="gallery"><div class="big">@if ($item->images->first())<img id="bigimg" src="{{ upload_url($item->images->first()->path) }}" alt="{{ $item->name }}">@else @include('shop._placeholder') @endif</div>
@if ($item->images->count() > 1)<div class="thumbs">@foreach ($item->images as $im)<a href="{{ upload_url($im->path) }}" data-thumb="{{ upload_url($im->path) }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="نمایش تصویر {{ fa($loop->iteration) }}"><img src="{{ upload_url($im->path) }}" alt=""></a>@endforeach</div>@endif</div>
<div class="pinfo">
<h1 class="ptitle">{{ $item->name }}</h1>
<div><span class="tag t-ok">{{ \App\Support\UsedLabels::condition($item->condition) }}</span> @if ($item->status === 'sold')<span class="tag t-bad">فروخته شد</span>@endif</div>
<div class="bigprice">{{ toman($item->price) }}</div>
<div class="prose">{!! nl2br(e($item->description)) !!}</div>
@if ($item->warranty_months || $item->warranty_terms)<div class="warranty"><div><strong>@if ($item->warranty_months)گارانتی {{ fa($item->warranty_months) }} ماهه @endif {{ $item->warranty_type }}</strong><div style="font-size:13px">{!! nl2br(e($item->warranty_terms)) !!}</div></div></div>@endif
<div class="note-box">برای خرید با شماره <span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span> تماس بگیرید یا حضوری مراجعه کنید.</div>
</div></section></main>
@endsection
