@extends('admin.layout')
@section('title', 'پیام‌های تماس')
@section('content')
<h1>پیام‌های فرم تماس</h1>
@forelse ($rows as $m)<div class="card" style="{{ $m->is_read ? 'opacity:.7' : '' }}"><b>{{ $m->name }}</b> · <span class="ltr">{{ fa($m->mobile) }}</span> · {{ jd($m->created_at) }}<p>{{ $m->message }}</p>
<form method="POST" action="{{ route('admin.contacts.read', $m->id) }}">@csrf<button class="btn sm out">{{ $m->is_read ? 'علامت‌گذاری خوانده‌نشده' : 'خوانده شد' }}</button></form></div>@empty<div class="card">پیامی نیست.</div>@endforelse{{ $rows->links() }}
@endsection
