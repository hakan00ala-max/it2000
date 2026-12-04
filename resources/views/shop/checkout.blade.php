@extends('shop.layout')
@section('title', 'تکمیل سفارش')
@section('content')
<main class="wrap">
<h1 class="h1">تکمیل سفارش</h1>
<form method="POST" action="{{ route('checkout.store') }}" class="row">@csrf
<section style="flex:2 1 560px;min-width:0;display:flex;flex-direction:column;gap:16px">
<div class="card"><h2 class="h2" style="margin-bottom:12px">آدرس تحویل</h2>
@foreach ($addresses as $a)
<label class="opt"><input type="radio" name="address_id" value="{{ $a->id }}" @checked(old('address_id', $loop->first ? $a->id : null) == $a->id)><span><b>{{ $a->receiver_name }}</b> · <span class="ltr">{{ fa($a->receiver_mobile) }}</span><br><small style="color:#4a5568">{{ $a->province }}، {{ $a->city }}، {{ $a->address }}</small></span></label>
@endforeach
<label class="opt"><input type="radio" name="address_id" value="new" @checked($addresses->isEmpty() || old('address_id') === 'new')><b>آدرس جدید</b></label>
<div id="newaddr" style="margin-top:8px">
<div class="f2"><div class="f"><label for="rn">نام گیرنده</label><input id="rn" name="receiver_name" value="{{ old('receiver_name', trim($customer->first_name.' '.$customer->last_name)) }}"></div><div class="f"><label for="rm">موبایل گیرنده</label><input id="rm" name="receiver_mobile" class="ltr" value="{{ old('receiver_mobile', $customer->mobile) }}" style="direction:ltr;text-align:right"></div></div>
<div class="f2"><div class="f"><label for="pv">استان</label><input id="pv" name="province" value="{{ old('province', 'تهران') }}"></div><div class="f"><label for="ct">شهر</label><input id="ct" name="city" value="{{ old('city', 'تهران') }}"></div></div>
<div class="f"><label for="ad">آدرس کامل</label><textarea id="ad" name="address" rows="2">{{ old('address') }}</textarea></div>
<div class="f"><label for="pc">کد پستی (اختیاری)</label><input id="pc" name="postal_code" value="{{ old('postal_code') }}" style="direction:ltr;text-align:right"></div>
</div></div>
<div class="card"><h2 class="h2" style="margin-bottom:12px">روش دریافت</h2>
@foreach ($methods as $m)<label class="opt"><input type="radio" name="shipping_method_id" value="{{ $m->id }}" @checked(old('shipping_method_id', $loop->first ? $m->id : null) == $m->id)><span><b>{{ $m->title }}</b><br><small style="color:#4a5568">{{ $m->description }}</small></span></label>@endforeach
<div class="f" style="margin-top:12px"><label for="nt">توضیحات سفارش (اختیاری)</label><textarea id="nt" name="customer_note" rows="2">{{ old('customer_note') }}</textarea></div></div>
</section>
<aside class="card" style="flex:1 1 340px;min-width:0">
<h2 style="margin:0 0 12px;font-size:20px;font-weight:900;color:#0d2152">خلاصه سفارش</h2>
@foreach ($s['lines']->where('available', true) as $l)<div class="sum"><span>{{ $l['product']->name }} × {{ fa($l['qty']) }}</span><b>{{ toman($l['total']) }}</b></div>@endforeach
<hr style="border:none;border-top:1px solid #e3e9f4">
@if ($s['discount'])<div class="sum"><span>تخفیف</span><b style="color:#c2410c">−{{ toman($s['discount']) }}</b></div>@endif
@if ($s['tax_enabled'])<div class="sum"><span>مالیات بر ارزش افزوده</span><b>{{ toman($s['tax']) }}</b></div>@endif
<div class="sum"><span>هزینه ارسال</span><b>پس‌کرایه</b></div>
<div class="sum total"><span>مبلغ قابل پرداخت</span><span>{{ toman($s['grand']) }}</span></div>
<button class="btn block" style="margin-top:14px" type="submit">پرداخت آنلاین</button>
<small style="display:block;margin-top:8px;color:#4a5568">با ثبت سفارش، به درگاه امن بانکی منتقل می‌شوید.</small>
</aside>
</form>
</main>
@endsection
