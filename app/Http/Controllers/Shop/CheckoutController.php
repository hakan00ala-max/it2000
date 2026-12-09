<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\ShippingMethod;
use App\Services\CartService;
use App\Services\DiscountService;
use App\Services\OrderService;
use App\Services\Payment\PaymentService;
use App\Support\AddressForm;
use App\Support\ClientInfo;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private CartService $cart, private OrderService $orders, private PaymentService $payments, private DiscountService $discounts)
    {
    }

    public function show()
    {
        $s = $this->cart->summary();
        if ($s['empty']) {
            return redirect()->route('cart')->with('error', 'سبد خرید خالی است.');
        }
        $customer = auth('web')->user();

        return view('shop.checkout', [
            's' => $s,
            'addresses' => $customer->addresses()->orderByDesc('is_default')->get(),
            'methods' => ShippingMethod::where('is_active', true)->orderBy('sort_order')->get(),
            'customer' => $customer,
            'regions' => AddressForm::json(),
        ]);
    }

    public function store(Request $r)
    {
        // payments switched off from the dashboard: do not even create an order that cannot be paid
        if (\App\Support\SiteSwitch::paymentsPaused()) {
            return redirect()->route('checkout')->with('error', \App\Support\SiteSwitch::paymentsPausedText());
        }
        $customer = auth('web')->user();
        $r->validate([
            'shipping_method_id' => 'required|exists:shipping_methods,id',
            'address_id' => ['nullable', 'regex:/^(new|\d+)$/'], // "new" = the new-address form
            'customer_note' => 'nullable|string|max:500',
        ], [], ['shipping_method_id' => 'روش دریافت']);

        if ($r->filled('address_id') && $r->input('address_id') !== 'new') {
            $address = Address::where('customer_id', $customer->id)->findOrFail($r->input('address_id'));
        } else {
            $d = AddressForm::validate($r);
            $address = $customer->addresses()->create($d + ['is_default' => $customer->addresses()->count() === 0]);
        }

        try {
            $order = $this->orders->place($customer, $address->only(['receiver_name', 'receiver_mobile', 'province', 'city', 'address', 'postal_code', 'lat', 'lng']),
                ShippingMethod::findOrFail($r->input('shipping_method_id')), $r->input('customer_note'), $this->discounts->sessionCode(),
                ['ip' => $r->ip(), 'info' => ClientInfo::capture($r)]);
            $this->discounts->forget();
        } catch (\RuntimeException $e) {
            return redirect()->route('cart')->with('error', $e->getMessage());
        }

        try {
            return redirect()->away($this->payments->start($order));
        } catch (\RuntimeException $e) {
            return redirect()->route('account.orders.show', $order->order_number)->with('error', $e->getMessage().' سفارش شما ثبت شده و از همین صفحه می‌توانید دوباره پرداخت کنید.');
        }
    }
}
