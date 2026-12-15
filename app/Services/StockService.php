<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Sellable stock = products.stock_quantity minus the items of orders that are being paid right now.
 *
 * Adding to the cart and placing an order reserve nothing. When the customer is sent to the bank
 * (PaymentService::start) the order's items are reserved for a few minutes (orders.stock_reserved_until).
 * A reservation counts only while its time is in the future and the order is still unpaid and
 * pending_payment, so an expired reservation frees itself without any cron job.
 * stock_quantity itself is only reduced once a payment is verified (PaymentService::finalize).
 */
class StockService
{
    /** @var array<int,int> */
    private array $memo = [];
    private ?string $memoKey = null;

    /** Reservation length for a gateway: never shorter than the time the bank gives the customer to pay. */
    public static function reservationMinutes(?string $gatewayCode = null): int
    {
        $base = (int) config('it2000.stock.reservation_minutes', 20);
        $window = $gatewayCode ? (int) config('it2000.stock.gateway_window_minutes.'.$gatewayCode, 0) : 0;

        return max($base, $window, 1);
    }

    /**
     * SQL for the quantity of a product held by other customers' active reservations, for use inside a
     * products query. Bindings: [now, customer id to ignore (0 = none)] — see reservedBindings().
     */
    public static function reservedSql(): string
    {
        return "(SELECT COALESCE(SUM(soi.quantity), 0) FROM order_items soi INNER JOIN orders so ON so.id = soi.order_id"
            ." WHERE soi.product_id = products.id AND so.status = 'pending_payment' AND so.payment_status <> 'paid'"
            .' AND so.stock_reserved_until IS NOT NULL AND so.stock_reserved_until > ? AND so.customer_id <> ?)';
    }

    public static function reservedBindings(): array
    {
        return [now(), (int) (auth('web')->id() ?? 0)];
    }

    /**
     * Quantities held by active reservations, read fresh from the database (product id => qty).
     *
     * @param  array<int>|null  $productIds  null = every product
     * @param  int|null  $exceptCustomerId  ignore this customer's own orders (their reservation never blocks them)
     * @param  int|null  $exceptOrderId  ignore this order's own reservation
     * @return array<int,int>
     */
    public function reserved(?array $productIds = null, ?int $exceptCustomerId = null, ?int $exceptOrderId = null): array
    {
        if ($productIds !== null && ! $productIds) {
            return [];
        }

        return DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'pending_payment')->where('orders.payment_status', '!=', 'paid')
            ->whereNotNull('orders.stock_reserved_until')->where('orders.stock_reserved_until', '>', now())
            ->whereNotNull('order_items.product_id')
            ->when($productIds !== null, fn ($q) => $q->whereIn('order_items.product_id', $productIds))
            ->when($exceptCustomerId, fn ($q) => $q->where('orders.customer_id', '!=', $exceptCustomerId))
            ->when($exceptOrderId, fn ($q) => $q->where('orders.id', '!=', $exceptOrderId))
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id AS pid, SUM(order_items.quantity) AS qty')
            ->pluck('qty', 'pid')->map(fn ($v) => (int) $v)->all();
    }

    /** Sellable quantity of one product, fresh from the database, ignoring the given customer's own reservations. */
    public function available(Product $p, ?int $exceptCustomerId = null): int
    {
        return max(0, (int) $p->stock_quantity - ($this->reserved([$p->id], $exceptCustomerId)[$p->id] ?? 0));
    }

    /**
     * Held quantity for shop pages (product cards, product page, cart). One query per request (re-read when
     * the clock moves or after a reservation changes); the signed-in customer's own reservations are ignored.
     */
    public function reservedForDisplay(int $productId): int
    {
        $customer = auth('web')->id();
        $key = now()->format('YmdHis').':'.($customer ?? 0);
        if ($this->memoKey !== $key) {
            $this->memo = $this->reserved(null, $customer);
            $this->memoKey = $key;
        }

        return $this->memo[$productId] ?? 0;
    }

    public function forget(): void
    {
        $this->memo = [];
        $this->memoKey = null;
    }

    /**
     * Reserves the order's items for $minutes. Must be called inside a transaction. Locks the products first
     * (same order as OrderService::place and PaymentService::finalize), then the order. Throws when the
     * order cannot be paid or another customer's reservation/purchase left too little stock.
     */
    public function reserve(Order $order, int $minutes): Order
    {
        $items = $order->items()->get();
        $need = [];
        foreach ($items as $it) {
            if (! $it->product_id) {
                throw new \RuntimeException('کالای «'.$it->product_name.'» دیگر در فروشگاه نیست. لطفاً از سبد خرید دوباره سفارش دهید.');
            }
            $need[$it->product_id] = ($need[$it->product_id] ?? 0) + (int) $it->quantity;
        }
        ksort($need);
        $products = Product::whereIn('id', array_keys($need))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $order = Order::lockForUpdate()->findOrFail($order->id);
        if (! $order->isPayable()) {
            throw new \RuntimeException($order->isPaymentExpired() ? Order::EXPIRED_TEXT : 'این سفارش قابل پرداخت نیست.');
        }

        // the customer's own reservations never block them (their other unpaid orders are released below)
        $held = $this->reserved(array_keys($need), $order->customer_id);
        foreach ($need as $pid => $qty) {
            $p = $products->get($pid);
            $name = $p->name ?? $items->firstWhere('product_id', $pid)?->product_name ?? '؟';
            if (! $p || $p->status !== 'active' || ! $p->is_sellable) {
                throw new \RuntimeException('کالای «'.$name.'» دیگر قابل خرید نیست. لطفاً از سبد خرید دوباره سفارش دهید.');
            }
            $left = max(0, (int) $p->stock_quantity - ($held[$pid] ?? 0));
            if ($left < $qty) {
                throw new \RuntimeException(self::shortText($p, $left, $held[$pid] ?? 0));
            }
        }

        // only the order being paid now keeps a reservation; the customer's older unpaid orders let go
        Order::where('customer_id', $order->customer_id)->where('id', '!=', $order->id)
            ->where('status', 'pending_payment')->whereNotNull('stock_reserved_until')
            ->update(['stock_reserved_until' => null]);
        $order->update(['stock_reserved_until' => now()->addMinutes($minutes)]);
        $this->forget();

        return $order;
    }

    /**
     * After a failed / canceled payment attempt: frees the order's reservation, unless the customer has
     * meanwhile started a newer attempt for the same order (that one keeps the stock held).
     */
    public function releaseAfterAttempt(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $order = Order::lockForUpdate()->find($payment->order_id);
            if (! $order || ! $order->stock_reserved_until) {
                return;
            }
            $newer = Payment::where('order_id', $order->id)->where('id', '>', $payment->id)->where('status', 'initiated')->exists();
            if (! $newer) {
                $order->update(['stock_reserved_until' => null]);
            }
        });
        $this->forget();
    }

    public static function shortText(Product $p, int $left, int $held = 0): string
    {
        if ($left < 1 && $held > 0) {
            return 'موجودی «'.$p->name.'» فعلاً برای مشتری دیگری که در حال پرداخت است رزرو شده است. چند دقیقه دیگر دوباره امتحان کنید.';
        }

        return 'موجودی «'.$p->name.'» کافی نیست (موجود: '.fa($left).').';
    }
}
