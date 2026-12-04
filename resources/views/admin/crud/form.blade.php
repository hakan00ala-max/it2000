@extends('admin.layout')
@section('title', $isNew ? 'افزودن '.$c['single'] : 'ویرایش '.$c['single'])
@section('content')
<h1>{{ $isNew ? 'افزودن '.$c['single'] : 'ویرایش '.$c['single'] }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $isNew ? route($c['route'].'.store') : route($c['route'].'.update', $m->id) }}" class="card">@csrf
<div class="grid2">
@foreach ($fields as $f)
@php($n = $f['name'])@php($type = $f['type'] ?? 'text')
@php($val = old($n, isset($f['value']) ? ($f['value'])($m) : ($type === 'datetime' ? jinput($m->{$n} ?? null) : ($m->{$n} ?? ($f['default'] ?? null)))))
@if ($type === 'checkbox')
<div class="f chk"><input type="hidden" name="{{ $n }}" value="0"><input type="checkbox" id="f_{{ $n }}" name="{{ $n }}" value="1" @checked((bool) $val)><label for="f_{{ $n }}">{{ $f['label'] }}</label>@if (! empty($f['help']))<small>{{ $f['help'] }}</small>@endif</div>
@else
<div class="f" @if (in_array($type, ['textarea'])) style="grid-column:1/-1" @endif><label for="f_{{ $n }}">{{ $f['label'] }}</label>
@if ($type === 'textarea')<textarea id="f_{{ $n }}" name="{{ $n }}" rows="{{ $f['rows'] ?? 4 }}">{{ $val }}</textarea>
@elseif ($type === 'select')<select id="f_{{ $n }}" name="{{ $n }}">@foreach ((is_callable($f['options']) ? ($f['options'])() : $f['options']) as $ov => $ol)<option value="{{ $ov }}" @selected((string) $val === (string) $ov)>{{ $ol }}</option>@endforeach</select>
@elseif ($type === 'image')@if ($m->{$n} ?? null)<img src="{{ upload_url($m->{$n}) }}" alt="" style="height:60px;margin-bottom:4px"><label style="font-weight:400"><input type="checkbox" name="{{ $n }}_remove" value="1" style="width:auto"> حذف تصویر فعلی</label>@endif<input id="f_{{ $n }}" type="file" name="{{ $n }}" accept="image/*">
@elseif ($type === 'readonly')<input value="{{ $val }}" disabled>
@else<input id="f_{{ $n }}" type="{{ $type === 'password' ? 'password' : ($type === 'number' ? 'number' : 'text') }}" name="{{ $n }}" value="{{ $type === 'password' ? '' : $val }}" @if ($type === 'number') step="any" @endif @if ($type === 'password') autocomplete="new-password" @endif @class(['ltr' => ($f['dir'] ?? '') === 'ltr' || $type === 'datetime']) @if ($type === 'datetime') placeholder="۱۴۰۵/۰۹/۲۰ ۱۸:۳۰" @endif>
@endif
@if (! empty($f['help']))<small>{{ $f['help'] }}</small>@endif</div>
@endif
@endforeach
</div>
@includeIf($c['extra_view'] ?? 'admin.crud._none')
<button class="btn" type="submit">ذخیره</button> <a class="btn gray" href="{{ route($c['route'].'.index') }}">بازگشت</a>
</form>
@includeIf(($c['after_view'] ?? 'admin.crud._none'))
@endsection
