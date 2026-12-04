<hr style="border:none;border-top:1px solid #e3e9f4;margin:14px 0">
<div class="f"><label>تصاویر محصول (چند فایل را همزمان انتخاب کنید؛ حداکثر ۳ مگابایت برای هر عکس)</label><input type="file" name="images[]" multiple accept="image/*">
@if (! $isNew && $m->images->count())<div class="imgs">@foreach ($m->images as $im)<label><img src="{{ upload_url($im->path) }}" alt=""><br><input type="radio" name="main_image" value="{{ $im->id }}" @checked($im->is_main)> تصویر اصلی<br><input type="checkbox" name="del_images[]" value="{{ $im->id }}"> حذف</label>@endforeach</div>@endif</div>
@if ($isNew)<p style="color:#64748b">پس از ذخیره، ویژگی‌های فنی بر اساس دسته قابل ورود خواهد بود.</p>
@elseif ($attrs->count())
<h2>مشخصات فنی</h2><div class="grid2">@foreach ($attrs as $a)
<div class="f"><label>{{ $a->name }}</label>
@if ($a->type === 'select' && $a->options->count())<select name="attr[{{ $a->id }}]"><option value="">—</option>@foreach ($a->options as $o)<option @selected(($attrValues[$a->id] ?? '') === $o->value)>{{ $o->value }}</option>@endforeach</select>
@else<input name="attr[{{ $a->id }}]" value="{{ $attrValues[$a->id] ?? '' }}">@endif</div>@endforeach</div>
@endif
