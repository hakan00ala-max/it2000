<div class="f"><label>تصاویر (چند فایل را همزمان انتخاب کنید)</label><input type="file" name="images[]" multiple accept="image/*">
@if (! $isNew && $m->images->count())<div class="imgs">@foreach ($m->images as $im)<label><img src="{{ upload_url($im->path) }}" alt=""><br><input type="checkbox" name="del_images[]" value="{{ $im->id }}"> حذف</label>@endforeach</div>@endif</div>
