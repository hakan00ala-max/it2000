<?php

namespace App\Http\Controllers\Admin;

use App\Models\Cart;
use App\Models\ClickEvent;
use App\Models\Order;
use App\Models\PageView;
use Illuminate\Support\Facades\DB;

class ReportController extends AdminBase
{
    protected string $perm = 'reports.sales';

    public function index()
    {
        $from = now()->subDays(29)->startOfDay();
        $sales = Order::where('payment_status', 'paid')->where('paid_at', '>=', $from)
            ->selectRaw('DATE(paid_at) d, COUNT(*) c, SUM(grand_total) s')->groupBy('d')->orderBy('d')->get()->keyBy('d');
        $days = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $days[] = ['label' => jd($d, 'm/d'), 'count' => (int) ($sales[$d]->c ?? 0), 'sum' => (int) ($sales[$d]->s ?? 0)];
        }
        $top = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->where('orders.payment_status', 'paid')->where('orders.paid_at', '>=', $from)
            ->selectRaw('order_items.product_name n, SUM(order_items.quantity) q, SUM(order_items.line_total) s')->groupBy('order_items.product_name')->orderByDesc('q')->limit(10)->get();
        $views = PageView::where('created_at', '>=', $from)->selectRaw('DATE(created_at) d, COUNT(*) v, COUNT(DISTINCT visitor_token) u')->groupBy('d')->orderBy('d')->get();
        $sources = PageView::where('created_at', '>=', $from)->whereNotNull('referrer_source')->selectRaw('referrer_source r, COUNT(*) c')->groupBy('r')->orderByDesc('c')->limit(8)->get();
        $clicks = ClickEvent::where('created_at', '>=', $from)->selectRaw('event, COUNT(*) c')->groupBy('event')->get();

        return view('admin.reports', [
            'days' => $days, 'max' => max(1, collect($days)->max('sum')), 'top' => $top, 'views' => $views, 'sources' => $sources, 'clicks' => $clicks,
            'statuses' => Order::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
            'abandoned' => Cart::whereHas('items')->whereNotNull('customer_id')->where('status', '!=', 'converted')->where('last_activity_at', '<', now()->subHour())->where('last_activity_at', '>=', $from)->count(),
            'total' => collect($days)->sum('sum'), 'orders' => collect($days)->sum('count'),
        ]);
    }
}
