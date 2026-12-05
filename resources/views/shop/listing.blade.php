@extends('shop.layout')
@section('title', $title)
@section('content')
@php
    // Active filters, shown as removable chips and as a count on the mobile "filters" button.
    // Only builds links; the filter query itself is untouched (see CatalogController).
    $query = request()->query();
    $base = url()->current();
    $without = function (array $q) use ($base) { unset($q['page']); $q = array_filter($q, fn ($v) => $v !== null && $v !== '' && $v !== []); return $base.($q ? '?'.http_build_query($q) : ''); };
    $chips = [];
    foreach ((array) ($query['brand'] ?? []) as $bid) {
        if ($b = $brands->firstWhere('id', (int) $bid)) {
            $q = $query; $q['brand'] = array_values(array_diff((array) $query['brand'], [$bid]));
            $chips[] = [$b->name, $without($q)];
        }
    }
    if (request('min') || request('max')) {
        $q = $query; unset($q['min'], $q['max']);
        $num = fn ($v) => fa(number_format((int) \App\Support\Mobile::digits(str_replace(',', '', (string) $v))));
        $label = trim((request('min') ? 'از '.$num(request('min')).' ' : '').(request('max') ? 'تا '.$num(request('max')) : '')).' تومان';
        $chips[] = [$label, $without($q)];
    }
    foreach ((array) ($query['attr'] ?? []) as $aid => $vals) {
        foreach ((array) $vals as $v) {
            $q = $query; $q['attr'][$aid] = array_values(array_diff((array) $vals, [$v]));
            $chips[] = [$v, $without($q)];
        }
    }
    if (request('stock')) { $q = $query; unset($q['stock']); $chips[] = ['فقط موجود', $without($q)]; }
    $clearUrl = $base.(request('q') ? '?q='.urlencode(request('q')) : '');
@endphp
<main class="wrap">
<nav class="crumbs" aria-label="مسیر صفحه"><a href="{{ route('home') }}">خانه</a><span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span></nav>
<div class="listing">
<div class="drawer-bg" data-filter-bg data-filter-close hidden></div>
<aside class="card side" id="filters" aria-labelledby="filters-title">
<div class="side-head"><h2 id="filters-title">فیلتر محصولات</h2><button type="button" class="btn ghost icon side-close" data-filter-close aria-label="بستن فیلترها">✕</button></div>
<form method="GET" action="{{ url()->current() }}">
@if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
<input type="hidden" name="sort" value="{{ $sort }}">
@if ($brands->count())
<fieldset class="fset"><legend>برند</legend>@foreach ($brands as $b)<label class="chk"><input type="checkbox" name="brand[]" value="{{ $b->id }}" @checked(in_array($b->id, (array) request('brand', [])))> {{ $b->name }}</label>@endforeach</fieldset>
@endif
<fieldset class="fset"><legend>محدوده قیمت (تومان)</legend>
<div class="price-range">
<label class="pr" for="f-min"><span>حداقل</span><input id="f-min" class="f-in" name="min" value="{{ request('min') }}" placeholder="از" inputmode="numeric" autocomplete="off" data-price></label>
<label class="pr" for="f-max"><span>حداکثر</span><input id="f-max" name="max" value="{{ request('max') }}" placeholder="تا" inputmode="numeric" autocomplete="off" data-price></label>
</div></fieldset>
@foreach ($attributes as $a)
<fieldset class="fset"><legend>{{ $a->name }}</legend>@foreach ($a->options as $o)<label class="chk"><input type="checkbox" name="attr[{{ $a->id }}][]" value="{{ $o->value }}" @checked(in_array($o->value, (array) data_get(request('attr', []), $a->id, [])))> {{ $o->value }}</label>@endforeach</fieldset>
@endforeach
<label class="chk switch"><span>فقط کالاهای موجود</span><input type="checkbox" name="stock" value="1" @checked(request('stock'))></label>
<div class="side-actions">
<button class="btn block" type="submit">اعمال فیلترها</button>
@if (request()->hasAny(['brand', 'min', 'max', 'attr', 'stock']))<a class="btn out block" href="{{ $clearUrl }}">حذف فیلترها</a>@endif
</div>
</form>
</aside>
<section class="main-col" aria-labelledby="list-title">
<div class="card toolbar">
<h1 id="list-title">{{ $title }} <small>({{ fa($products->total()) }} کالا)</small></h1>
<button type="button" class="btn out sm filter-toggle" data-filter-open aria-controls="filters" aria-expanded="false"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 5h18M6 12h12M10 19h4"/></svg>فیلترها @if (count($chips))<span class="badge">{{ fa(count($chips)) }}</span>@endif</button>
<div class="sorts" role="group" aria-label="مرتب‌سازی"><span>مرتب‌سازی:</span>
@foreach (['discount' => 'تخفیف‌دارها', 'newest' => 'جدیدترین', 'popular' => 'محبوب‌ترین', 'cheap' => 'ارزان‌ترین', 'expensive' => 'گران‌ترین'] as $k => $label)
<a href="{{ request()->fullUrlWithQuery(['sort' => $k, 'page' => null]) }}" class="{{ $sort === $k ? 'on' : '' }}" @if ($sort === $k) aria-current="true" @endif>{{ $label }}</a>
@endforeach</div>
</div>
@if (count($chips))
<div class="chips" aria-label="فیلترهای فعال">
@foreach ($chips as [$label, $href])<a class="chip" href="{{ $href }}" aria-label="حذف فیلتر {{ $label }}">{{ $label }}<span aria-hidden="true">×</span></a>@endforeach
<a class="clear" href="{{ $clearUrl }}">حذف همه</a>
</div>
@endif
@if ($products->count())<div class="grid">@foreach ($products as $p)@include('shop._card', ['p' => $p])@endforeach</div>{{ $products->links() }}
@else<div class="card empty"><p style="margin:0">کالایی با این مشخصات پیدا نشد.</p>@if (count($chips))<a class="btn out" href="{{ $clearUrl }}">حذف فیلترها</a>@endif</div>@endif
</section>
</div>
</main>
@endsection
