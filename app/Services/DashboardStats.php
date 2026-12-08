<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\PageView;
use App\Support\DashboardRange;
use App\Support\Jalali;
use App\Support\TrafficSource;
use App\Support\UserAgent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Figures for the admin dashboard, all for one date range (Tehran calendar).
 * "Counted" orders are paid ones whose payment falls in the range, minus canceled and refunded.
 */
class DashboardStats
{
    public const WEEKDAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];

    /** Hour blocks of the weekday/hour heatmap (3 hours each). */
    public const BLOCKS = 8;

    public function __construct(private DashboardRange $range) {}

    public static function counted(DashboardRange $range): Builder
    {
        return Order::query()->where('payment_status', 'paid')->whereNotIn('status', ['canceled', 'refunded'])
            ->whereBetween('paid_at', [$range->start, $range->end]);
    }

    public function all(): array
    {
        $r = $this->range;
        $tz = Jalali::tz();
        $prev = $r->previous();

        // one pass over the range's orders: totals, devices, sources, trend, heatmap, customers
        $orders = 0;
        $sales = 0;
        $devices = array_fill_keys(array_keys(UserAgent::BUCKETS), 0);
        $sources = [];
        $heat = array_fill(0, 7, array_fill(0, self::BLOCKS, 0));
        $trend = $this->trendBuckets();
        $customers = [];
        foreach (self::counted($r)->select(['id', 'customer_id', 'paid_at', 'grand_total', 'client_info'])->lazyById(500) as $o) {
            $total = (int) $o->grand_total;
            $orders++;
            $sales += $total;
            $devices[UserAgent::bucket($o->client_info)]++;
            $src = TrafficSource::classify($o->client_info);
            $sources[$src]['c'] = ($sources[$src]['c'] ?? 0) + 1;
            $sources[$src]['s'] = ($sources[$src]['s'] ?? 0) + $total;
            $local = $o->paid_at->copy()->setTimezone($tz);
            $heat[($local->dayOfWeek + 1) % 7][intdiv($local->hour, 24 / self::BLOCKS)]++;
            $key = $this->trendKey($local);
            if (isset($trend[$key])) {
                $trend[$key]['c']++;
                $trend[$key]['s'] += $total;
            }
            $customers[$o->customer_id]['c'] = ($customers[$o->customer_id]['c'] ?? 0) + 1;
            $customers[$o->customer_id]['s'] = ($customers[$o->customer_id]['s'] ?? 0) + $total;
        }
        uksort($sources, fn ($a, $b) => [$sources[$b]['c'], $sources[$b]['s']] <=> [$sources[$a]['c'], $sources[$a]['s']]);

        $prevOrders = self::counted($prev)->count();
        $prevSales = (int) self::counted($prev)->sum('grand_total');
        $visitors = $this->visitors($r);
        $prevVisitors = $this->visitors($prev);

        return [
            'prev' => $prev,
            'orders' => $orders,
            'sales' => $sales,
            'avg' => $orders ? intdiv($sales, $orders) : 0,
            'conversion' => $visitors ? $orders * 100 / $visitors : null,
            'kpiPrev' => [
                'orders' => $prevOrders, 'sales' => $prevSales, 'avg' => $prevOrders ? intdiv($prevSales, $prevOrders) : 0,
                'conversion' => $prevVisitors ? $prevOrders * 100 / $prevVisitors : null,
            ],
            'devices' => $devices,
            'sources' => $sources,
            'heat' => $heat,
            'trend' => array_values($trend),
            'trendUnit' => $this->trendUnit(),
            'provinces' => self::counted($r)->selectRaw('ship_province p, COUNT(*) c, SUM(grand_total) s')
                ->groupBy('ship_province')->orderByDesc('c')->orderByDesc('s')->limit(7)->get(),
            'products' => $this->products(),
            'categories' => $this->categories(),
            'customers' => $this->customers($customers),
            'funnel' => $this->funnel($visitors, $orders),
            'coupons' => $this->coupons(),
        ];
    }

    private function visitors(DashboardRange $r): int
    {
        return (int) PageView::whereBetween('created_at', [$r->start, $r->end])->distinct()->count('visitor_token');
    }

    /** hour for one day, day up to 62 days, Jalali month beyond that */
    private function trendUnit(): string
    {
        $days = $this->range->days();

        return $days <= 1 ? 'hour' : ($days <= 62 ? 'day' : 'month');
    }

    private function trendKey($local): string
    {
        return match ($this->trendUnit()) {
            'hour' => (string) $local->hour,
            'day' => $local->toDateString(),
            default => Jalali::format($local->toDateString(), 'Y/m', false),
        };
    }

    private function trendBuckets(): array
    {
        $b = [];
        $unit = $this->trendUnit();
        if ($unit === 'hour') {
            for ($h = 0; $h < 24; $h++) {
                $b[(string) $h] = ['label' => fa($h), 'tip' => fa(sprintf('%02d:00 تا %02d:59', $h, $h)), 'c' => 0, 's' => 0];
            }

            return $b;
        }
        $d = $this->range->localStart()->startOfDay();
        $end = $this->range->localEnd();
        while ($d->lessThanOrEqualTo($end)) {
            $key = $unit === 'day' ? $d->toDateString() : Jalali::format($d->toDateString(), 'Y/m', false);
            if (! isset($b[$key])) {
                $b[$key] = $unit === 'day'
                    ? ['label' => Jalali::format($d->toDateString(), 'j'), 'tip' => Jalali::format($d->toDateString(), 'j F').' ('.self::WEEKDAYS[($d->dayOfWeek + 1) % 7].')', 'c' => 0, 's' => 0]
                    : ['label' => Jalali::format($d->toDateString(), 'F'), 'tip' => Jalali::format($d->toDateString(), 'F Y'), 'c' => 0, 's' => 0];
            }
            $d = $d->addDay();
        }

        return $b;
    }

    private function items(): \Illuminate\Database\Query\Builder
    {
        $ids = self::counted($this->range)->select('id');

        return DB::table('order_items')->whereIn('order_items.order_id', $ids);
    }

    private function products()
    {
        return $this->items()->selectRaw('order_items.product_name n, SUM(order_items.quantity) q, SUM(order_items.line_total) s')
            ->groupBy('order_items.product_name')->orderByDesc('q')->orderByDesc('s')->limit(7)->get();
    }

    private function categories()
    {
        $rows = $this->items()->leftJoin('products', 'products.id', '=', 'order_items.product_id')->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw('categories.name n, SUM(order_items.quantity) q, SUM(order_items.line_total) s')
            ->groupBy('categories.name')->orderByDesc('s')->get();
        $total = (int) $rows->sum('s');
        $top = $rows->take(5)->values();
        if ($rows->count() > 5) {
            $rest = $rows->slice(5);
            $top->push((object) ['n' => 'سایر دسته‌ها', 'q' => $rest->sum('q'), 's' => $rest->sum('s'), 'other' => true]);
        }

        return ['rows' => $top, 'total' => $total];
    }

    /** New = first ever paid order is in this range; returning = bought before the range started. */
    private function customers(array $customers): array
    {
        $out = ['new' => 0, 'returning' => 0, 'newOrders' => 0, 'retOrders' => 0, 'newSales' => 0, 'retSales' => 0];
        if (! $customers) {
            return $out;
        }
        $before = [];
        foreach (array_chunk(array_keys($customers), 500) as $chunk) {
            $before += Order::whereIn('customer_id', $chunk)->where('payment_status', 'paid')->whereNotIn('status', ['canceled', 'refunded'])
                ->where('paid_at', '<', $this->range->start)->distinct()->pluck('customer_id')->flip()->all();
        }
        foreach ($customers as $id => $c) {
            $k = isset($before[$id]) ? 'ret' : 'new';
            $out[$k === 'ret' ? 'returning' : 'new']++;
            $out[$k.'Orders'] += $c['c'];
            $out[$k.'Sales'] += $c['s'];
        }

        return $out;
    }

    private function funnel(int $visitors, int $paid): array
    {
        $r = $this->range;
        $carts = Cart::whereBetween('created_at', [$r->start, $r->end])->where(fn ($q) => $q->whereHas('items')->orWhere('status', 'converted'))->count();
        $checkouts = Order::whereBetween('created_at', [$r->start, $r->end])->count();
        $abandonedQ = Cart::whereHas('items')->where('status', '!=', 'converted')
            ->whereBetween('last_activity_at', [$r->start, min($r->end, now()->subHour())]);
        $abandonedValue = (int) DB::table('cart_items')->join('products', 'products.id', '=', 'cart_items.product_id')
            ->whereIn('cart_items.cart_id', (clone $abandonedQ)->select('id'))->sum(DB::raw('cart_items.quantity * products.price'));

        return [
            'steps' => [
                ['k' => 'visit', 'label' => 'بازدیدکننده', 'n' => $visitors],
                ['k' => 'cart', 'label' => 'سبد خرید ساخته‌شده', 'n' => $carts],
                ['k' => 'checkout', 'label' => 'ثبت سفارش (رفتن به پرداخت)', 'n' => $checkouts],
                ['k' => 'paid', 'label' => 'پرداخت موفق', 'n' => $paid],
            ],
            'abandoned' => (clone $abandonedQ)->count(),
            'abandonedValue' => $abandonedValue,
            'unpaid' => Order::where('status', 'pending_payment')->whereBetween('created_at', [$r->start, $r->end])->count(),
        ];
    }

    private function coupons(): array
    {
        $rows = self::counted($this->range)->whereNotNull('orders.discount_id')
            ->join('discounts', 'discounts.id', '=', 'orders.discount_id')
            ->selectRaw('discounts.code code, discounts.title title, COUNT(*) c, SUM(orders.coupon_amount) d, SUM(orders.grand_total) s')
            ->groupBy('discounts.code', 'discounts.title')->orderByDesc('c')->orderByDesc('s')->limit(6)->get();

        return [
            'rows' => $rows,
            'orders' => (int) self::counted($this->range)->whereNotNull('discount_id')->count(),
            'discount' => (int) self::counted($this->range)->whereNotNull('discount_id')->sum('coupon_amount'),
        ];
    }
}
