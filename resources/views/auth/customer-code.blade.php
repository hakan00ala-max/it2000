@extends('layouts.simple')
@section('title', 'کد تایید')
@section('content')
<h1>کد تایید را وارد کنید</h1>
<p class="note">کد ۶ رقمی به شماره <code>{{ $mobile }}</code> ارسال شد. کد ۲ دقیقه اعتبار دارد.</p>
@if (! empty($testCode))
<div class="test-code" role="status">نسخه آزمایشی: پیامک فرستاده نمی‌شود. کد ورود: <b class="ltr">{{ $testCode }}</b></div>
@endif
<form method="POST" action="{{ route('login.verify') }}" style="display:flex;flex-direction:column;gap:12px">
@csrf
<label for="code">کد تایید</label>
<input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="ltr" required autofocus>
<button type="submit">ورود</button>
</form>
<a href="{{ route('login') }}" class="note">اصلاح شماره یا دریافت کد جدید</a>
@endsection
