@extends('shop.layout')
@section('title', $item->name)
@section('content')
<main class="wrap"><nav class="crumbs"><a href="{{ route('home') }}">خانه</a><span>/</span><a href="{{ route('used.index') }}">کالای دست دوم</a></nav>
<section class="card row" style="gap:30px">
<div style="flex:1 1 380px;min-width:0"><div class="big">@if ($item->images->first())<img id="bigimg" src="{{ upload_url($item->images->first()->path) }}" alt="{{ $item->name }}">@else @include('shop._placeholder') @endif</div>
@if ($item->images->count() > 1)<div class="thumbs">@foreach ($item->images as $im)<a href="#" data-thumb="{{ upload_url($im->path) }}"><img src="{{ upload_url($im->path) }}" alt=""></a>@endforeach</div>@endif</div>
<div style="flex:1 1 380px;min-width:0;display:flex;flex-direction:column;gap:12px">
<h1 style="margin:0;font-size:24px;color:#0d2152">{{ $item->name }}</h1>
<div><span class="tag t-ok">{{ \App\Support\UsedLabels::condition($item->condition) }}</span> @if ($item->status === 'sold')<span class="tag t-bad">فروخته شد</span>@endif</div>
<div class="bigprice">{{ toman($item->price) }}</div>
<div style="line-height:2.1">{!! nl2br(e($item->description)) !!}</div>
@if ($item->warranty_months || $item->warranty_terms)<div class="warranty"><div><strong>@if ($item->warranty_months)گارانتی {{ fa($item->warranty_months) }} ماهه @endif {{ $item->warranty_type }}</strong><div style="font-size:13px">{!! nl2br(e($item->warranty_terms)) !!}</div></div></div>@endif
<div style="background:#f1f5fc;border-radius:14px;padding:12px;font-size:14px">برای خرید با شماره <span class="ltr">{{ fa(setting('phone', '021-41603')) }}</span> تماس بگیرید یا حضوری مراجعه کنید.</div>
</div></section></main>
@endsection
