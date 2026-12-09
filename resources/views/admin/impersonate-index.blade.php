@extends('admin.layout')
@section('title', 'ورود به‌جای کاربر')
@section('content')
<div class="page-head"><div><h1>ورود به‌جای کاربر</h1><p class="sub">پنل یا سایت را دقیقاً همان‌طور ببینید که یک کارمند یا مشتری می‌بیند · فقط مشاهده</p></div></div>

<div class="card"><div class="card-head"><h2>@include('admin._icon', ['i' => 'badge'])کارمندان و مدیران</h2></div>
<div class="tw"><table><thead><tr><th>نام</th><th>نقش</th><th class="hide-m">موبایل</th><th><span class="sr">عملیات</span></th></tr></thead><tbody>
@foreach ($staff as $row)<tr><td>{{ $row['u']->name }}</td><td>{{ $row['u']->role?->title }}</td><td class="ltr hide-m">{{ fa($row['u']->mobile) }}</td>
<td class="act">@if ($row['why'])<span class="muted sm">{{ $row['u']->id === auth('staff')->id() ? 'خودتان' : ($row['u']->isActive() ? 'ادمین / دسترسی بیشتر' : 'غیرفعال') }}</span>@else<a class="btn sm out" href="{{ route('impersonate.staff', $row['u']->id) }}">@include('admin._icon', ['i' => 'eye', 'px' => 16])ورود به‌جای او</a>@endif</td></tr>@endforeach
</tbody></table></div></div>

<div class="card"><div class="card-head"><h2>@include('admin._icon', ['i' => 'users'])مشتریان</h2></div>
<form class="tools" role="search" method="GET" action="{{ route('impersonate.index') }}"><input name="q" value="{{ $q }}" placeholder="موبایل یا نام مشتری" aria-label="جستجوی مشتری"><button class="btn sm">@include('admin._icon', ['i' => 'search', 'px' => 16])جستجو</button></form>
@if ($q === '')<p class="hint">شماره موبایل یا نام مشتری را جستجو کنید.</p>
@else
<div class="tw"><table><thead><tr><th>نام</th><th>موبایل</th><th>وضعیت</th><th><span class="sr">عملیات</span></th></tr></thead><tbody>
@forelse ($customers as $c)<tr><td>{{ trim($c->first_name.' '.$c->last_name) ?: '—' }}</td><td class="ltr">{{ fa($c->mobile) }}</td><td><span class="b {{ $c->status === 'active' ? 'b-ok' : 'b-bad' }}">{{ $c->status === 'active' ? 'فعال' : 'مسدود' }}</span></td>
<td class="act">@if ($c->status === 'active')<a class="btn sm out" href="{{ route('impersonate.customer', $c->id) }}">@include('admin._icon', ['i' => 'eye', 'px' => 16])ورود به‌جای او</a>@endif</td></tr>
@empty<tr><td colspan="4" class="empty-cell"><div class="empty sm"><b>مشتری‌ای با «{{ $q }}» پیدا نشد</b></div></td></tr>@endforelse
</tbody></table></div>
@endif
</div>
@endsection
