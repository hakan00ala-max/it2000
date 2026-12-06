@extends('admin.auth-layout')
@section('title', 'تغییر رمز عبور')
@section('content')
<h1>تغییر رمز عبور</h1>
@if (auth('staff')->user()->must_change_password)<div class="err">برای ادامه باید رمز عبور خود را عوض کنید.</div>@endif
<form method="POST" action="{{ route('staff.password.update') }}" style="display:flex;flex-direction:column;gap:12px">
@csrf
<label for="current_password">رمز فعلی</label>
<input id="current_password" name="current_password" type="password" class="ltr" autocomplete="current-password" required>
<label for="password">رمز جدید (حداقل ۱۲ حرف، شامل حروف بزرگ و کوچک لاتین و عدد)</label>
<input id="password" name="password" type="password" class="ltr" autocomplete="new-password" required>
<label for="password_confirmation">تکرار رمز جدید</label>
<input id="password_confirmation" name="password_confirmation" type="password" class="ltr" autocomplete="new-password" required>
<button type="submit">ذخیره رمز جدید</button>
@unless (auth('staff')->user()->must_change_password)<a class="auth-back" style="text-align:center" href="{{ route('staff.dashboard') }}">→ بازگشت به پنل مدیریت</a>@endunless
</form>
@endsection
