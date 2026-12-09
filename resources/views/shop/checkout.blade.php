@extends('shop.layout')
@section('title', 'تکمیل سفارش')
@section('content')
<main class="wrap">
<h1 class="h1">تکمیل سفارش</h1>
<form method="POST" action="{{ route('checkout.store') }}" class="split">@csrf
{{-- device details for the order (admin-only), filled by js/checkout-client.js --}}
<input type="hidden" name="client_screen" data-client="screen"><input type="hidden" name="client_tz" data-client="tz"><input type="hidden" name="client_touch" data-client="touch">
<input type="hidden" name="ch_platform" data-client="platform"><input type="hidden" name="ch_platform_version" data-client="platformVersion"><input type="hidden" name="ch_model" data-client="model">
<section class="stack">
<div class="card"><h2 class="h2" style="margin-bottom:12px">آدرس تحویل</h2>
@foreach ($addresses as $a)
<label class="opt"><input type="radio" name="address_id" value="{{ $a->id }}" @checked(old('address_id', $loop->first ? $a->id : null) == $a->id)><span><b>{{ $a->receiver_name }}</b> · <span class="ltr">{{ fa($a->receiver_mobile) }}</span><br><small class="muted">{{ $a->province }}، {{ $a->city }}، {{ $a->address }}@if ($a->lat) · <span class="pin-ok">روی نقشه مشخص شده</span>@endif</small></span></label>
@endforeach
<label class="opt"><input type="radio" name="address_id" value="new" @checked($addresses->isEmpty() || old('address_id') === 'new')><b>آدرس جدید</b></label>
<div id="newaddr" style="margin-top:8px">
@include('shop._address_fields', ['name' => trim($customer->first_name.' '.$customer->last_name), 'mobile' => $customer->mobile])
</div></div>
<div class="card"><h2 class="h2" style="margin-bottom:12px">روش دریافت</h2>
@foreach ($methods as $m)<label class="opt"><input type="radio" name="shipping_method_id" value="{{ $m->id }}" @checked(old('shipping_method_id', $loop->first ? $m->id : null) == $m->id)><span><b>{{ $m->title }}</b><br><small class="muted">{{ $m->description }}</small></span></label>@endforeach
<div class="f" style="margin-top:12px"><label for="nt">توضیحات سفارش (اختیاری)</label><textarea id="nt" name="customer_note" rows="2">{{ old('customer_note') }}</textarea></div></div>
</section>
<aside class="card summary" aria-labelledby="sum-title">
<h2 id="sum-title">خلاصه سفارش</h2>
@foreach ($s['lines']->where('available', true) as $l)<div class="sum"><span>{{ $l['product']->name }} × {{ fa($l['qty']) }}</span><b>{{ toman($l['total']) }}</b></div>@endforeach
<hr style="border:none;border-top:1px solid var(--color-border)">
@if ($s['discount'])<div class="sum"><span>تخفیف کالاها</span><b class="neg">−{{ toman($s['discount']) }}</b></div>@endif
@if ($s['coupon']['amount'] ?? 0)<div class="sum"><span>کد تخفیف <span class="ltr">{{ $s['coupon']['code'] }}</span></span><b class="neg">−{{ toman($s['coupon']['amount']) }}</b></div>@endif
@if ($s['tax_enabled'])<div class="sum"><span>مالیات بر ارزش افزوده</span><b>{{ toman($s['tax']) }}</b></div>@endif
<div class="sum"><span>هزینه ارسال</span><b>پس‌کرایه</b></div>
<div class="sum total"><span>مبلغ قابل پرداخت</span><span>{{ toman($s['grand']) }}</span></div>
@include('shop._coupon', ['s' => $s, 'outside' => true])
@if (\App\Support\SiteSwitch::paymentsPaused())
@include('shop._payments_paused')
<button class="btn lg block gray" style="margin-top:14px" type="button" disabled aria-disabled="true">پرداخت موقتاً غیرفعال است</button>
@else
<button class="btn lg block" style="margin-top:14px" type="submit">پرداخت آنلاین</button>
<small class="muted" style="display:block;margin-top:8px">با ثبت سفارش، به درگاه امن بانکی منتقل می‌شوید.</small>
@endif
</aside>
</form>
<form id="coupon-apply" method="POST" action="{{ route('cart.coupon') }}">@csrf</form>
<form id="coupon-remove" method="POST" action="{{ route('cart.coupon.remove') }}">@csrf</form>
</main>
@push('scripts')<script src="{{ asset_v('js/checkout-client.js') }}"></script>@endpush
@endsection
