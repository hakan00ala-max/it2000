@extends('layouts.simple')
@section('title', 'ورود / ثبت نام')
@section('content')
<h1>ورود یا ثبت نام</h1>
<p class="note">شماره موبایل خود را وارد کنید. یک کد تایید برایتان پیامک می‌شود. نیازی به رمز عبور نیست.</p>
<form method="POST" action="{{ route('login.send') }}" style="display:flex;flex-direction:column;gap:12px">
@csrf
<label for="mobile">شماره موبایل</label>
<input id="mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="tel" class="ltr" placeholder="09123456789" value="{{ old('mobile') }}" required autofocus>
<button type="submit">ارسال کد تایید</button>
</form>
@endsection
