<?php

namespace App\Http\Controllers\Admin;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductComment;
use App\Support\DashboardRange;
use App\Support\UserAgent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DashboardController extends AdminBase
{
    protected string $perm = 'dashboard.view';

    /**
     * Orders that count in the dashboard figures: paid (payment verified) within the range,
     * and not canceled or refunded afterwards. Unpaid / failed attempts never count.
     */
    public static function countedOrders(DashboardRange $range): Builder
    {
        return Order::query()->where('payment_status', 'paid')->whereNotIn('status', ['canceled', 'refunded'])
            ->whereBetween('paid_at', [$range->start, $range->end]);
    }

    public function index(Request $request)
    {
        $range = DashboardRange::fromRequest($request->query('range'), $request->query('from'), $request->query('to'));
        $counted = self::countedOrders($range);

        $orders = (clone $counted)->count();
        $sales = (int) (clone $counted)->sum('grand_total');

        // orders by device (from the device info saved at checkout)
        $devices = array_fill_keys(array_keys(UserAgent::BUCKETS), 0);
        foreach ((clone $counted)->select(['id', 'client_info'])->lazyById(500) as $o) {
            $devices[UserAgent::bucket($o->client_info)]++;
        }

        // top 7 provinces by number of orders (province of the shipping address)
        $provinces = (clone $counted)->selectRaw('ship_province p, COUNT(*) c, SUM(grand_total) s')
            ->groupBy('ship_province')->orderByDesc('c')->orderByDesc('s')->limit(7)->get();

        $low = Product::where('status', 'active')->where('stock_quantity', '>', 0)
            ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [(int) setting('low_stock_default', 3)])->orderBy('stock_quantity')->limit(8)->get();

        return view('admin.dashboard', [
            'range' => $range,
            'orders' => $orders,
            'sales' => $sales,
            'avg' => $orders ? intdiv($sales, $orders) : 0,
            'unpaid' => Order::where('status', 'pending_payment')->whereBetween('created_at', [$range->start, $range->end])->count(),
            'devices' => $devices,
            'provinces' => $provinces,
            'toProcess' => Order::whereIn('status', ['paid', 'reviewing', 'preparing'])->count(),
            'pendingComments' => ProductComment::where('status', 'pending')->count(),
            'abandoned' => Cart::whereHas('items')->whereNotNull('customer_id')->where('followup_status', 'none')->where('last_activity_at', '<', now()->subHour())->count(),
            'outOfStock' => Product::where('status', 'active')->where('stock_quantity', '<=', 0)->count(),
            'low' => $low,
            'latest' => Order::whereBetween('created_at', [$range->start, $range->end])->latest('id')->limit(8)->get(),
        ]);
    }
}
