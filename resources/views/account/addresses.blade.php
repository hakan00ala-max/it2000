@extends('account.layout')
@section('account')
<div class="card"><h1 class="h1">آدرس‌ها</h1>
@foreach ($addresses as $a)<div class="sum"><span><b>{{ $a->receiver_name }}</b> · {{ $a->province }}، {{ $a->city }}، {{ $a->address }}@if ($a->lat) · <a href="{{ \App\Support\AddressForm::mapLinks((float) $a->lat, (float) $a->lng)['Google Maps'] }}" target="_blank" rel="noopener" class="pin-ok">روی نقشه</a>@endif @if ($a->is_default)<span class="tag t-ok">پیش‌فرض</span>@endif</span>
<span style="display:flex;gap:6px">@unless ($a->is_default)<form method="POST" action="{{ route('account.addresses.default', $a->id) }}">@csrf<button class="btn sm out">پیش‌فرض</button></form>@endunless<form method="POST" action="{{ route('account.addresses.delete', $a->id) }}">@csrf<button class="btn sm red">حذف</button></form></span></div>@endforeach
<h2 class="h2" style="margin:14px 0 8px">آدرس جدید</h2>
<form method="POST" action="{{ route('account.addresses.store') }}">@csrf
@include('shop._address_fields', ['name' => trim($customer->first_name.' '.$customer->last_name), 'mobile' => $customer->mobile])
<button class="btn" type="submit">ذخیره آدرس</button></form></div>
@endsection
