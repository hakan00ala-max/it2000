<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Shipment;
use App\Models\StockMovement;
use App\Services\DashboardStats;
use App\Services\Notifier;
use App\Services\OrderService;
use App\Support\Audit;
use App\Support\DashboardRange;
use App\Support\IpLookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends AdminBase
{
    /** Paid orders still waiting for the shop to act on them (dashboard card «در انتظار پردازش»). */
    public const TO_PROCESS = ['paid', 'reviewing', 'preparing'];

    protected string $perm = 'orders.view';

    public function callAction($method, $parameters)
    {
        $need = ['status' => 'orders.update', 'note' => 'orders.view', 'shipment' => 'orders.update', 'cancel' => 'orders.cancel', 'refund' => 'orders.refund'][$method] ?? null;
        if ($need) {
            abort_unless(staff_can($need), 403, 'شما به این عملیات دسترسی ندارید.');
        }

        return parent::callAction($method, $parameters);
    }

    public function index(Request $r)
    {
        // ?counted=1&range=..: exactly the orders the dashboard counts (paid in that range, not canceled/refunded)
        $range = $r->boolean('counted') ? DashboardRange::fromRequest($r->query('range'), $r->query('from'), $r->query('to')) : null;
        $q = ($range ? DashboardStats::counted($range) : Order::query())->with('customer')->latest('id');
        if ($r->query('status') === 'open') {
            $q->whereIn('status', self::TO_PROCESS);
        } elseif ($r->query('status') === 'issue') { // verified payments that need a refund or a call
            $q->whereNotNull('payment_issue');
        } elseif ($r->filled('status')) {
            $q->where('status', $r->query('status'));
        }
        if ($term = trim((string) $r->query('q'))) {
            $q->where(fn ($w) => $w->where('order_number', 'like', "%$term%")->orWhere('ship_receiver_name', 'like', "%$term%")->orWhere('ship_receiver_mobile', 'like', "%$term%")
                ->orWhereHas('customer', fn ($c) => $c->where('mobile', 'like', "%$term%")));
        }

        return view('admin.orders.index', ['orders' => $q->paginate(25)->withQueryString(), 'q' => $term, 'range' => $range]);
    }

    public function show(int $id)
    {
        $o = Order::with(['items', 'customer', 'payments.gateway', 'histories', 'notes', 'shipment', 'refunds', 'shippingMethod'])->findOrFail($id);
        try {
            $geo = IpLookup::forOrder($o);
        } catch (\Throwable $e) {
            report($e);
            $geo = null;
        }

        return view('admin.orders.show', ['o' => $o, 'geo' => $geo]);
    }

    public function status(Request $r, int $id, OrderService $svc)
    {
        $o = Order::findOrFail($id);
        $d = $r->validate(['status' => 'required|in:'.implode(',', Order::MANUAL_STATUSES), 'note' => 'nullable|string|max:250']);
        abort_unless($o->payment_status === 'paid', 422, 'سفارش پرداخت‌نشده را نمی‌توان پیش برد.');
        abort_if(in_array($o->status, ['canceled', 'refunded'], true), 422);
        $svc->changeStatus($o, $d['status'], $this->staffId(), $d['note'] ?? null);
        Audit::log('order.status', $this->staffId(), Order::class, $o->id, null, ['status' => $d['status']]);

        return back()->with('status', 'وضعیت سفارش تغییر کرد.');
    }

    public function note(Request $r, int $id)
    {
        $d = $r->validate(['note' => 'required|string|max:1000']);
        OrderNote::create(['order_id' => Order::findOrFail($id)->id, 'staff_id' => $this->staffId(), 'note' => strip_tags($d['note']), 'created_at' => now()]);

        return back()->with('status', 'یادداشت ثبت شد.');
    }

    public function shipment(Request $r, int $id, OrderService $svc)
    {
        $o = Order::findOrFail($id);
        $d = $r->validate([
            'tracking_code' => 'nullable|string|max:100', 'courier_name' => 'nullable|string|max:100', 'courier_mobile' => 'nullable|string|max:20',
            'shipping_note' => 'nullable|string|max:500', 'mark' => 'nullable|in:shipped,ready_for_pickup,delivered',
        ]);
        $s = Shipment::firstOrNew(['order_id' => $o->id]);
        $s->fill(['method_id' => $o->shipping_method_id, 'tracking_code' => $d['tracking_code'] ?? null, 'courier_name' => $d['courier_name'] ?? null,
            'courier_mobile' => $d['courier_mobile'] ?? null, 'shipping_note' => $d['shipping_note'] ?? null]);
        if (! $s->exists) {
            $s->status = 'preparing';
        }
        if (($d['mark'] ?? null)) {
            $s->status = $d['mark'];
            if ($d['mark'] === 'shipped') {
                $s->shipped_at = now();
            }
            if ($d['mark'] === 'delivered') {
                $s->delivered_at = now();
            }
        }
        $s->save();
        if (! empty($d['mark']) && $o->payment_status === 'paid') {
            $svc->changeStatus($o, $d['mark'], $this->staffId());
            if ($d['mark'] === 'shipped') {
                try {
                    app(Notifier::class)->orderShipped($o, $s->tracking_code);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return back()->with('status', 'اطلاعات ارسال ذخیره شد.');
    }

    public function cancel(Request $r, int $id, OrderService $svc)
    {
        $o = Order::with('items')->findOrFail($id);
        abort_if(in_array($o->status, ['canceled', 'refunded', 'delivered'], true), 422, 'این سفارش قابل لغو نیست.');
        $r->validate(['note' => 'required|string|max:250']);
        $returned = 0;
        DB::transaction(function () use ($o, $svc, $r, &$returned) {
            $o = Order::lockForUpdate()->find($o->id);
            // put back exactly what this order took from stock (a late payment without stock took nothing)
            $taken = StockMovement::where('order_id', $o->id)->whereIn('reason', ['order', 'return'])
                ->selectRaw('product_id, SUM(`change`) AS net')->groupBy('product_id')->pluck('net', 'product_id');
            foreach ($taken as $pid => $net) {
                $qty = -(int) $net;
                if ($qty > 0 && ($p = Product::lockForUpdate()->find($pid))) {
                    $p->update(['stock_quantity' => $p->stock_quantity + $qty]);
                    StockMovement::create(['product_id' => $p->id, 'change' => $qty, 'quantity_after' => $p->stock_quantity, 'reason' => 'return', 'order_id' => $o->id, 'staff_id' => $this->staffId(), 'created_at' => now()]);
                    $returned += $qty;
                }
            }
            $o->update(['stock_reserved_until' => null]); // an unpaid order's reservation is freed at once
            app(\App\Services\DiscountService::class)->releaseUse($o); // the code can be used again
            $svc->changeStatus($o, 'canceled', $this->staffId(), strip_tags((string) $r->input('note')));
        });
        Audit::log('order.cancel', $this->staffId(), Order::class, $o->id);

        return back()->with('status', 'سفارش لغو شد'.($returned ? ' و موجودی به انبار برگشت' : '').($o->payment_status === 'paid' ? '. بازپرداخت وجه را جداگانه ثبت کنید.' : '.'));
    }

    public function refund(Request $r, int $id, OrderService $svc)
    {
        $o = Order::findOrFail($id);
        abort_unless($o->payment_status === 'paid', 422, 'سفارش پرداخت نشده است.');
        $d = $r->validate(['amount' => 'required|integer|min:1|max:'.$o->grand_total, 'reason' => 'required|string|max:250', 'done' => 'nullable|boolean']);
        Refund::create(['order_id' => $o->id, 'payment_id' => $o->payments()->where('status', 'success')->value('id'), 'amount' => $d['amount'], 'reason' => strip_tags($d['reason']),
            'status' => $r->boolean('done') ? 'done' : 'requested', 'staff_id' => $this->staffId(), 'created_at' => now()]);
        if ($r->boolean('done') && (int) $d['amount'] === (int) $o->grand_total) {
            $o->update(['payment_status' => 'refunded']);
            $svc->changeStatus($o, 'refunded', $this->staffId(), 'بازپرداخت کامل');
        }
        Audit::log('order.refund', $this->staffId(), Order::class, $o->id, null, ['amount' => $d['amount']]);

        return back()->with('status', 'بازپرداخت ثبت شد. (واریز وجه باید از طریق پنل بانک/درگاه انجام شود.)');
    }
}
