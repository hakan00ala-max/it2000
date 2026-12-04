<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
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

    public function remove(Product $product)
    {
        $this->cart->remove($product);

        return back()->with('status', 'کالا از سبد حذف شد.');
    }
}
