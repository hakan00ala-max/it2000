<?php

namespace App\Http\Controllers\Admin;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductComment;
use App\Models\Reminder;
use App\Services\DashboardStats;
use App\Support\DashboardRange;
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
        return DashboardStats::counted($range);
    }

    public function index(Request $request)
    {
        $range = DashboardRange::fromRequest($request->query('range'), $request->query('from'), $request->query('to'));

        $low = Product::where('status', 'active')->where('stock_quantity', '>', 0)
            ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [(int) setting('low_stock_default', 3)])->orderBy('stock_quantity')->limit(8)->get();

        // open reminders by date: everything overdue plus the next ones (only for staff who manage reminders)
        $reminders = staff_can('reminders.manage') ? Reminder::open()->orderBy('due_on')->orderBy('id')->limit(12)->get() : null;

        return view('admin.dashboard', (new DashboardStats($range))->all() + [
            'range' => $range,
            'reminders' => $reminders,
            'remindersOpen' => $reminders === null ? 0 : Reminder::open()->count(),
            'toProcess' => Order::whereIn('status', ['paid', 'reviewing', 'preparing'])->count(),
            'pendingComments' => ProductComment::where('status', 'pending')->count(),
            'abandoned' => Cart::whereHas('items')->whereNotNull('customer_id')->where('followup_status', 'none')->where('last_activity_at', '<', now()->subHour())->count(),
            'outOfStock' => Product::where('status', 'active')->where('stock_quantity', '<=', 0)->count(),
            'low' => $low,
            'latest' => Order::whereBetween('created_at', [$range->start, $range->end])->latest('id')->limit(8)->get(),
        ]);
    }
}
