<?php

namespace App\Models;

use App\Support\ArticleMarkdown;
use App\Support\FrontMatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Article extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes;
    protected $guarded = ['id'];
    protected $casts = ['published_at' => 'datetime'];
    public function category() { return $this->belongsTo(ArticleCategory::class, 'category_id'); }
    public function author() { return $this->belongsTo(StaffUser::class, 'author_staff_id'); }
    public function scopePublished($q) { return $q->where('status', 'published')->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now())); }

    /** Body as safe HTML: markdown is rendered, plain text keeps its line breaks. */
    public function bodyHtml(): string
    {
        return $this->body_format === 'markdown'
            ? ArticleMarkdown::toHtml($this->body)
            : nl2br(e((string) $this->body));
    }

    /**
     * Body HTML with an id on every <h2>, plus the table of contents built from them.
     *
     * @return array{0: string, 1: array<int, array{id: string, text: string}>}
     */
    public function bodyWithToc(): array
    {
        $toc = [];
        $html = preg_replace_callback('~<h2>(.*?)</h2>~su', function ($m) use (&$toc) {
            $id = 'sec-'.(count($toc) + 1);
            $text = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $toc[] = ['id' => $id, 'text' => preg_replace('/^[\d۰-۹]+\s*[.)\-–:]\s*/u', '', $text)]; // the list numbers itself

            return '<h2 id="'.$id.'">'.$m[1].'</h2>';
        }, $this->bodyHtml());

        return [$html, $toc];
    }

    /** Card / social picture: the cover image, else the first picture inside a markdown body. */
    public function thumbnailUrl(): ?string
    {
        if ($this->cover_image) {
            return upload_url($this->cover_image);
        }
        if ($this->body_format === 'markdown' && preg_match('/!\[[^\]]*\]\(\s*<?[^)\s>]+>?/u', (string) $this->body)) {
            $md = ArticleMarkdown::resolveImages((string) $this->body);
            if (preg_match('/!\[[^\]]*\]\(\s*<?([^)\s>]+)>?/u', $md, $m) && preg_match('#^(https?:)?//|^/#i', $m[1])) {
                return $m[1];
            }
        }

        return null;
    }

    /** Estimated minutes to read (about 200 Persian words a minute), at least 1. */
    public function readingMinutes(): int
    {
        $text = strip_tags($this->body_format === 'markdown' ? ArticleMarkdown::toHtml($this->body) : (string) $this->body);
        $words = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY));

        return max(1, (int) round($words / 200));
    }

    /** Short teaser for cards: summary, else the start of the text. */
    public function excerpt(int $limit = 140): string
    {
        $text = $this->summary ?: $this->meta_description;
        if (! $text) {
            $text = strip_tags($this->body_format === 'markdown' ? ArticleMarkdown::toHtml($this->body) : (string) $this->body);
        }

        return Str::limit(trim(preg_replace('/\s+/u', ' ', (string) $text)), $limit);
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    public function seoDescription(): string
    {
        $text = $this->meta_description ?: $this->summary;
        if (! $text && $this->body) {
            $text = $this->body_format === 'markdown' ? strip_tags(ArticleMarkdown::toHtml($this->body)) : $this->body;
        }

        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text))), 160);
    }

    /** focus keyword first, then the rest, without duplicates. */
    public function keywordList(): array
    {
        $all = array_merge([(string) $this->focus_keyword], preg_split('/[,،\n]+/u', (string) $this->keywords));

        return array_values(array_unique(array_filter(array_map('trim', $all))));
    }

    /**
     * Article attributes from a markdown file with front matter
     * (title, meta_title, meta_description, slug, focus_keyword, secondary_keywords, author, summary).
     */
    public static function attributesFromMarkdown(string $text): array
    {
        [$meta, $body] = FrontMatter::parse($text);
        $body = trim($body);
        $title = (string) ($meta['title'] ?? '');
        if ($title === '' && preg_match('/\A#[ \t]+(.+)$/mu', $body, $h)) {
            $title = trim($h[1]);
        }
        $keywords = $meta['secondary_keywords'] ?? $meta['keywords'] ?? [];
        $str = fn ($k) => isset($meta[$k]) && ! is_array($meta[$k]) && trim($meta[$k]) !== '' ? trim($meta[$k]) : null;

        $cap = fn ($v, $n) => $v === null ? null : mb_substr($v, 0, $n);

        return array_filter([
            'title' => $cap($title ?: null, 255),
            'slug' => $cap($str('slug'), 190),
            'summary' => $str('summary') ?? $str('meta_description'),
            'meta_title' => $cap($str('meta_title'), 200),
            'meta_description' => $cap($str('meta_description'), 300),
            'focus_keyword' => $cap($str('focus_keyword'), 120),
            'keywords' => implode('، ', array_filter(array_map('trim', (array) $keywords))) ?: null,
            'author_name' => $cap($str('author'), 120),
            'body' => $body,
            'body_format' => 'markdown',
        ], fn ($v) => $v !== null);
    }
}
