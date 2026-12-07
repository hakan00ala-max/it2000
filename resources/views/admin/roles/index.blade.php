@extends('admin.layout')
@section('title', 'نقش‌ها و سطح دسترسی')
@section('content')
@php($myCodes = \App\Support\StaffAccess::codes($me))
<div class="page-head"><div><h1>نقش‌ها و سطح دسترسی</h1><p class="sub">هر نقش مشخص می‌کند کارمند به کدام بخش‌های پنل دسترسی دارد.</p></div>
<div class="actions"><a class="btn out" href="{{ route('admin.staff.index') }}">@include('admin._icon', ['i' => 'badge', 'px' => 18])کارمندان و مدیران</a>
<a class="btn" href="{{ route('admin.roles.create') }}">@include('admin._icon', ['i' => 'plus', 'px' => 18])نقش جدید</a></div></div>
<div class="card role-steps"><b>چطور برای یک نفر دسترسی تعیین کنم؟</b>
<ol><li>اینجا یک نقش بسازید (مثلاً «اپراتور فروش») یا نقش موجود را ویرایش کنید و تیک بخش‌های مجاز را بزنید.</li>
<li>در <a href="{{ route('admin.staff.index') }}">کارمندان و مدیران</a> روی «افزودن کارمند» بزنید، موبایل و رمز اولیه را وارد کنید و همین نقش را برایش انتخاب کنید.</li></ol></div>
<div class="tw"><table><thead><tr><th>نقش</th><th>دسترسی‌ها</th><th>کارمندان</th><th><span class="sr">عملیات</span></th></tr></thead><tbody>
@foreach ($roles as $role)
@php($codes = $role->permissions->pluck('code'))
@php($editable = $role->code !== 'admin' && $codes->diff($myCodes)->isEmpty())
<tr><td><b>{{ $role->title }}</b>@if ($role->code === 'admin') <span class="b b-info">همه دسترسی‌ها</span>@elseif (in_array($role->code, \App\Support\StaffAccess::BUILT_IN, true)) <span class="b b-gray">پیش‌فرض</span>@endif</td>
<td><span class="num">{{ fa($codes->count()) }}</span> از {{ fa($total) }}
<div class="role-areas">@foreach (\App\Support\StaffAccess::grouped() as $area => $perms)@php($n = $perms->pluck('code')->intersect($codes)->count())@if ($n)<span class="b {{ $n === $perms->count() ? 'b-ok' : 'b-warn' }}">{{ $area }}@if ($n !== $perms->count()) ({{ fa($n) }}/{{ fa($perms->count()) }})@endif</span>@endif @endforeach</div></td>
<td><span class="num">{{ fa($role->staff_count) }}</span> نفر</td>
<td class="act"><div class="actions end">
@if ($editable)<a class="btn sm out" href="{{ route('admin.roles.edit', $role->id) }}">@include('admin._icon', ['i' => 'edit', 'px' => 16])ویرایش دسترسی‌ها</a>
@if (! in_array($role->code, \App\Support\StaffAccess::BUILT_IN, true))<form method="POST" action="{{ route('admin.roles.destroy', $role->id) }}" onsubmit="return confirm('این نقش حذف شود؟')">@csrf<button class="btn sm red" type="submit">@include('admin._icon', ['i' => 'trash', 'px' => 16])حذف</button></form>@endif
@else<span class="muted" title="{{ $role->code === 'admin' ? 'نقش ادمین همیشه همه دسترسی‌ها را دارد' : 'این نقش دسترسی‌هایی دارد که شما ندارید' }}">@include('admin._icon', ['i' => 'lock', 'px' => 16]) قفل</span>@endif
</div></td></tr>
@endforeach
</tbody></table></div>
@endsection
