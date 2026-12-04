<?php

namespace App\Http\Controllers\Admin;

use App\Models\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ArticleController extends CrudController
{
    protected string $perm = 'content.manage';

    protected function cfg(): array
    {
        return [
            'model' => Article::class, 'route' => 'admin.articles', 'title' => 'مجله و اخبار', 'single' => 'مطلب', 'search' => ['title'], 'slug_from' => 'title',
            'columns' => [['label' => 'عنوان', 'key' => 'title'], ['label' => 'وضعیت', 'key' => 'status', 'type' => 'map', 'map' => ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'archived' => 'بایگانی']], ['label' => 'تاریخ انتشار', 'key' => 'published_at', 'type' => 'date']],
            'fields' => [
                ['name' => 'title', 'label' => 'عنوان', 'rules' => 'required|max:200'],
                ['name' => 'summary', 'label' => 'خلاصه', 'type' => 'textarea', 'rows' => 3],
                ['name' => 'body', 'label' => 'متن مطلب', 'type' => 'textarea', 'rows' => 14],
                ['name' => 'cover_image', 'label' => 'تصویر شاخص', 'type' => 'image', 'dir' => 'articles'],
                ['name' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'rules' => 'required|in:draft,published,archived', 'options' => ['draft' => 'پیش‌نویس', 'published' => 'منتشر شود', 'archived' => 'بایگانی']],
                ['name' => 'published_at', 'label' => 'تاریخ انتشار (شمسی؛ خالی = همین حالا)', 'type' => 'datetime'],
            ],
        ];
    }

    protected function prepare(array $data, ?Model $m, Request $r): array
    {
        if (($data['status'] ?? '') === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $m?->published_at ?? now();
        }
        if (! $m) {
            $data['author_staff_id'] = $this->staffId();
        }

        return $data;
    }
}
