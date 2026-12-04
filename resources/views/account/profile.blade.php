@extends('account.layout')
@section('account')
<div class="card"><h1 class="h1">اطلاعات حساب</h1>
<form method="POST" action="{{ route('account.profile.update') }}">@csrf
<div class="f2"><div class="f"><label>نام</label><input name="first_name" value="{{ old('first_name', $c->first_name) }}" required></div><div class="f"><label>نام خانوادگی</label><input name="last_name" value="{{ old('last_name', $c->last_name) }}" required></div></div>
<div class="f"><label>موبایل</label><input value="{{ fa($c->mobile) }}" disabled style="direction:ltr;text-align:right"></div>
<button class="btn" type="submit">ذخیره</button></form></div>
@endsection
