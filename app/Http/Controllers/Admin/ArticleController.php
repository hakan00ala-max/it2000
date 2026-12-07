<?php

namespace App\Http\Controllers\Admin;

use App\Models\Article;
use App\Support\Slug;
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
                ['name' => 'title', 'label' => 'عنوان', 'rules' => 'required_without:body|nullable|max:200', 'help' => 'اگر متن مارک‌داون با بخش --- شروع شود، از همان پر می‌شود.'],
                ['name' => 'summary', 'label' => 'خلاصه', 'type' => 'textarea', 'rows' => 3],
                ['name' => 'body', 'label' => 'متن مطلب', 'type' => 'textarea', 'rows' => 18, 'html' => true, 'rules' => 'nullable|string|max:200000',
                    'help' => 'در حالت مارک‌داون می‌توانید کل فایل مقاله را (همراه بخش --- بالای آن) اینجا بچسبانید؛ عنوان، نامک و فیلدهای سئو خودکار پر می‌شوند.'],
                ['name' => 'body_format', 'label' => 'قالب متن', 'type' => 'select', 'rules' => 'required|in:text,markdown',
                    'options' => ['markdown' => 'مارک‌داون (تیتر، جدول، فهرست)', 'text' => 'متن ساده']],
                ['name' => 'author_name', 'label' => 'نام نویسنده', 'rules' => 'nullable|max:120'],
                ['name' => 'meta_title', 'label' => 'عنوان سئو (meta title)', 'rules' => 'nullable|max:200', 'help' => 'خالی = همان عنوان'],
                ['name' => 'meta_description', 'label' => 'توضیح سئو (meta description)', 'type' => 'textarea', 'rows' => 2, 'rules' => 'nullable|max:300'],
                ['name' => 'focus_keyword', 'label' => 'کلمه کلیدی اصلی', 'rules' => 'nullable|max:120'],
                ['name' => 'keywords', 'label' => 'کلمات کلیدی دیگر (با ، جدا کنید)', 'rules' => 'nullable|max:1000'],
                ['name' => 'cover_image', 'label' => 'تصویر شاخص', 'type' => 'image', 'dir' => 'articles'],
                ['name' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'rules' => 'required|in:draft,published,archived', 'options' => ['draft' => 'پیش‌نویس', 'published' => 'منتشر شود', 'archived' => 'بایگانی']],
                ['name' => 'published_at', 'label' => 'تاریخ انتشار (شمسی؛ خالی = همین حالا)', 'type' => 'datetime'],
            ],
        ];
    }

    protected function prepare(array $data, ?Model $m, Request $r): array
    {
        $slugFrom = null;
        // A whole markdown file pasted into the body: take title / slug / SEO fields from its front matter.
        if (($data['body_format'] ?? '') === 'markdown' && str_starts_with(ltrim((string) $r->input('body')), '---')) {
            $fm = Article::attributesFromMarkdown((string) $r->input('body'));
            $data['body'] = $fm['body'] ?? $data['body'];
            foreach (['title', 'summary', 'meta_title', 'meta_description', 'focus_keyword', 'keywords', 'author_name'] as $k) {
                if (empty($data[$k]) && ! empty($fm[$k])) {
                    $data[$k] = $fm[$k];
                }
            }
            $slugFrom = $fm['slug'] ?? null;
        }
        if (empty($data['title'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['title' => 'عنوان مطلب را وارد کنید.']);
        }
        if (! $m) {
            $data['slug'] = Slug::unique(Article::class, $slugFrom ?? $data['title']);
        }
        if (($data['status'] ?? '') === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $m?->published_at ?? now();
        }
        if (! $m) {
            $data['author_staff_id'] = $this->staffId();
        }

        return $data;
    }
}
