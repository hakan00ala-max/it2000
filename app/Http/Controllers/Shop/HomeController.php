<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Banner;
use App\Models\Product;
use App\Models\UsedItem;

class HomeController extends Controller
{
    public function index()
    {
        $active = fn ($q) => $q->where('is_active', true)->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
        $base = fn () => Product::active()->withEffective()->with(['images', 'brand', 'category']);

        return view('shop.home', [
            'sliders' => Banner::where('type', 'slider')->where($active)->orderBy('sort_order')->get(),
            'sides' => Banner::where('type', 'side')->where($active)->orderBy('sort_order')->limit(3)->get(),
            'sale' => $base()->onSale()->orderByDesc('id')->limit(12)->get(),
            'featured' => $base()->where('is_featured', true)->limit(12)->get(),
            'latest' => $base()->orderByDesc('id')->limit(12)->get(),
            'used' => UsedItem::with('images')->where('status', 'active')->latest('id')->limit(4)->get(),
            'articles' => Article::published()->with('category')->latest('published_at')->limit(3)->get(),
        ]);
    }
}
