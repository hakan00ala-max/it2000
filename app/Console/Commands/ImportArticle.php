<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Support\ArticleMarkdown;
use App\Support\FrontMatter;
use App\Support\Slug;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Adds (or updates) blog articles from markdown files with front matter.
 * Running it again updates the same article (matched by slug); nothing is deleted.
 *
 *   php artisan it2000:import-article                       (every file in database/content/articles)
 *   php artisan it2000:import-article path/to/article.md
 *   php artisan it2000:import-article --draft               (save as draft, publish later in the admin panel)
 */
class ImportArticle extends Command
{
    protected $signature = 'it2000:import-article {file?* : markdown file(s); empty = database/content/articles/*.md}
        {--draft : Save new articles as draft}
        {--author= : Author name, if the file has none}';

    protected $description = 'افزودن یا به‌روزرسانی مقاله‌ی مجله از فایل مارک‌داون';

    public function handle(): int
    {
        $files = $this->argument('file') ?: glob(database_path('content/articles/*.md')) ?: [];
        if (! $files) {
            $this->error('فایلی برای وارد کردن پیدا نشد.');

            return self::FAILURE;
        }

        $failed = false;
        foreach ($files as $file) {
            if (! is_file($file) || ! is_readable($file)) {
                $this->error("فایل پیدا نشد: $file");
                $failed = true;

                continue;
            }
            $text = (string) file_get_contents($file);
            $data = Article::attributesFromMarkdown($text);
            $this->copyImages($data['body'] ?? '', dirname($file));
            if ($cover = $this->copyCover(FrontMatter::parse($text)[0]['cover'] ?? null, dirname($file))) {
                $data['cover_image'] = $cover;
            }
            if (empty($data['title']) || trim($data['body'] ?? '') === '') {
                $this->error('عنوان یا متن مقاله خالی است: '.basename($file));
                $failed = true;

                continue;
            }
            if (empty($data['author_name']) && $this->option('author')) {
                $data['author_name'] = $this->option('author');
            }
            $data['slug'] = Slug::make($data['slug'] ?? $data['title']);

            $article = Article::withTrashed()->where('slug', $data['slug'])->first();
            if ($article) {
                $article->fill($data);
                if ($article->trashed()) {
                    $article->restore();
                }
                $article->save();
                $this->info("به‌روز شد: {$article->title}");
            } else {
                $draft = (bool) $this->option('draft');
                $article = Article::create($data + [
                    'status' => $draft ? 'draft' : 'published',
                    'published_at' => $draft ? null : now(),
                ]);
                $this->info("اضافه شد: {$article->title}");
            }
            $this->line('  آدرس: '.route('blog.show', $article->slug).($article->status === 'published' ? '' : '  (پیش‌نویس)'));

            foreach (ArticleMarkdown::missingImages($article->body) as $img) {
                $this->warn('  تصویر «'.basename($img).'» هنوز آپلود نشده و فعلاً نمایش داده نمی‌شود. آن را در storage/app/public/articles/ بگذارید.');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** Pictures that sit next to the markdown file (e.g. images/x.jpg) are copied to storage/app/public/articles/. */
    private function copyImages(string $markdown, string $dir): void
    {
        $disk = Storage::disk('public');
        foreach (ArticleMarkdown::missingImages($markdown) as $src) {
            $path = $dir.'/'.ltrim(rawurldecode($src), '/');
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (str_contains($src, '..') || ! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) || ! is_file($path)) {
                continue;
            }
            $disk->put('articles/'.basename($path), (string) file_get_contents($path));
            $this->line('  تصویر کپی شد: '.basename($path));
        }
    }

    /**
     * Front matter `cover: images/x.webp` (next to the markdown file) becomes the article's cover picture.
     * Returns the stored path (articles/x.webp), or null when there is no usable file.
     */
    private function copyCover(mixed $cover, string $dir): ?string
    {
        if (! is_string($cover) || trim($cover) === '' || str_contains($cover, '..')) {
            return null;
        }
        $path = $dir.'/'.ltrim(trim($cover), '/');
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ! is_file($path)) {
            $this->warn('  تصویر شاخص «'.basename($cover).'» کنار فایل مقاله پیدا نشد.');

            return null;
        }
        $stored = 'articles/'.basename($path);
        $disk = Storage::disk('public');
        if (! $disk->exists($stored)) {
            $disk->put($stored, (string) file_get_contents($path));
            $this->line('  تصویر شاخص کپی شد: '.basename($path));
        }

        return $stored;
    }
}
