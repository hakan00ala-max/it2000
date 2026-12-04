@extends('admin.layout')
@section('title', 'گزارش فعالیت‌ها')
@section('content')
<h1>گزارش فعالیت کارمندان</h1>
<div class="tw"><table><tr><th>زمان</th><th>کارمند</th><th>عملیات</th><th>مورد</th><th>IP</th></tr>
@foreach ($rows as $a)<tr><td>{{ jd($a->created_at) }}</td><td>{{ $a->staff?->name ?? '—' }}</td><td class="ltr">{{ $a->action }}</td><td>{{ class_basename((string) $a->subject_type) }} {{ $a->subject_id }}</td><td class="ltr">{{ $a->ip }}</td></tr>@endforeach</table></div>{{ $rows->links() }}
@endsection
