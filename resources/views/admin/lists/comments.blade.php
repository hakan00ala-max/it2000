@extends('admin.layout')
@section('title', 'نظرات')
@section('content')
<h1>نظرات مشتریان</h1>
<div class="tools">@foreach (['pending' => 'در انتظار تایید', 'approved' => 'تاییدشده', 'rejected' => 'ردشده', 'all' => 'همه'] as $k => $t)<a class="btn sm {{ $st === $k ? '' : 'out' }}" href="{{ route('admin.comments.index', ['status' => $k]) }}">{{ $t }}</a>@endforeach</div>
@forelse ($rows as $c)
<form method="POST" action="{{ route('admin.comments.update', $c->id) }}" class="card">@csrf
<div style="display:flex;justify-content:space-between;flex-wrap:wrap"><b>{{ $c->author_name }} — {{ $c->product?->name }}</b><span>{{ str_repeat('★', $c->rating) }} · {{ jd($c->created_at) }} · <span class="b {{ ['pending' => 'b-warn', 'approved' => 'b-ok', 'rejected' => 'b-bad'][$c->status] }}">{{ ['pending' => 'در انتظار', 'approved' => 'تایید', 'rejected' => 'رد'][$c->status] }}</span></span></div>
<p>{{ $c->body }}</p><div class="f"><input name="store_reply" value="{{ $c->store_reply }}" placeholder="پاسخ فروشگاه (اختیاری، زیر نظر نمایش داده می‌شود)"></div>
<button class="btn sm green" name="action" value="approve">تایید و نمایش</button> <button class="btn sm gray" name="action" value="reject">رد</button> <button class="btn sm red" name="action" value="delete" onclick="return confirm('حذف شود؟')">حذف</button></form>
@empty<div class="card">نظری نیست.</div>@endforelse{{ $rows->links() }}
@endsection
