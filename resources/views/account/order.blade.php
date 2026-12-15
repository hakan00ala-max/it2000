@extends('account.layout')
@section('account')
<div class="card"><h1 class="h1">سفارش {{ $o->order_number }}</h1>
<p><span class="tag">{{ $o->statusTitle() }}</span> · {{ jd($o->created_at, 'Y/m/d H:i') }}</p>
@if ($o->payment_status === 'paid' && $o->payment_issue)<div class="alert err" role="alert">{{ $o->paymentIssueText() }}</div>@endif
@if ($o->status === 'pending_payment' && $o->payment_status !== 'paid')<p class="muted">@if ($o->isPaymentExpired()){{ \App\Models\Order::EXPIRED_TEXT }}@else مهلت پرداخت این سفارش تا {{ jd($o->paymentDeadline(), 'Y/m/d H:i') }} است؛ کالاها فقط هنگام رفتن به درگاه برای چند دقیقه برای شما رزرو می‌شوند.@endif</p>@endif
@foreach ($o->items as $i)<div class="sum"><span>{{ $i->product_name }} × {{ fa($i->quantity) }}</span><b>{{ toman($i->line_total) }}</b></div>@endforeach
@if ($o->coupon_amount)<div class="sum"><span>کد تخفیف <span class="ltr">{{ $o->discount_code }}</span></span><b class="neg">−{{ toman($o->coupon_amount) }}</b></div>@endif
@if ($o->tax_total)<div class="sum"><span>مالیات بر ارزش افزوده</span><b>{{ toman($o->tax_total) }}</b></div>@endif
<div class="sum total"><span>مبلغ کل</span><span>{{ toman($o->grand_total) }}</span></div>
<p style="color:var(--color-text-muted)">تحویل به: {{ $o->ship_receiver_name }}، {{ $o->ship_city }}، {{ $o->ship_address }}</p>
@if ($o->shipment)<p>کد رهگیری: <b class="ltr">{{ $o->shipment->tracking_code }}</b></p>@endif
@if ($o->isPayable() && \App\Support\SiteSwitch::paymentsPaused())@include('shop._payments_paused', ['compact' => true])@elseif ($o->isPayable())<form method="POST" action="{{ route('account.orders.pay', $o->order_number) }}">@csrf<button class="btn" type="submit">پرداخت سفارش</button></form>@endif</div>
@endsection
