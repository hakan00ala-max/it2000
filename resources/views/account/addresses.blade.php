@extends('account.layout')
@section('account')
<div class="card"><h1 class="h1">آدرس‌ها</h1>
@foreach ($addresses as $a)<div class="sum"><span><b>{{ $a->receiver_name }}</b> · {{ $a->province }}، {{ $a->city }}، {{ $a->address }} @if ($a->is_default)<span class="tag t-ok">پیش‌فرض</span>@endif</span>
<span style="display:flex;gap:6px">@unless ($a->is_default)<form method="POST" action="{{ route('account.addresses.default', $a->id) }}">@csrf<button class="btn sm out">پیش‌فرض</button></form>@endunless<form method="POST" action="{{ route('account.addresses.delete', $a->id) }}">@csrf<button class="btn sm red">حذف</button></form></span></div>@endforeach
<h2 class="h2" style="margin:14px 0 8px">آدرس جدید</h2>
<form method="POST" action="{{ route('account.addresses.store') }}">@csrf
<div class="f2"><div class="f"><label>نام گیرنده</label><input name="receiver_name" value="{{ old('receiver_name') }}" required></div><div class="f"><label>موبایل گیرنده</label><input name="receiver_mobile" value="{{ old('receiver_mobile') }}" required style="direction:ltr;text-align:right"></div></div>
<div class="f2"><div class="f"><label>استان</label><input name="province" value="{{ old('province', 'تهران') }}" required></div><div class="f"><label>شهر</label><input name="city" value="{{ old('city', 'تهران') }}" required></div></div>
<div class="f"><label>آدرس کامل</label><textarea name="address" rows="2" required>{{ old('address') }}</textarea></div>
<div class="f"><label>کد پستی</label><input name="postal_code" value="{{ old('postal_code') }}" style="direction:ltr;text-align:right"></div>
<button class="btn" type="submit">ذخیره آدرس</button></form></div>
@endsection
