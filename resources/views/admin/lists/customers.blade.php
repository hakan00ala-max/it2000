@extends('admin.layout')
@section('title', 'مشتریان')
@section('content')
<div class="page-head"><div><h1>مشتریان</h1>@if (method_exists($rows, 'total'))<p class="sub">{{ fa($rows->total()) }} مشتری</p>@endif</div></div><div class="tools"><form role="search"><input name="q" value="{{ $q }}" placeholder="موبایل یا نام" aria-label="جستجوی مشتری"><button class="btn sm">جستجو</button></form></div>
<div class="tw"><table><thead><tr><th>نام</th><th>موبایل</th><th>سفارش‌ها</th><th>وضعیت</th><th>عضویت</th><th><span class="sr">عملیات</span></th></tr></thead><tbody>
@forelse ($rows as $c)<tr><td>{{ trim($c->first_name.' '.$c->last_name) ?: '—' }}</td><td class="ltr">{{ fa($c->mobile) }}</td><td>{{ fa($c->orders_count) }}</td><td><span class="b {{ $c->status === 'active' ? 'b-ok' : 'b-bad' }}">{{ $c->status === 'active' ? 'فعال' : 'مسدود' }}</span></td><td>{{ jd($c->created_at, 'Y/m/d') }}</td><td class="act"><a class="btn sm out" href="{{ route('admin.customers.show', $c->id) }}">مشاهده</a></td></tr>@empty<tr><td class="empty-cell" colspan="6"><div class="empty"><div class="ei">@include('admin._icon', ['i' => 'users', 'px' => 28])</div><b>مشتری‌ای پیدا نشد</b><p>@if (request()->filled('q'))عبارت دیگری را جستجو کنید.@else هنوز مشتری‌ای ثبت‌نام نکرده است.@endif</p></div></td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}
@endsection
