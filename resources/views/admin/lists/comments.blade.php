@extends('admin.layout')
@section('title', 'نظرات')
@section('content')
<h1>نظرات مشتریان</h1>
<div class="tools"><nav class="seg" aria-label="فیلتر وضعیت">@foreach (['pending' => 'در انتظار تایید', 'approved' => 'تاییدشده', 'rejected' => 'ردشده', 'all' => 'همه'] as $k => $t)<a @class(['on' => $st === $k]) @if ($st === $k) aria-current="page" @endif href="{{ route('admin.comments.index', ['status' => $k]) }}">{{ $t }}</a>@endforeach</nav></div>
@forelse ($rows as $c)
<form method="POST" action="{{ route('admin.comments.update', $c->id) }}" class="card">@csrf
<div class="msg-head"><span><b>{{ $c->author_name }}</b> <span class="muted">درباره {{ $c->product?->name }}</span></span><span class="actions"><span class="stars" aria-label="{{ fa($c->rating) }} ستاره">{{ str_repeat('★', $c->rating) }}</span><small>{{ jd($c->created_at) }}</small><span class="b {{ ['pending' => 'b-warn', 'approved' => 'b-ok', 'rejected' => 'b-bad'][$c->status] }}">{{ ['pending' => 'در انتظار', 'approved' => 'تایید', 'rejected' => 'رد'][$c->status] }}</span></span></div>
<p>{{ $c->body }}</p><div class="f"><input aria-label="پاسخ فروشگاه" name="store_reply" value="{{ $c->store_reply }}" placeholder="پاسخ فروشگاه (اختیاری، زیر نظر نمایش داده می‌شود)"></div>
<div class="actions"><button class="btn sm green" name="action" value="approve">@include('admin._icon', ['i' => 'check', 'px' => 16])تایید و نمایش</button><button class="btn sm gray" name="action" value="reject">رد</button><button class="btn sm red" name="action" value="delete" onclick="return confirm('حذف شود؟')">حذف</button></div></form>
@empty<div class="card"><div class="empty"><div class="ei">@include('admin._icon', ['i' => 'chat', 'px' => 28])</div><b>نظری در این بخش نیست</b><p>نظرهای جدید مشتریان اینجا برای تایید نمایش داده می‌شوند.</p></div></div>@endforelse{{ $rows->links() }}
@endsection
