@extends('admin.auth-layout')
@section('title', 'ورود به پنل مدیریت')
@section('content')
<h1>ورود به پنل مدیریت</h1>
<p class="note">با شماره موبایل یا ایمیل و رمز عبور خود وارد شوید.</p>
<form method="POST" action="{{ route('staff.login.post') }}" style="display:flex;flex-direction:column;gap:12px">
@csrf
<label for="identifier">شماره موبایل یا ایمیل</label>
<input id="identifier" name="identifier" type="text" class="ltr" value="{{ old('identifier') }}" autocomplete="username" required autofocus>
<label for="password">رمز عبور</label>
<input id="password" name="password" type="password" class="ltr" autocomplete="current-password" required>
<button type="submit">ورود</button>
</form>
@endsection
