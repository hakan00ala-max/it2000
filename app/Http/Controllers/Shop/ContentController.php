<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\License;
use App\Models\UsedItem;
use App\Support\Mobile;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function contact()
    {
        return view('shop.contact');
    }

    public function contactSend(Request $r)
    {
        if ($r->filled('website')) { // honeypot
            return back();
        }
        $d = $r->validate(['name' => 'required|string|max:100', 'mobile' => 'required|string|max:20', 'message' => 'required|string|min:5|max:2000'],
            [], ['name' => 'نام', 'mobile' => 'موبایل', 'message' => 'پیام']);
        $mobile = Mobile::normalize($d['mobile']);
        if (! $mobile) {
            return back()->withErrors(['mobile' => 'شماره موبایل معتبر نیست.'])->withInput();
        }
        ContactMessage::create(['name' => strip_tags($d['name']), 'mobile' => $mobile, 'message' => strip_tags($d['message']), 'ip' => $r->ip(), 'created_at' => now()]);

        return back()->with('status', 'پیام شما ثبت شد. به‌زودی با شما تماس می‌گیریم.');
    }

    public function licenses()
    {
        return view('shop.licenses', ['licenses' => License::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function usedIndex()
    {
        return view('shop.used_index', ['items' => UsedItem::visible()->with('images')->orderByRaw("status = 'sold'")->orderByDesc('id')->paginate(16)]);
    }

    public function usedShow(UsedItem $item)
    {
        abort_unless(in_array($item->status, ['active', 'sold']), 404);

        return view('shop.used_show', ['item' => $item->load('images')]);
    }

    public function blogIndex()
    {
        return view('shop.blog_index', ['articles' => Article::published()->with('category')->orderByDesc('published_at')->paginate(10)]);
    }

    public function blogShow(Article $article)
    {
        abort_unless($article->status === 'published', 404);
        $article->increment('view_count');

        $related = Article::published()->with('category')->whereKeyNot($article->id)
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$article->category_id ?? 0])
            ->orderByDesc('published_at')->limit(3)->get();

        return view('shop.blog_show', ['a' => $article->load('category'), 'related' => $related]);
    }
}
