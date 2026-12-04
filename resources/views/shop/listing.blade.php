@extends('shop.layout')
@section('title', $title)
@section('content')
<main class="wrap">
<nav class="crumbs"><a href="{{ route('home') }}">خانه</a><span>/</span><span>{{ $title }}</span></nav>
<div class="row">
<aside class="card side">
<form method="GET" action="{{ url()->current() }}">
@if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
<input type="hidden" name="sort" value="{{ $sort }}">
<h2 style="margin:0 0 16px;font-size:18px;font-weight:900;color:#0d2152">فیلتر محصولات</h2>
@if ($brands->count())
<fieldset class="fset"><legend>برند</legend>@foreach ($brands as $b)<label class="chk"><input type="checkbox" name="brand[]" value="{{ $b->id }}" @checked(in_array($b->id, (array) request('brand', [])))> {{ $b->name }}</label>@endforeach</fieldset>
@endif
<fieldset class="fset"><legend>محدوده قیمت (تومان)</legend><div style="display:flex;gap:8px"><input class="f-in" name="min" value="{{ request('min') }}" placeholder="از" inputmode="numeric" style="flex:1;min-width:0;height:42px;border:2px solid #d6deec;border-radius:10px;padding:0 10px;text-align:center"><input name="max" value="{{ request('max') }}" placeholder="تا" inputmode="numeric" style="flex:1;min-width:0;height:42px;border:2px solid #d6deec;border-radius:10px;padding:0 10px;text-align:center"></div></fieldset>
@foreach ($attributes as $a)
<fieldset class="fset"><legend>{{ $a->name }}</legend>@foreach ($a->options as $o)<label class="chk"><input type="checkbox" name="attr[{{ $a->id }}][]" value="{{ $o->value }}" @checked(in_array($o->value, (array) data_get(request('attr', []), $a->id, [])))> {{ $o->value }}</label>@endforeach</fieldset>
@endforeach
<label class="chk" style="justify-content:space-between;font-weight:800"><span>فقط کالاهای موجود</span><input type="checkbox" name="stock" value="1" @checked(request('stock'))></label>
<button class="btn block" style="margin-top:14px" type="submit">اعمال فیلترها</button>
@if (request()->hasAny(['brand', 'min', 'max', 'attr', 'stock']))<a class="btn out block sm" style="margin-top:8px" href="{{ url()->current() }}{{ request('q') ? '?q='.urlencode(request('q')) : '' }}">حذف فیلترها</a>@endif
</form>
</aside>
<section class="main-col">
<div class="card" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;padding:14px 20px">
<h1 style="margin:0;font-size:22px;font-weight:900;color:#0d2152">{{ $title }} <span style="font-size:14px;color:#4a5568;font-weight:600">({{ fa($products->total()) }} کالا)</span></h1>
<div class="sorts"><b style="font-size:14px">مرتب‌سازی:</b>
@foreach (['discount' => 'تخفیف‌دارها', 'newest' => 'جدیدترین', 'popular' => 'محبوب‌ترین', 'cheap' => 'ارزان‌ترین', 'expensive' => 'گران‌ترین'] as $k => $label)
<a href="{{ request()->fullUrlWithQuery(['sort' => $k, 'page' => null]) }}" class="{{ $sort === $k ? 'on' : '' }}">{{ $label }}</a>
@endforeach</div>
</div>
@if ($products->count())<div class="grid">@foreach ($products as $p)@include('shop._card', ['p' => $p])@endforeach</div>{{ $products->links() }}
@else<div class="card" style="text-align:center">کالایی با این مشخصات پیدا نشد.</div>@endif
</section>
</div>
</main>
@endsection
