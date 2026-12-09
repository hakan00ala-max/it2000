@extends('admin.layout')
@section('title', 'مشتری')
@section('content')
<h1>{{ trim($c->first_name.' '.$c->last_name) ?: 'مشتری' }} <small class="ltr">{{ fa($c->mobile) }}</small></h1>
<div class="actions" style="margin-bottom:var(--space-5)">
@if (staff_can('customers.edit'))<form method="POST" action="{{ route('admin.customers.toggle', $c->id) }}">@csrf<button class="btn sm {{ $c->status === 'active' ? 'red' : 'green' }}">{{ $c->status === 'active' ? 'مسدود کردن مشتری' : 'رفع مسدودی' }}</button></form>@endif
@if (staff_can(\App\Support\Impersonation::PERM) && $c->status !== 'suspended')<form method="POST" action="{{ route('admin.impersonate.customer', $c->id) }}" target="_blank">@csrf<button class="btn sm out" type="submit" title="سایت را دقیقاً همان‌طور که این مشتری می‌بیند ببینید: سبد، سفارش‌ها و آدرس‌هایش">@include('admin._icon', ['i' => 'eye', 'px' => 16])ورود به سایت به جای این مشتری</button></form>@endif
</div>
<div class="card"><h2>@include('admin._icon', ['i' => 'home'])آدرس‌ها</h2>@forelse ($c->addresses as $a)<div class="list-row">{{ $a->receiver_name }}: {{ $a->province }}، {{ $a->city }}، {{ $a->address }}</div>@empty<p class="hint">آدرسی ثبت نشده.</p>@endforelse</div>
<div class="card"><h2>@include('admin._icon', ['i' => 'receipt'])سفارش‌ها</h2><div class="tw"><table>@foreach ($c->orders as $o)<tr><td>{{ $o->order_number }}</td><td>{{ jd($o->created_at) }}</td><td>{{ toman($o->grand_total) }}</td><td><span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></td><td><a href="{{ route('admin.orders.show', $o->id) }}">مشاهده</a></td></tr>@endforeach</table></div></div>
@endsection
