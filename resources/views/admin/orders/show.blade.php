@extends('admin.layout')
@section('title', 'سفارش '.$o->order_number)
@section('content')
<h1>سفارش {{ $o->order_number }} <span class="b {{ $o->statusBadge() }}">{{ $o->statusTitle() }}</span></h1>
<div class="grid2">
<div class="card"><h2>مشتری و آدرس</h2>
<div>{{ $o->ship_receiver_name }} · <span class="ltr">{{ fa($o->ship_receiver_mobile) }}</span></div>
<div>{{ $o->ship_province }}، {{ $o->ship_city }}، {{ $o->ship_address }} @if ($o->ship_postal_code)(کدپستی {{ fa($o->ship_postal_code) }})@endif</div>
<div>حساب مشتری: <a href="{{ route('admin.customers.show', $o->customer_id) }}"><span class="ltr">{{ fa($o->customer?->mobile) }}</span></a></div>
<div>روش دریافت: {{ $o->shippingMethod?->title }} (پس‌کرایه)</div>
@if ($o->customer_note)<div style="background:#fff7ed;padding:8px;border-radius:8px;margin-top:6px">توضیح مشتری: {{ $o->customer_note }}</div>@endif
<div style="margin-top:6px">تاریخ ثبت: {{ jd($o->created_at) }} @if ($o->paid_at)· پرداخت: {{ jd($o->paid_at) }}@endif</div></div>
<div class="card"><h2>پرداخت</h2>
@foreach ($o->payments as $p)<div>{{ $p->gateway?->title }} — {{ toman($p->amount_toman) }} — <span class="b {{ $p->status === 'success' ? 'b-ok' : ($p->status === 'failed' ? 'b-bad' : 'b-gray') }}">{{ ['initiated' => 'شروع‌شده', 'success' => 'موفق', 'failed' => 'ناموفق'][$p->status] }}</span> @if ($p->ref_id)<small class="ltr">ref: {{ $p->ref_id }}</small>@endif</div>@endforeach
</div></div>
<div class="card"><h2>اقلام</h2><div class="tw"><table><tr><th>کالا</th><th>قیمت واحد</th><th>تعداد</th><th>جمع</th></tr>
@foreach ($o->items as $i)<tr><td>{{ $i->product_name }}</td><td>{{ toman($i->unit_sale_price ?? $i->unit_price) }}</td><td>{{ fa($i->quantity) }}</td><td>{{ toman($i->line_total) }}</td></tr>@endforeach
@if ($o->coupon_amount)<tr><td colspan="3">کد تخفیف <span class="ltr">{{ $o->discount_code }}</span></td><td>−{{ toman($o->coupon_amount) }}</td></tr>@endif
@if ($o->tax_total)<tr><td colspan="3">مالیات بر ارزش افزوده</td><td>{{ toman($o->tax_total) }}</td></tr>@endif
<tr><th colspan="3">مبلغ کل پرداختی (بدون هزینه ارسال)</th><th>{{ toman($o->grand_total) }}</th></tr></table></div></div>

@if (staff_can('orders.update') && $o->payment_status === 'paid' && ! in_array($o->status, ['canceled', 'refunded']))
<div class="grid2">
<form method="POST" action="{{ route('admin.orders.status', $o->id) }}" class="card">@csrf<h2>تغییر وضعیت</h2>
<div class="f"><select name="status">@foreach (\App\Models\Order::MANUAL_STATUSES as $s)<option value="{{ $s }}" @selected($o->status === $s)>{{ \App\Models\Order::STATUSES[$s][0] }}</option>@endforeach</select></div>
<div class="f"><input name="note" placeholder="توضیح (اختیاری)"></div><button class="btn">ثبت وضعیت</button></form>
<form method="POST" action="{{ route('admin.orders.shipment', $o->id) }}" class="card">@csrf<h2>اطلاعات ارسال</h2>
<div class="f"><label>کد رهگیری</label><input name="tracking_code" value="{{ $o->shipment?->tracking_code }}" class="ltr"></div>
<div class="f"><label>نام پیک/باربری</label><input name="courier_name" value="{{ $o->shipment?->courier_name }}"></div>
<div class="f"><label>موبایل پیک</label><input name="courier_mobile" value="{{ $o->shipment?->courier_mobile }}" class="ltr"></div>
<div class="f"><label>توضیح</label><input name="shipping_note" value="{{ $o->shipment?->shipping_note }}"></div>
<div class="f"><label>اقدام</label><select name="mark"><option value="">فقط ذخیره</option><option value="shipped">ارسال شد (پیامک رهگیری به مشتری)</option><option value="ready_for_pickup">آماده تحویل حضوری</option><option value="delivered">تحویل شد</option></select></div>
<button class="btn">ذخیره</button></form></div>
@endif

<div class="grid2">
<div class="card"><h2>یادداشت‌های داخلی</h2>
<form method="POST" action="{{ route('admin.orders.note', $o->id) }}">@csrf<div class="f"><textarea name="note" rows="2" required></textarea></div><button class="btn sm">افزودن یادداشت</button></form>
@foreach ($o->notes as $n)<div style="border-top:1px solid #eef; padding:6px 0">{{ $n->note }}<br><small>{{ jd($n->created_at) }}</small></div>@endforeach</div>
<div class="card"><h2>تاریخچه وضعیت</h2>@foreach ($o->histories as $h)<div>{{ jd($h->created_at) }} — {{ \App\Models\Order::STATUSES[$h->to_status][0] ?? $h->to_status }} @if ($h->note)<small>({{ $h->note }})</small>@endif</div>@endforeach</div></div>

<div class="grid2">
@if (staff_can('orders.cancel') && ! in_array($o->status, ['canceled', 'refunded', 'delivered']))
<form method="POST" action="{{ route('admin.orders.cancel', $o->id) }}" class="card" onsubmit="return confirm('سفارش لغو شود؟')">@csrf<h2>لغو سفارش</h2><div class="f"><input name="note" placeholder="دلیل لغو" required></div><button class="btn red">لغو سفارش</button></form>
@endif
@if (staff_can('orders.refund') && $o->payment_status === 'paid')
<form method="POST" action="{{ route('admin.orders.refund', $o->id) }}" class="card">@csrf<h2>ثبت بازپرداخت</h2>
<div class="f"><label>مبلغ (تومان)</label><input type="number" name="amount" value="{{ $o->grand_total }}" max="{{ $o->grand_total }}" min="1" required></div>
<div class="f"><label>دلیل</label><input name="reason" required></div>
<div class="f chk"><input type="checkbox" name="done" value="1" id="dn"><label for="dn">وجه به مشتری واریز شده است</label></div><button class="btn">ثبت</button>
@foreach ($o->refunds as $rf)<div style="margin-top:6px">{{ toman($rf->amount) }} — {{ $rf->status === 'done' ? 'واریز شد' : 'در انتظار واریز' }} — {{ $rf->reason }}</div>@endforeach</form>
@endif
</div>
@endsection
