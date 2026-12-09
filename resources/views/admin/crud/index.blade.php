@extends('admin.layout')
@section('title', $c['title'])
@section('content')
<div class="page-head"><div><h1>{{ $c['title'] }}</h1>@if (method_exists($rows, 'total'))<p class="sub">{{ fa($rows->total()) }} مورد</p>@endif</div>
<div class="actions">@if (! empty($c['head_link']))<a class="btn out" href="{{ route($c['head_link']['route']) }}">@include('admin._icon', ['i' => $c['head_link']['icon'] ?? 'shield', 'px' => 18]){{ $c['head_link']['label'] }}</a>@endif
@if (($c['can_create'] ?? true) !== false)<a class="btn" href="{{ route($c['route'].'.create') }}">@include('admin._icon', ['i' => 'plus', 'px' => 18])افزودن {{ $c['single'] ?? '' }}</a>@endif</div></div>
@if (! empty($c['search']) || ! empty($c['filters']))
<div class="tools">
<form method="GET" role="search">@if (! empty($c['search']))<input name="q" value="{{ $q }}" placeholder="جستجو..." aria-label="جستجو">@endif
@foreach (($c['filters'] ?? []) as $fk => $fo)<select name="{{ $fk }}" aria-label="{{ $fo['label'] }}" onchange="this.form.submit()"><option value="">{{ $fo['label'] }}</option>@foreach ($fo['options'] as $ov => $ol)<option value="{{ $ov }}" @selected((string) request($fk) === (string) $ov)>{{ $ol }}</option>@endforeach</select>@endforeach
@if (! empty($c['search']))<button class="btn sm" type="submit">جستجو</button>@endif
@if (collect(array_merge(['q'], array_keys($c['filters'] ?? [])))->contains(fn ($k) => request()->filled($k)))<a class="btn sm ghost" href="{{ route($c['route'].'.index') }}">حذف فیلترها</a>@endif</form>
</div>
@endif
<div class="tw"><table><thead><tr>@foreach ($c['columns'] as $col)<th>{{ $col['label'] }}</th>@endforeach<th><span class="sr">عملیات</span></th></tr></thead><tbody>
@forelse ($rows as $row)
<tr>@foreach ($c['columns'] as $col)
@php($v = data_get($row, $col['key']))
<td>@switch($col['type'] ?? 'text')
@case('bool')<span class="b {{ $v ? 'b-ok' : 'b-gray' }}">{{ $v ? 'بله' : 'خیر' }}</span>@break
@case('money')<span class="num nowrap">{{ $v === null ? '—' : toman($v) }}</span>@break
@case('date'){{ $v ? jd($v) : '—' }}@break
@case('due')<span class="nowrap">{{ $row->dueText() }}</span> <span class="b {{ $row->badge() }}">{{ $row->remainText() }}</span>@break
@case('image')@if ($v)<img src="{{ upload_url($v) }}" alt="" height="44" style="height:44px;width:auto">@endif @break
@case('map')@if ($col['key'] === 'status')<span class="b {{ ['active' => 'b-ok', 'published' => 'b-ok', 'draft' => 'b-gray', 'archived' => 'b-warn', 'disabled' => 'b-gray', 'hidden' => 'b-gray', 'sold' => 'b-info'][$v] ?? 'b-info' }}">{{ $col['map'][$v] ?? $v }}</span>@else{{ $col['map'][$v] ?? $v }}@endif @break
@case('num')@if ($col['key'] === 'stock_quantity' && (int) $v <= 0)<span class="b b-bad">ناموجود</span>@else<span class="num">{{ fa($v) }}</span>@endif @break
@default{{ \Illuminate\Support\Str::limit((string) $v, 70) }}
@endswitch</td>@endforeach
<td class="act"><div class="actions end">
@foreach (($c['actions'] ?? []) as $a)@if (! isset($a['if']) || $a['if']($row))@if (! empty($a['link']))<a class="btn sm {{ $a['class'] ?? 'out' }}" href="{{ route($a['route'], $row->id) }}">@if (! empty($a['icon']))@include('admin._icon', ['i' => $a['icon'], 'px' => 16])@endif{{ $a['label'] }}</a>@else<form method="POST" action="{{ route($a['route'], $row->id) }}" style="display:inline">@csrf<button class="btn sm {{ $a['class'] ?? 'out' }}" type="submit">{{ $a['label'] }}</button></form>@endif @endif @endforeach
<a class="btn sm out" href="{{ route($c['route'].'.edit', $row->id) }}">@include('admin._icon', ['i' => 'edit', 'px' => 16])ویرایش</a>
@if (($c['can_delete'] ?? true) !== false)<form method="POST" action="{{ route($c['route'].'.destroy', $row->id) }}" style="display:inline" onsubmit="return confirm('حذف شود؟')">@csrf<button class="btn sm red" type="submit" aria-label="حذف">@include('admin._icon', ['i' => 'trash', 'px' => 16])حذف</button></form>@endif</div></td></tr>
@empty<tr><td class="empty-cell" colspan="{{ count($c['columns']) + 1 }}"><div class="empty"><div class="ei">@include('admin._icon', ['i' => request()->filled('q') ? 'search' : 'inbox', 'px' => 28])</div><b>موردی یافت نشد</b><p>@if (request()->filled('q'))برای «{{ $q }}» نتیجه‌ای نبود. عبارت دیگری را امتحان کنید.@else هنوز {{ $c['single'] ?? 'موردی' }} ثبت نشده است.@endif</p></div></td></tr>@endforelse
</tbody></table></div>
{{ $rows->links() }}
@endsection
