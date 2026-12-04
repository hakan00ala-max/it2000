<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payment\PaymentService;
use App\Support\Mobile;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index()
    {
        $c = auth('web')->user();

        return view('account.index', ['c' => $c, 'orders' => $c->orders()->latest()->limit(5)->get()]);
    }

    public function orders()
    {
        return view('account.orders', ['orders' => auth('web')->user()->orders()->latest()->paginate(15)]);
    }

    public function order(string $number)
    {
        $o = auth('web')->user()->orders()->with(['items', 'shipment', 'shippingMethod'])->where('order_number', $number)->firstOrFail();

        return view('account.order', ['o' => $o]);
    }

    public function pay(string $number, PaymentService $payments)
    {
        $o = auth('web')->user()->orders()->where('order_number', $number)->firstOrFail();
        if (! $o->isPayable()) {
            return back()->with('error', 'این سفارش قابل پرداخت نیست.');
        }
        try {
            return redirect()->away($payments->start($o));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function addresses()
    {
        return view('account.addresses', ['addresses' => auth('web')->user()->addresses()->orderByDesc('is_default')->get()]);
    }

    public function addressStore(Request $r)
    {
        $c = auth('web')->user();
        $d = $r->validate([
            'receiver_name' => 'required|string|max:100', 'receiver_mobile' => 'required|string|max:20',
            'province' => 'required|string|max:60', 'city' => 'required|string|max:60',
            'address' => 'required|string|max:500', 'postal_code' => 'nullable|string|max:12',
        ], [], ['receiver_name' => 'نام گیرنده', 'receiver_mobile' => 'موبایل گیرنده', 'province' => 'استان', 'city' => 'شهر', 'address' => 'آدرس']);
        $mobile = Mobile::normalize($d['receiver_mobile']);
        if (! $mobile) {
            return back()->withErrors(['receiver_mobile' => 'موبایل معتبر نیست.'])->withInput();
        }
        $d['receiver_mobile'] = $mobile;
        $d['postal_code'] = $d['postal_code'] ? Mobile::digits($d['postal_code']) : null;
        $c->addresses()->create($d + ['is_default' => $c->addresses()->count() === 0]);

        return back()->with('status', 'آدرس ذخیره شد.');
    }

    public function addressDelete(int $id)
    {
        auth('web')->user()->addresses()->where('id', $id)->delete();

        return back()->with('status', 'آدرس حذف شد.');
    }

    public function addressDefault(int $id)
    {
        $c = auth('web')->user();
        $a = $c->addresses()->findOrFail($id);
        $c->addresses()->update(['is_default' => false]);
        $a->update(['is_default' => true]);

        return back()->with('status', 'آدرس پیش‌فرض تغییر کرد.');
    }

    public function profile()
    {
        return view('account.profile', ['c' => auth('web')->user()]);
    }

    public function profileUpdate(Request $r)
    {
        $d = $r->validate(['first_name' => 'required|string|max:60', 'last_name' => 'required|string|max:60'], [], ['first_name' => 'نام', 'last_name' => 'نام خانوادگی']);
        auth('web')->user()->update(array_map('strip_tags', $d));

        return back()->with('status', 'اطلاعات ذخیره شد.');
    }
}
