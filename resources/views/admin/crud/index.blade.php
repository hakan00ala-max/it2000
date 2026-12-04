@extends('admin.layout')
@section('title', $c['title'])
@section('content')
<h1>{{ $c['title'] }}</h1>
<div class="tools">
<form method="GET" style="display:flex;gap:8px">@if (! empty($c['search']))<input name="q" value="{{ $q }}" placeholder="جستجو...">@endif
@foreach (($c['filters'] ?? []) as $fk => $fo)<select name="{{ $fk }}" onchange="this.form.submit()"><option value="">{{ $fo['label'] }}</option>@foreach ($fo['options'] as $ov => $ol)<option value="{{ $ov }}" @selected((string) request($fk) === (string) $ov)>{{ $ol }}</option>@endforeach</select>@endforeach
@if (! empty($c['search']))<button class="btn sm" type="submit">جستجو</button>@endif</form>
@if (($c['can_create'] ?? true) !== false)<a class="btn" href="{{ route($c['route'].'.create') }}">+ افزودن</a>@endif
</div>
<div class="tw"><table><thead><tr>@foreach ($c['columns'] as $col)<th>{{ $col['label'] }}</th>@endforeach<th></th></tr></thead><tbody>
@forelse ($rows as $row)
<tr>@foreach ($c['columns'] as $col)
@php($v = data_get($row, $col['key']))
<td>@switch($col['type'] ?? 'text')
@case('bool')<span class="b {{ $v ? 'b-ok' : 'b-gray' }}">{{ $v ? 'بله' : 'خیر' }}</span>@break
@case('money'){{ $v === null ? '—' : toman($v) }}@break
@case('date'){{ $v ? jd($v) : '—' }}@break
@case('image')@if ($v)<img src="{{ upload_url($v) }}" alt="" style="height:40px">@endif @break
@case('map'){{ $col['map'][$v] ?? $v }}@break
@case('num'){{ fa($v) }}@break
@default{{ \Illuminate\Support\Str::limit((string) $v, 70) }}
@endswitch</td>@endforeach
<td style="white-space:nowrap">
@foreach (($c['actions'] ?? []) as $a)<form method="POST" action="{{ route($a['route'], $row->id) }}" style="display:inline">@csrf<button class="btn sm {{ $a['class'] ?? 'out' }}" type="submit">{{ $a['label'] }}</button></form> @endforeach
<a class="btn sm out" href="{{ route($c['route'].'.edit', $row->id) }}">ویرایش</a>
@if (($c['can_delete'] ?? true) !== false)<form method="POST" action="{{ route($c['route'].'.destroy', $row->id) }}" style="display:inline" onsubmit="return confirm('حذف شود؟')">@csrf<button class="btn sm red" type="submit">حذف</button></form>@endif</td></tr>
@empty<tr><td colspan="{{ count($c['columns']) + 1 }}" style="text-align:center;color:#64748b">موردی یافت نشد.</td></tr>@endforelse
</tbody></table></div>
{{ $rows->links() }}
@endsection
