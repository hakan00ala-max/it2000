<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Shopping cart: guests are tracked by a session token, customers by id. Prices are always recalculated from products. */
class CartService
{
    private ?Cart $cart = null;
    private bool $resolved = false;

    public function token(): string
    {
        if (! session()->has('cart_token')) {
            session()->put('cart_token', Str::random(40));
        }

        return session('cart_token');
    }

    public function forget(): void
    {
        $this->cart = null;
        $this->resolved = false;
    }

    public function current(bool $create = false): ?Cart
    {
        if ($this->resolved && ($this->cart || ! $create)) {
            return $this->cart;
        }

        $customer = auth('web')->user();
        $q = Cart::query()->where('status', '!=', 'converted');
        if ($customer) {
            $cart = $q->where('customer_id', $customer->id)->latest('id')->first();
        } elseif (session()->has('cart_token')) {
            $cart = $q->whereNull('customer_id')->where('session_token', session('cart_token'))->latest('id')->first();
        } else {
            $cart = null;
        }

        if (! $cart && $create) {
            $cart = Cart::create(['customer_id' => $customer?->id, 'session_token' => $this->token(), 'last_activity_at' => now(), 'status' => 'active']);
        }

        $this->cart = $cart;
        $this->resolved = true;

        return $cart;
    }

    public function count(): int
    {
        $cart = $this->current();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    private function touch(Cart $cart): void
    {
        $cart->forceFill(['last_activity_at' => now(), 'status' => 'active', 'followup_status' => 'none'])->save();
    }

    public function add(Product $product, int $qty = 1): void
    {
        $this->guard($product);
        $cart = $this->current(true);
        $item = $cart->items()->where('product_id', $product->id)->first();
        $new = ($item?->quantity ?? 0) + max(1, $qty);
        $this->setItem($cart, $product, min($new, $this->sellable($product)));
    }

    public function setQty(Product $product, int $qty): void
    {
        $cart = $this->current(true);
        if ($qty <= 0) {
            $this->remove($product);

            return;
        }
        $this->guard($product);
        $this->setItem($cart, $product, min($qty, $this->sellable($product)));
    }

    public function remove(Product $product): void
    {
        if ($cart = $this->current()) {
            $cart->items()->where('product_id', $product->id)->delete();
            $this->touch($cart);
        }
    }

    public function clear(): void
    {
        if ($cart = $this->current()) {
            $cart->items()->delete();
            $cart->update(['status' => 'converted']);
            $this->forget();
        }
    }

    private function guard(Product $p): void
    {
        if ($p->status !== 'active' || ! $p->is_sellable) {
            throw new \RuntimeException('این کالا در حال حاضر قابل خرید نیست.');
        }
        if ($p->stock_quantity < 1) {
            throw new \RuntimeException('موجودی این کالا تمام شده است.');
        }
        if ($this->sellable($p) < 1) {
            throw new \RuntimeException('موجودی این کالا فعلاً برای مشتری دیگری که در حال پرداخت است رزرو شده است. چند دقیقه دیگر دوباره سر بزنید.');
        }
    }

    /** Stock minus other customers' active payment reservations (the cart itself reserves nothing). */
    private function sellable(Product $p): int
    {
        return app(StockService::class)->available($p, auth('web')->id());
    }

    private function setItem(Cart $cart, Product $p, int $qty): void
    {
        CartItem::updateOrCreate(['cart_id' => $cart->id, 'product_id' => $p->id], ['quantity' => max(1, $qty)]);
        $this->touch($cart);
    }

    /** Calculates lines and totals from live product prices. */
    public function summary(): array
    {
        $cart = $this->current();
        $lines = collect();
        if ($cart) {
            $items = $cart->items()->with(['product.images'])->get();
            foreach ($items as $it) {
                $p = $it->product;
                if (! $p || $p->trashed()) {
                    continue;
                }
                $left = $p->availableStock(); // stock minus other customers' active reservations
                $available = $p->status === 'active' && $p->is_sellable && $left > 0;
                $qty = $available ? min($it->quantity, $left) : $it->quantity;
                $unit = $p->currentPrice();
                $lines->push([
                    'product' => $p, 'qty' => $qty, 'unit' => $unit, 'list' => (int) $p->price,
                    'total' => $unit * $qty, 'available' => $available, 'trimmed' => $available && $qty < $it->quantity,
                ]);
            }
        }
        $ok = $lines->where('available', true);
        $subtotal = (int) $ok->sum(fn ($l) => $l['list'] * $l['qty']);
        $total = (int) $ok->sum('total');
        $coupon = $this->coupon($ok);
        $afterCoupon = $total - $coupon['amount'];
        $taxOn = Setting::get('tax_enabled') === '1';
        $tax = $taxOn ? (int) round($afterCoupon * ((float) Setting::get('tax_percent', 9)) / 100) : 0;

        return [
            'lines' => $lines, 'subtotal' => $subtotal, 'discount' => $subtotal - $total, 'tax' => $tax,
            'coupon' => $coupon,
            'tax_enabled' => $taxOn, 'grand' => $afterCoupon + $tax,
            'has_unavailable' => $lines->contains(fn ($l) => ! $l['available']),
            'empty' => $ok->isEmpty(),
        ];
    }

    /** The discount code saved in the session, re-checked against the current cart. */
    private function coupon(Collection $lines): array
    {
        $svc = app(DiscountService::class);
        $code = $svc->sessionCode();
        if (! $code || $lines->isEmpty()) {
            return ['code' => $code, 'amount' => 0, 'error' => null, 'discount' => null];
        }
        try {
            [$d, $amount] = $svc->evaluate($code, $lines, auth('web')->user());

            return ['code' => $code, 'amount' => $amount, 'error' => null, 'discount' => $d];
        } catch (\RuntimeException $e) {
            return ['code' => $code, 'amount' => 0, 'error' => $e->getMessage(), 'discount' => null];
        }
    }

    /** After login: move the guest cart into the customer's cart. */
    public function mergeGuest(?string $token, Customer $customer): void
    {
        $this->forget();
        if (! $token) {
            return;
        }
        $guest = Cart::whereNull('customer_id')->where('session_token', $token)->where('status', '!=', 'converted')->latest('id')->first();
        if (! $guest) {
            return;
        }
        $mine = Cart::where('customer_id', $customer->id)->where('status', '!=', 'converted')->latest('id')->first();
        if (! $mine) {
            $guest->update(['customer_id' => $customer->id]);

            return;
        }
        foreach ($guest->items as $it) {
            $existing = $mine->items()->where('product_id', $it->product_id)->first();
            CartItem::updateOrCreate(['cart_id' => $mine->id, 'product_id' => $it->product_id], ['quantity' => ($existing?->quantity ?? 0) + $it->quantity]);
        }
        $guest->items()->delete();
        $guest->delete();
        $this->touch($mine);
    }
}
