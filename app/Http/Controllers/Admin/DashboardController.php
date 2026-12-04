<?php

namespace App\Http\Controllers\Admin;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductComment;

class DashboardController extends AdminBase
{
    protected string $perm = 'dashboard.view';

    public function index()
    {
        $paid = Order::where('payment_status', 'paid');
        $low = Product::where('status', 'active')->where('stock_quantity', '>', 0)
            ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [(int) setting('low_stock_default', 3)])->orderBy('stock_quantity')->limit(8)->get();

        return view('admin.dashboard', [
            'todayOrders' => (clone $paid)->whereDate('paid_at', today())->count(),
            'todaySales' => (int) (clone $paid)->whereDate('paid_at', today())->sum('grand_total'),
            'monthSales' => (int) (clone $paid)->where('paid_at', '>=', now()->subDays(30))->sum('grand_total'),
            'toProcess' => Order::whereIn('status', ['paid', 'reviewing', 'preparing'])->count(),
            'unpaid' => Order::where('status', 'pending_payment')->where('created_at', '>=', now()->subDay())->count(),
            'pendingComments' => ProductComment::where('status', 'pending')->count(),
            'abandoned' => Cart::whereHas('items')->whereNotNull('customer_id')->where('followup_status', 'none')->where('last_activity_at', '<', now()->subHour())->count(),
            'outOfStock' => Product::where('status', 'active')->where('stock_quantity', '<=', 0)->count(),
            'low' => $low,
            'latest' => Order::latest('id')->limit(8)->get(),
        ]);
    }
}
