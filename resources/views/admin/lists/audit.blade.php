@extends('admin.layout')
@section('title', 'گزارش فعالیت‌ها')
@section('content')
<h1>گزارش فعالیت کارمندان</h1>
<div class="tw"><table><thead><tr><th>زمان</th><th>کارمند</th><th>عملیات</th><th>مورد</th><th>IP</th></tr></thead><tbody>
@forelse ($rows as $a)<tr><td>{{ jd($a->created_at) }}</td><td>{{ $a->staff?->name ?? '—' }}</td>@php($nv = json_decode((string) $a->new_values, true) ?: [])<td>@isset(\App\Support\Audit::LABELS[$a->action])<span class="b b-info">{{ \App\Support\Audit::LABELS[$a->action] }}</span>@else<span class="b b-gray ltr">{{ $a->action }}</span>@endisset</td><td>{{ class_basename((string) $a->subject_type) }} {{ $a->subject_id }}@foreach (['name' => 'نام', 'reason' => 'دلیل', 'message' => 'پیام', 'impersonated_by' => 'انجام‌شده توسط'] as $k => $t)@if (! empty($nv[$k]))<br><small class="muted">{{ $t }}: {{ $nv[$k] }}</small>@endif @endforeach</td><td class="ltr">{{ $a->ip }}</td></tr>@empty<tr><td class="empty-cell" colspan="5"><div class="empty"><div class="ei">@include('admin._icon', ['i' => 'activity', 'px' => 28])</div><b>فعالیتی ثبت نشده</b><p>کارهای کارمندان در پنل اینجا ثبت می‌شود.</p></div></td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}
@endsection
