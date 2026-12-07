@if (! empty($roleCards) && $roleCards->isNotEmpty())
<fieldset class="card"><legend><b>هر نقش به چه بخش‌هایی دسترسی دارد؟</b></legend>
<p class="hint">نقش مناسب را از فهرست بالا انتخاب کنید. برای ساختن نقش تازه یا تغییر تیک‌ها به <a href="{{ route('admin.roles.index') }}">نقش‌ها و سطح دسترسی</a> بروید.</p>
<div class="role-cards">@foreach ($roleCards as $rc)
<div class="role-card"><b>{{ $rc->title }}</b><div class="role-areas">@forelse (\App\Support\StaffAccess::grouped() as $area => $perms)@php($n = $perms->pluck('code')->intersect($rc->permissions->pluck('code'))->count())@if ($n)<span class="b {{ $n === $perms->count() ? 'b-ok' : 'b-warn' }}">{{ $area }}</span>@endif @empty @endforelse</div></div>
@endforeach</div></fieldset>
@endif
