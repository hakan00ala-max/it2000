@forelse ($orders as $o)
<a class="sum" href="{{ route('account.orders.show', $o->order_number) }}" style="color:inherit"><span>{{ $o->order_number }} · {{ jd($o->created_at, 'Y/m/d') }}</span><span><span class="tag">{{ $o->statusTitle() }}</span> <b>{{ toman($o->grand_total) }}</b></span></a>
@empty<p>هنوز سفارشی ثبت نکرده‌اید.</p>@endforelse
