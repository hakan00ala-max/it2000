{{-- Blog card. $a = Article; $feat = true for the big first card on the blog page; $lvl = heading tag --}}
@php($thumb = $a->thumbnailUrl())
@php($tag = $lvl ?? 'h3')
<a class="acard{{ ! empty($feat) ? ' feat' : '' }}" href="{{ route('blog.show', $a->slug) }}">
<div class="acard-img{{ $thumb ? '' : ' none' }}">@if ($thumb)<img src="{{ $thumb }}" alt="" loading="lazy">@else<svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 016.5 3H20v15H6.5A2.5 2.5 0 004 20.5z"/><path d="M4 20.5A2.5 2.5 0 016.5 18H20v3H6.5A2.5 2.5 0 014 20.5zM8 7h8M8 11h6"/></svg>@endif
<span class="acard-chip">{{ $a->category?->name ?: 'راهنمای خرید' }}</span></div>
<div class="acard-body">
<div class="acard-meta"><span>{{ jd($a->published_at ?? $a->created_at, 'j F Y') }}</span><span aria-hidden="true">•</span><span>{{ fa($a->readingMinutes()) }} دقیقه مطالعه</span></div>
<{{ $tag }} class="acard-title">{{ $a->title }}</{{ $tag }}>
<p class="acard-text">{{ $a->excerpt(! empty($feat) ? 260 : 150) }}</p>
<span class="acard-more">ادامه مطلب <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg></span>
</div></a>
