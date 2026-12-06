<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductComment;
use App\Services\Notifier;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(Product $product)
    {
        abort_unless($product->status === 'active', 404);
        $product->increment('view_count');
        $product->load(['images', 'category', 'brand', 'approvedComments']);

        $specs = $product->attributeValues()->with('attribute')->get()
            ->map(fn ($v) => ['k' => $v->attribute?->name, 'v' => $v->value])->filter(fn ($s) => $s['k'])->values();

        $similar = Product::active()->withEffective()->with(['images', 'brand', 'category'])
            ->where('category_id', $product->category_id)->where('id', '!=', $product->id)->inRandomOrder()->limit(4)->get();

        return view('shop.product', [
            'p' => $product, 'specs' => $specs, 'similar' => $similar,
            'avg' => round((float) $product->approvedComments->avg('rating'), 1),
        ]);
    }

    public function comment(Request $r, Product $product)
    {
        abort_unless($product->status === 'active' && $product->allow_comments, 403);
        $data = $r->validate([
            'rating' => 'required|integer|between:1,5',
            'body' => 'required|string|min:5|max:1000',
        ], [], ['rating' => 'امتیاز', 'body' => 'متن نظر']);

        $customer = auth('web')->user();
        $name = trim(($customer->first_name ?? '').' '.($customer->last_name ?? '')) ?: 'مشتری '.substr($customer->mobile, -4);

        $c = ProductComment::create([
            'product_id' => $product->id, 'customer_id' => $customer->id, 'author_name' => $name,
            'rating' => $data['rating'], 'body' => strip_tags($data['body']), 'ip' => $r->ip(),
        ]);

        try {
            app(Notifier::class)->newComment($c->load('product'));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', 'نظر شما ثبت شد و پس از تایید مدیر فروشگاه نمایش داده می‌شود.');
    }
}
