<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payment\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** Bank returns here (GET or POST). Verification happens on the server; the result page only reads the database. */
    public function callback(Request $r, string $code, PaymentService $payments)
    {
        [$order, $paid, $message] = $payments->handleCallback($code, $r->all());
        if (! $order) {
            return redirect()->route('home')->with('error', $message);
        }

        return redirect()->route('payment.result', $order->order_number)->with($paid ? 'status' : 'error', $message);
    }

    public function result(string $number)
    {
        $order = Order::with('items')->where('order_number', $number)->where('customer_id', auth('web')->id())->firstOrFail();

        return view('shop.payment_result', ['order' => $order]);
    }

    /** Fake bank page (development machine, tests, and the staging copy when allowed). */
    public function testPage(string $authority)
    {
        abort_unless(\App\Services\Payment\Gateways\TestGateway::allowed(), 404);

        return view('shop.payment_test', ['authority' => $authority]);
    }
}
