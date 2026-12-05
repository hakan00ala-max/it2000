@unless ($isNew)
<div class="grid2">
<div class="card"><h2>@include('admin._icon', ['i' => 'tag'])تاریخچه قیمت</h2><div class="tw"><table><tr><th>تاریخ</th><th>قبل</th><th>بعد</th><th>درصد</th><th>توسط</th></tr>
@forelse ($priceHistory as $h)<tr><td>{{ jd($h->created_at) }}</td><td>{{ toman($h->old_price) }}</td><td>{{ toman($h->new_price) }}</td><td class="ltr">{{ fa($h->change_percent) }}٪</td><td>{{ $h->staff?->name }}</td></tr>@empty<tr><td colspan="5" class="muted" style="text-align:center">هنوز تغییری ثبت نشده.</td></tr>@endforelse</table></div></div>
<div class="card"><h2>@include('admin._icon', ['i' => 'box'])تاریخچه موجودی</h2><div class="tw"><table><tr><th>تاریخ</th><th>تغییر</th><th>موجودی</th><th>علت</th></tr>
@forelse ($stockHistory as $h)<tr><td>{{ jd($h->created_at) }}</td><td class="ltr">{{ fa($h->change) }}</td><td>{{ fa($h->quantity_after) }}</td><td>{{ ['order' => 'فروش', 'manual' => 'دستی', 'return' => 'مرجوعی', 'import' => 'ورود کالا'][$h->reason] ?? $h->reason }}</td></tr>@empty<tr><td colspan="4" class="muted" style="text-align:center">هنوز تغییری ثبت نشده.</td></tr>@endforelse</table></div></div>
</div>
@endunless
