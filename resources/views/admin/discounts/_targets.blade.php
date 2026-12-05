<fieldset class="card" style="margin:12px 0"><legend><b>این کد روی چه کالاهایی اعمال شود؟</b></legend>
<p style="color:#64748b;margin-top:0">اگر هیچ‌کدام را انتخاب نکنید، تخفیف روی کل سبد خرید اعمال می‌شود. اگر انتخاب کنید، فقط کالاهایی که در یکی از این برندها یا دسته‌ها یا شناسه‌ها باشند تخفیف می‌گیرند.</p>
<div class="grid2">
<div class="f"><label for="t_brands">برندها</label><select id="t_brands" name="target_brands[]" multiple size="6">@foreach ($allBrands as $b)<option value="{{ $b->id }}" @selected(in_array($b->id, old('target_brands', $selBrands)))>{{ $b->name }}</option>@endforeach</select><small>برای انتخاب چندتایی، Ctrl (در مک Cmd) را نگه دارید.</small></div>
<div class="f"><label for="t_cats">دسته‌ها</label><select id="t_cats" name="target_categories[]" multiple size="6">@foreach ($allCategories as $c2)<option value="{{ $c2->id }}" @selected(in_array($c2->id, old('target_categories', $selCategories)))>{{ $c2->name }}</option>@endforeach</select></div>
<div class="f" style="grid-column:1/-1"><label for="t_products">شناسهٔ کالاها (اختیاری)</label><input id="t_products" name="target_products" class="ltr" value="{{ old('target_products', $selProducts) }}" placeholder="12, 45, 78"><small>شناسهٔ کالا در آدرس صفحهٔ ویرایش کالا دیده می‌شود. با ویرگول جدا کنید.</small></div>
</div></fieldset>
