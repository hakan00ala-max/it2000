@extends('admin.auth-layout')
@section('title', 'کد دومرحله‌ای')
@section('content')
<h1>کد برنامه احراز هویت</h1>
<p class="note">کد ۶ رقمی را از برنامه‌ی Google Authenticator (یا مشابه) وارد کنید.</p>
<form method="POST" action="{{ route('staff.2fa.verify') }}" style="display:flex;flex-direction:column;gap:12px">
@csrf
<label for="code">کد ۶ رقمی</label>
<input id="code" name="code" type="text" inputmode="numeric" maxlength="6" class="ltr" autocomplete="one-time-code" required autofocus>
<button type="submit">تایید و ورود</button>
</form>
@endsection
