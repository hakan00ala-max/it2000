@extends('admin.layout')
@section('title', 'مشتریان')
@section('content')
<h1>مشتریان</h1><form class="tools"><input name="q" value="{{ $q }}" placeholder="موبایل یا نام"><button class="btn sm">جستجو</button></form>
<div class="tw"><table><tr><th>نام</th><th>موبایل</th><th>سفارش‌ها</th><th>وضعیت</th><th>عضویت</th><th></th></tr>
@foreach ($rows as $c)<tr><td>{{ trim($c->first_name.' '.$c->last_name) ?: '—' }}</td><td class="ltr">{{ fa($c->mobile) }}</td><td>{{ fa($c->orders_count) }}</td><td><span class="b {{ $c->status === 'active' ? 'b-ok' : 'b-bad' }}">{{ $c->status === 'active' ? 'فعال' : 'مسدود' }}</span></td><td>{{ jd($c->created_at, 'Y/m/d') }}</td><td><a class="btn sm out" href="{{ route('admin.customers.show', $c->id) }}">مشاهده</a></td></tr>@endforeach</table></div>{{ $rows->links() }}
@endsection
