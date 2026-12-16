<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;

class SeoController extends Controller
{
    public function sitemap()
    {
        $urls = [route('home'), route('contact'), route('used.index'), route('blog.index')];
        foreach (Category::where('is_active', true)->get() as $c) {
            $urls[] = route('category.show', $c->slug);
        }
        foreach (Product::active()->get(['slug']) as $p) {
            $urls[] = route('product.show', $p->slug);
        }
        foreach (Article::published()->get(['slug']) as $a) {
            $urls[] = route('blog.show', $a->slug);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>'.e($u).'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function robots()
    {
        if (app()->environment('staging')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']);
        }

        return response("User-agent: *\nDisallow: /admin\nDisallow: /account\nDisallow: /cart\nDisallow: /checkout\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
