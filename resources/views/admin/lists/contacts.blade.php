@extends('admin.layout')
@section('title', 'پیام‌های تماس')
@section('content')
<div class="page-head"><h1>پیام‌های فرم تماس</h1></div>
@forelse ($rows as $m)<div @class(['card', 'read' => $m->is_read])><div class="msg-head"><span><b>{{ $m->name }}</b> · <span class="ltr">{{ fa($m->mobile) }}</span></span><span class="actions">@unless ($m->is_read)<span class="b b-info">جدید</span>@endunless<small>{{ jd($m->created_at) }}</small></span></div><p>{{ $m->message }}</p>
<form method="POST" action="{{ route('admin.contacts.read', $m->id) }}">@csrf<button class="btn sm out">{{ $m->is_read ? 'علامت‌گذاری خوانده‌نشده' : 'خوانده شد' }}</button></form></div>@empty<div class="card"><div class="empty"><div class="ei">@include('admin._icon', ['i' => 'mail', 'px' => 28])</div><b>صندوق پیام‌ها خالی است</b><p>پیام‌هایی که از فرم «تماس با ما» فرستاده شوند اینجا می‌آیند.</p></div></div>@endforelse{{ $rows->links() }}
@endsection
