@php($img = $u->images->first())
<a class="pcard" href="{{ route('used.show', $u->slug) }}" style="color:inherit">
<div class="pimg">@if ($img)<img src="{{ upload_url($img->path) }}" alt="{{ $u->name }}" loading="lazy">@else @include('shop._placeholder') @endif
<span class="sale-badge" style="background:{{ $u->status === 'sold' ? '#6b7686' : '#1b4fd8' }}">{{ $u->status === 'sold' ? 'فروخته شد' : \App\Support\UsedLabels::condition($u->condition) }}</span></div>
<div class="pbody"><span class="pname">{{ $u->name }}</span>
@if ($u->warranty_months)<span class="tag t-ok" style="align-self:flex-start">گارانتی {{ fa($u->warranty_months) }} ماهه</span>@endif
<div class="price-box"><span class="now">{{ toman($u->price) }}</span></div></div>
</a>
