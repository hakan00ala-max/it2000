<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use App\Services\DiscountService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function show()
    {
        return view('shop.cart', ['s' => $this->cart->summary()]);
    }

    public function add(Request $r, Product $product)
    {
        try {
            $this->cart->add($product, max(1, (int) $r->input('qty', 1)));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $r->boolean('go_cart', true) ? redirect()->route('cart')->with('status', '«'.$product->name.'» به سبد خرید اضافه شد.') : back();
    }

    public function update(Request $r, Product $product)
    {
        try {
            $this->cart->setQty($product, (int) $r->input('qty', 1));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back();
    }

    public function applyCoupon(Request $r, DiscountService $discounts)
    {
        $r->validate(['code' => 'required|string|max:50'], [], ['code' => 'کد تخفیف']);
        $s = $this->cart->summary();
        if ($s['empty']) {
            return back()->with('error', 'سبد خرید خالی است.');
        }
        try {
            [, $amount] = $discounts->evaluate($r->input('code'), $s['lines']->where('available', true), auth('web')->user());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['code' => $e->getMessage()])->withInput();
        }
        $discounts->remember($r->input('code'));

        return back()->with('status', 'کد تخفیف اعمال شد: '.toman($amount).' تخفیف.');
    }

    public function removeCoupon(DiscountService $discounts)
    {
        $discounts->forget();

        return back()->with('status', 'کد تخفیف حذف شد.');
    }

    public function remove(Product $product)
    {
        $this->cart->remove($product);

        return back()->with('status', 'کالا از سبد حذف شد.');
    }
}
