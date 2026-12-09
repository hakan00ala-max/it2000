{{-- only staff ever see these: who they are acting as, and that visitors currently get the maintenance page --}}
@php($imp = \App\Support\Impersonation::current())
@if ($imp && $imp['type'] === 'customer')
<div class="staff-bar" role="status">
<span>👤 شما به جای مشتری «{{ $imp['name'] }}» وارد شده‌اید · سفارش و پرداخت در این حالت واقعی است</span>
<form method="POST" action="{{ route('admin.impersonate.stop') }}">@csrf<button type="submit">بازگشت به پنل مدیریت</button></form>
</div>
@endif
@if (auth('staff')->check() && \App\Support\SiteSwitch::maintenance())
<div class="staff-bar mt" role="status"><span>🛠 سایت الان برای بازدیدکننده‌ها بسته است و صفحه «در حال به‌روزرسانی» را می‌بینند؛ شما چون وارد پنل هستید سایت را عادی می‌بینید.</span>
@if (staff_can(\App\Support\SiteSwitch::PERM_MAINTENANCE))<a href="{{ route('staff.dashboard') }}#quick-actions" style="color:#fff;text-decoration:underline">باز کردن سایت</a>@endif
</div>
@endif
