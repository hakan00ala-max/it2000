@extends('admin.layout')
@section('title', $role->exists ? 'ویرایش نقش' : 'نقش جدید')
@section('content')
<div class="page-head"><div><h1>{{ $role->exists ? 'ویرایش نقش' : 'نقش جدید' }}</h1>@if ($role->exists)<p class="sub">{{ $role->title }}</p>@endif</div>
<a class="btn ghost" href="{{ route('admin.roles.index') }}">→ بازگشت به نقش‌ها</a></div>
<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role->id) : route('admin.roles.store') }}" class="card">@csrf
<div class="grid2"><div class="f"><label for="f_title">نام نقش</label><input id="f_title" name="title" value="{{ old('title', $role->title) }}" maxlength="60" required placeholder="مثلاً: اپراتور فروش"><small>همین نام هنگام تعریف کارمند در فهرست «نقش» دیده می‌شود.</small></div></div>
<h2 class="role-h">به چه بخش‌هایی دسترسی داشته باشد؟</h2>
<p class="hint">تیک هر کاری را که این نقش مجاز است بزنید. هر چیزی که تیک نخورد، برای این نقش در منو دیده نمی‌شود و صفحه‌اش باز نمی‌شود.@if (count($mine) && collect($groups)->flatten()->pluck('code')->diff($mine)->isNotEmpty()) گزینه‌های قفل‌شده را خودتان ندارید، پس نمی‌توانید به دیگران بدهید.@endif</p>
<div class="perm-grid">
@foreach ($groups as $area => $perms)
<fieldset class="perm-group" data-group><legend>{{ $area }}</legend>
<label class="perm-all"><input type="checkbox" data-all> همه موارد این بخش</label>
@foreach ($perms as $p)
@php($locked = ! in_array($p->code, $mine, true))
<label @class(['perm', 'locked' => $locked])><input type="checkbox" name="permissions[]" value="{{ $p->code }}" @checked(in_array($p->code, $selected, true)) @disabled($locked)>
<span>{{ $p->title }}@if ($p->code === 'staff.manage') <small class="b b-warn">حساس: می‌تواند کارمند و نقش تعریف کند</small>@endif</span>@if ($locked)@include('admin._icon', ['i' => 'lock', 'px' => 14])@endif</label>
@endforeach
</fieldset>
@endforeach
</div>
<div class="form-foot"><button class="btn" type="submit">@include('admin._icon', ['i' => 'check', 'px' => 18])ذخیره نقش</button><a class="btn gray" href="{{ route('admin.roles.index') }}">بازگشت</a></div>
</form>
<script>
document.querySelectorAll('[data-group]').forEach(function (g) {
  var all = g.querySelector('[data-all]'), boxes = g.querySelectorAll('input[name="permissions[]"]:not(:disabled)');
  function sync() { var on = 0; boxes.forEach(function (b) { if (b.checked) on++; }); all.checked = boxes.length > 0 && on === boxes.length; all.indeterminate = on > 0 && on < boxes.length; }
  all.disabled = boxes.length === 0;
  all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); });
  boxes.forEach(function (b) { b.addEventListener('change', sync); });
  sync();
});
</script>
@endsection
