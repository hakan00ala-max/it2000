@extends('admin.auth-layout')
@section('title', 'فعال‌سازی ورود دومرحله‌ای')
@section('content')
<h1>فعال‌سازی ورود دومرحله‌ای</h1>
<p class="note">۱) برنامه‌ی Google Authenticator یا Microsoft Authenticator را روی گوشی نصب کنید.<br>
۲) «افزودن حساب» و سپس «وارد کردن کلید» را بزنید و این کلید را وارد کنید:</p>
<p><code>{{ $secret }}</code></p>
<p class="note">(نوع کلید: زمان‌محور. نمایش QR در نسخه‌های بعدی اضافه می‌شود.)<br>
۳) کد ۶ رقمی نمایش‌داده‌شده را اینجا وارد کنید:</p>
<form method="POST" action="{{ route('staff.2fa.setup.confirm') }}" style="display:flex;flex-direction:column;gap:12px">
@csrf
<input name="code" type="text" inputmode="numeric" maxlength="6" class="ltr" required autofocus aria-label="کد ۶ رقمی">
<button type="submit">فعال‌سازی</button>
</form>
@endsection
