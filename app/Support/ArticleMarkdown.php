<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Turns an article's markdown body into safe HTML for the blog page.
 * - Raw HTML in the text is escaped and unsafe links (javascript: etc.) are dropped.
 * - The page already shows the title as <h1>, so a leading "# ..." line is removed.
 * - A relative image (e.g. images/x.jpg) is looked up in storage/app/public/articles/;
 *   if the file is not there the image is left out instead of showing a broken picture.
 * - Tables are wrapped so they scroll sideways on phones.
 */
class ArticleMarkdown
{
    public static function toHtml(?string $markdown): string
    {
        $md = str_replace(["\r\n", "\r"], "\n", (string) $markdown);
        $md = preg_replace('/\A\s*#[ \t]+[^\n]*\n/u', '', $md, 1);
        $md = self::resolveImages($md);

        $html = (string) (new GithubFlavoredMarkdownConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]))->convert($md);

        $html = str_replace(['<table>', '</table>'], ['<div class="table-wrap"><table>', '</table></div>'], $html);

        return str_replace('<img ', '<img loading="lazy" ', $html);
    }

    /** Images whose file is missing are removed; found local files get their public URL. */
    public static function resolveImages(string $md): string
    {
        return preg_replace_callback('/!\[([^\]]*)\]\(\s*<?([^)\s>]+)>?(\s+"[^"]*")?\s*\)/u', function ($m) {
            $src = $m[2];
            if (preg_match('#^(https?:)?//#i', $src) || str_starts_with($src, '/')) {
                return $m[0];
            }
            $file = 'articles/'.basename(rawurldecode($src));
            if (Storage::disk('public')->exists($file)) {
                return '!['.$m[1].']('.Storage::disk('public')->url($file).($m[3] ?? '').')';
            }

            return '';
        }, $md);
    }

    /** Relative image paths in the text whose file has not been uploaded yet. */
    public static function missingImages(?string $markdown): array
    {
        preg_match_all('/!\[[^\]]*\]\(\s*<?([^)\s>]+)>?/u', (string) $markdown, $m);

        return array_values(array_filter($m[1], fn ($src) => ! preg_match('#^(https?:)?//#i', $src) && ! str_starts_with($src, '/')
            && ! Storage::disk('public')->exists('articles/'.basename(rawurldecode($src)))));
    }
}
