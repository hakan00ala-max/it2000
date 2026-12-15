<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\StaffUser;
use App\Models\StockMovement;
use App\Services\CartService;
use App\Services\OrderService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Stock is reserved only while the customer is at the bank (20 minutes), sellable stock = stock minus active
 * reservations, and late / repeated bank callbacks never oversell or take stock twice.
 */
class StockReservationTest extends TestCase
{
    use RefreshDatabase;

    private Product $gpu;
    private ShippingMethod $ship;
    private Customer $ali;
    private Customer $sara;

    protected function setUp(): void
    {
        parent::setUp();
        $cat = Category::create(['name' => 'کارت گرافیک', 'slug' => 'gpu']);
        $this->gpu = Product::create(['name' => 'RTX 5090', 'slug' => 'rtx-5090', 'category_id' => $cat->id, 'price' => 200_000_000, 'stock_quantity' => 1, 'low_stock_threshold' => 0, 'status' => 'active']);
        $this->ship = ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        DB::table('payment_gateways')->insert(['code' => 'test', 'title' => 'test', 'is_active' => true, 'is_default' => true]);
        $this->ali = Customer::create(['mobile' => '09121111111']);
        $this->sara = Customer::create(['mobile' => '09122222222']);

        Setting::put('telegram_enabled', '1', 'telegram');
        Setting::put('telegram_bot_token', '123:SECRET', 'telegram', true);
        Setting::put('telegram_chat_id', '42', 'telegram');
        Http::fake(['*' => Http::response(['ok' => true])]);
    }

    // ---------------- helpers ----------------

    private function as(Customer $c): static
    {
        app(CartService::class)->forget(); // the cart service remembers the previous customer's cart
        $this->actingAs($c, 'web');

        return $this;
    }

    private function form(): array
    {
        return ['address_id' => 'new', 'shipping_method_id' => $this->ship->id, 'receiver_name' => 'علی', 'receiver_mobile' => '09123456789',
            'province' => 'تهران', 'city' => 'تهران', 'address' => 'خیابان آزادی', 'postal_code' => ''];
    }

    /** Add to cart and go to the bank; returns the order. */
    private function goToBank(Customer $c, int $qty = 1): Order
    {
        $this->as($c)->post(route('cart.add', $this->gpu->id), ['qty' => $qty]);
        $this->post(route('checkout.store'), $this->form())->assertRedirectContains('/payment/test/');

        return Order::where('customer_id', $c->id)->latest('id')->firstOrFail();
    }

    private function bank(Order $order, string $status, ?Payment $payment = null)
    {
        $authority = $payment?->authority ?? Payment::where('order_id', $order->id)->latest('id')->value('authority');

        return $this->get(route('payment.callback', ['code' => 'test', 'authority' => $authority, 'status' => $status]));
    }

    private function cartQty(Customer $c): int
    {
        return (int) DB::table('cart_items')->join('carts', 'carts.id', '=', 'cart_items.cart_id')
            ->where('carts.customer_id', $c->id)->where('carts.status', '!=', 'converted')->sum('quantity');
    }

    private function staff(): StaffUser
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);

        return StaffUser::create(['name' => 'مدیر', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x', 'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active']);
    }

    private function telegramTexts(): array
    {
        return Http::recorded()->map(fn ($pair) => (string) ($pair[0]->data()['text'] ?? ''))->all();
    }

    // ---------------- cart and checkout reserve nothing ----------------

    public function test_adding_to_cart_reserves_nothing_and_both_customers_can_add_the_last_item(): void
    {
        $this->as($this->ali)->post(route('cart.add', $this->gpu->id), ['qty' => 1])->assertSessionHasNoErrors();
        $this->as($this->sara)->post(route('cart.add', $this->gpu->id), ['qty' => 1]);

        $this->assertSame(1, $this->cartQty($this->ali));
        $this->assertSame(1, $this->cartQty($this->sara));
        $this->assertSame(0, Order::count());
        $this->get(route('product.show', $this->gpu->slug))->assertOk()->assertSee('موجود در انبار');
    }

    public function test_going_to_the_bank_reserves_for_20_minutes_without_touching_stock_or_the_cart(): void
    {
        $this->freezeSecond();
        $order = $this->goToBank($this->ali);

        $this->assertTrue($order->stock_reserved_until->equalTo(now()->addMinutes(20)));
        $this->assertTrue($order->hasActiveReservation());
        $this->assertSame(1, $this->gpu->fresh()->stock_quantity);   // stock moves only after payment
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(1, $this->cartQty($this->ali));           // the customer's cart is kept
    }

    public function test_reservation_is_never_shorter_than_the_gateway_window(): void
    {
        config(['it2000.stock.gateway_window_minutes.test' => 35]);
        $this->freezeSecond();
        $order = $this->goToBank($this->ali);

        $this->assertTrue($order->stock_reserved_until->equalTo(now()->addMinutes(35)));
    }

    public function test_reserved_stock_is_not_sellable_anywhere_in_the_shop_for_other_customers(): void
    {
        $this->gpu->update(['stock_quantity' => 3]);
        $this->goToBank($this->ali, 2);
        $this->as($this->sara);

        $this->assertSame(1, $this->gpu->fresh()->availableStock());
        $this->get(route('product.show', $this->gpu->slug))->assertOk()->assertSee('max="1"', false);

        // she asks for 3, the cart gives her the 1 that is left
        $this->post(route('cart.add', $this->gpu->id), ['qty' => 3]);
        $this->assertSame(1, $this->cartQty($this->sara));
    }

    public function test_last_item_reserved_shows_as_unavailable_and_cannot_be_added_or_ordered(): void
    {
        $this->as($this->sara)->post(route('cart.add', $this->gpu->id), ['qty' => 1]); // in her cart before Ali pays
        $this->goToBank($this->ali);

        $this->as($this->sara);
        $this->get(route('product.show', $this->gpu->slug))->assertOk()->assertSee('ناموجود');
        $this->get(route('category.show', 'gpu').'?stock=1')->assertOk()->assertDontSee('RTX 5090');
        $this->get(route('cart'))->assertOk()->assertSee('RTX 5090'); // still in her cart, just not available
        $this->post(route('checkout.store'), $this->form())->assertRedirect(route('cart'))->assertSessionHas('error', fn ($m) => str_contains($m, 'رزرو شده'));
        $this->assertSame(0, Order::where('customer_id', $this->sara->id)->count());
        $this->assertSame(1, $this->cartQty($this->sara)); // her cart is not emptied

        // and Ali himself still sees it as available (his own reservation never blocks him)
        $this->as($this->ali)->get(route('product.show', $this->gpu->slug))->assertSee('موجود در انبار');
    }

    // ---------------- two customers, one item ----------------

    public function test_two_customers_buying_the_last_item_only_one_gets_it(): void
    {
        // both place orders (nothing reserved yet), then both go to the bank
        $this->as($this->ali)->post(route('cart.add', $this->gpu->id));
        $this->as($this->sara)->post(route('cart.add', $this->gpu->id));
        $aliOrder = $this->goToBank($this->ali);

        $this->as($this->sara)->post(route('checkout.store'), $this->form())->assertSessionHas('error');
        $this->assertSame(0, Payment::whereHas('order', fn ($q) => $q->where('customer_id', $this->sara->id))->count());

        $this->as($this->ali);
        $this->bank($aliOrder, 'OK');
        $this->assertSame('paid', $aliOrder->fresh()->status);
        $this->assertSame(0, $this->gpu->fresh()->stock_quantity);
    }

    public function test_an_older_unpaid_order_cannot_be_paid_while_someone_else_holds_the_last_item(): void
    {
        // Sara placed an order earlier, her bank attempt failed (reservation freed), the order is still payable
        $saraOrder = $this->goToBank($this->sara);
        $this->as($this->sara);
        $this->bank($saraOrder, 'NOK');
        $this->assertNull($saraOrder->fresh()->stock_reserved_until);

        $aliOrder = $this->goToBank($this->ali);

        $this->as($this->sara)->post(route('account.orders.pay', $saraOrder->order_number))->assertSessionHas('error');
        $this->assertSame(1, Payment::where('order_id', $saraOrder->id)->count()); // no new attempt
        $this->assertTrue($aliOrder->fresh()->hasActiveReservation());
    }

    public function test_an_old_order_of_a_sold_out_item_cannot_be_paid(): void
    {
        $order = $this->goToBank($this->ali);
        $this->as($this->ali);
        $this->bank($order, 'NOK');
        $this->gpu->update(['stock_quantity' => 0]); // sold in the shop meanwhile

        $this->post(route('account.orders.pay', $order->order_number))->assertSessionHas('error', fn ($m) => str_contains($m, 'کافی نیست'));
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
    }

    // ---------------- own reservation ----------------

    public function test_own_reservation_does_not_block_paying_again_from_the_cart_or_my_orders(): void
    {
        $order = $this->goToBank($this->ali);
        // he closes the bank tab (no callback) and presses "pay" again from the cart, then from "my orders"
        $this->as($this->ali)->post(route('checkout.store'), $this->form())->assertRedirectContains('/payment/test/');
        $this->post(route('account.orders.pay', $order->order_number))->assertRedirectContains('/payment/test/');

        $this->assertSame(1, Order::count());
        $this->assertSame(3, Payment::where('order_id', $order->id)->count());
        $this->bank($order, 'OK');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(0, $this->gpu->fresh()->stock_quantity);
        $this->assertNull($order->fresh()->stock_reserved_until);
    }

    public function test_starting_payment_of_a_new_order_releases_the_customers_older_reservation(): void
    {
        $this->gpu->update(['stock_quantity' => 2]);
        $first = $this->goToBank($this->ali, 1);
        // he changes the cart (2 items now) and checks out again: a new order, and the old one lets go
        $this->as($this->ali)->post(route('cart.add', $this->gpu->id), ['qty' => 1]);
        $this->post(route('checkout.store'), $this->form())->assertRedirectContains('/payment/test/');
        $second = Order::latest('id')->first();

        $this->assertNotSame($first->id, $second->id);
        $this->assertNull($first->fresh()->stock_reserved_until);
        $this->assertTrue($second->fresh()->hasActiveReservation());
    }

    // ---------------- release ----------------

    public function test_failed_or_canceled_payment_releases_the_reservation(): void
    {
        $order = $this->goToBank($this->ali);
        $this->as($this->ali);
        $this->bank($order, 'CANCEL');

        $this->assertNull($order->fresh()->stock_reserved_until);
        $this->as($this->sara)->post(route('cart.add', $this->gpu->id))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->cartQty($this->sara));
    }

    public function test_failed_old_attempt_does_not_release_a_newer_attempt(): void
    {
        $order = $this->goToBank($this->ali);
        $old = Payment::where('order_id', $order->id)->first();
        $this->as($this->ali)->post(route('account.orders.pay', $order->order_number)); // second tab
        $this->bank($order, 'NOK', $old);

        $this->assertTrue($order->fresh()->hasActiveReservation());
    }

    public function test_reservation_expires_by_itself_without_cron(): void
    {
        $this->goToBank($this->ali);
        $this->travel(21)->minutes();

        $this->as($this->sara);
        $this->assertSame(1, $this->gpu->fresh()->availableStock());
        $this->post(route('cart.add', $this->gpu->id));
        $this->post(route('checkout.store'), $this->form())->assertRedirectContains('/payment/test/');
    }

    public function test_canceling_an_unpaid_order_in_the_panel_releases_the_reservation(): void
    {
        $order = $this->goToBank($this->ali);
        $this->actingAsStaff($this->staff());
        $this->post(route('admin.orders.cancel', $order->id), ['note' => 'درخواست مشتری'])->assertRedirect();

        $order->refresh();
        $this->assertSame('canceled', $order->status);
        $this->assertNull($order->stock_reserved_until);
        $this->assertSame(1, $this->gpu->fresh()->stock_quantity); // nothing was taken, nothing added
        $this->assertSame(1, $this->gpu->fresh()->availableStock());
    }

    // ---------------- expiry of unpaid orders ----------------

    public function test_unpaid_order_expires_after_the_deadline_even_without_cron(): void
    {
        $order = $this->goToBank($this->ali);
        $this->as($this->ali);
        $this->bank($order, 'NOK');
        $this->travel(25)->hours();

        $this->assertFalse($order->fresh()->isPayable());
        $this->post(route('account.orders.pay', $order->order_number))->assertSessionHas('error');
        $this->get(route('account.orders.show', $order->order_number))->assertOk()->assertSee('مهلت پرداخت این سفارش تمام شده است')->assertDontSee('پرداخت سفارش</button>', false);

        // the scheduled job then cancels it
        $this->assertSame(1, app(OrderService::class)->expireUnpaid());
        $this->assertSame('canceled', $order->fresh()->status);
        $this->assertSame(0, app(OrderService::class)->expireUnpaid());
    }

    public function test_expiry_job_skips_fresh_orders_and_orders_being_paid(): void
    {
        $fresh = $this->goToBank($this->ali);
        $this->assertSame(0, app(OrderService::class)->expireUnpaid());

        // placed 24h ago, but the customer went to the bank a minute ago
        Order::whereKey($fresh->id)->update(['created_at' => now()->subHours(24)->subMinute()]);
        $this->assertSame(0, app(OrderService::class)->expireUnpaid());
        $this->assertSame('pending_payment', $fresh->fresh()->status);
    }

    // ---------------- late payments ----------------

    public function test_late_payment_with_stock_still_free_becomes_a_normal_paid_order(): void
    {
        $order = $this->goToBank($this->ali);
        $this->travel(30)->minutes(); // reservation over, nobody bought it

        $this->as($this->ali);
        $this->bank($order, 'OK')->assertSessionHas('status', 'پرداخت با موفقیت انجام شد.');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNull($order->fresh()->payment_issue);
        $this->assertSame(0, $this->gpu->fresh()->stock_quantity);
    }

    public function test_late_payment_after_the_item_was_sold_never_makes_stock_negative_and_can_be_refunded(): void
    {
        $aliOrder = $this->goToBank($this->ali);
        $this->travel(21)->minutes();
        $saraOrder = $this->goToBank($this->sara);   // reservation expired, Sara takes the last item
        $this->bank($saraOrder, 'OK');
        $this->assertSame(0, $this->gpu->fresh()->stock_quantity);

        // Ali's bank finally returns with a verified payment
        $this->as($this->ali);
        $res = $this->bank($aliOrder, 'OK');
        $res->assertRedirect(route('payment.result', $aliOrder->order_number))->assertSessionHas('error', Order::PAYMENT_ISSUES['out_of_stock'][1]);

        $aliOrder->refresh();
        $this->assertSame('paid', $aliOrder->payment_status);
        $this->assertSame('reviewing', $aliOrder->status);
        $this->assertSame('out_of_stock', $aliOrder->payment_issue);
        $this->assertSame(0, $this->gpu->fresh()->stock_quantity);   // not -1
        $this->assertSame(0, StockMovement::where('order_id', $aliOrder->id)->count());
        $this->assertTrue(collect($this->telegramTexts())->contains(fn ($t) => str_contains($t, 'نیاز به بررسی') && str_contains($t, $aliOrder->order_number)));
        $this->get(route('payment.result', $aliOrder->order_number))->assertOk()->assertSee('موجودی برخی کالاهای این سفارش تمام شده بود')->assertDontSee('پرداخت با موفقیت انجام شد');

        // the same callback again: no stock change, same message
        $this->bank($aliOrder, 'OK')->assertSessionHas('error', Order::PAYMENT_ISSUES['out_of_stock'][1]);
        $this->assertSame(0, $this->gpu->fresh()->stock_quantity);

        // staff see it and refund it
        $this->actingAsStaff($this->staff());
        $this->get(route('admin.orders.index', ['status' => 'issue']))->assertOk()->assertSee($aliOrder->order_number)->assertDontSee($saraOrder->order_number);
        $this->get(route('admin.orders.show', $aliOrder->id))->assertOk()->assertSee('موجودی کافی نبود')->assertSee('ثبت بازپرداخت');
        // canceling it gives back nothing (nothing was taken)
        $this->post(route('admin.orders.cancel', $aliOrder->id), ['note' => 'موجودی نبود'])->assertRedirect();
        $this->assertSame(0, $this->gpu->fresh()->stock_quantity);
        $this->post(route('admin.orders.refund', $aliOrder->id), ['amount' => $aliOrder->grand_total, 'reason' => 'موجودی نبود', 'done' => 1])->assertRedirect();
        $this->assertSame('refunded', $aliOrder->fresh()->payment_status);
        $this->assertSame('refunded', $aliOrder->fresh()->status);
    }

    public function test_late_payment_after_the_order_was_canceled_is_marked_paid_for_refund(): void
    {
        $order = $this->goToBank($this->ali);
        $this->travel(25)->hours();
        app(OrderService::class)->expireUnpaid(); // the reservation is long gone, the order expires

        $this->as($this->ali);
        $this->bank($order, 'OK')->assertSessionHas('error', Order::PAYMENT_ISSUES['order_canceled'][1]);

        $order->refresh();
        $this->assertSame('canceled', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('order_canceled', $order->payment_issue);
        $this->assertSame(1, $this->gpu->fresh()->stock_quantity);   // untouched
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(1, $this->cartQty($this->ali));            // his cart stays
        $this->get(route('account.orders.show', $order->order_number))->assertSee('پیش از رسیدن پرداخت لغو شده بود');

        $this->actingAsStaff($this->staff());
        $this->get(route('admin.orders.show', $order->id))->assertOk()->assertSee('پرداخت پس از لغو سفارش رسید')->assertSee('ثبت بازپرداخت');
        $this->post(route('admin.orders.refund', $order->id), ['amount' => $order->grand_total, 'reason' => 'لغو شده بود', 'done' => 1])->assertRedirect();
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_second_successful_payment_for_the_same_order_takes_stock_once(): void
    {
        $this->gpu->update(['stock_quantity' => 5]);
        $order = $this->goToBank($this->ali);
        $first = Payment::where('order_id', $order->id)->first();
        $this->as($this->ali)->post(route('account.orders.pay', $order->order_number)); // a second tab
        $second = Payment::where('order_id', $order->id)->latest('id')->first();

        $this->bank($order, 'OK', $first)->assertSessionHas('status');
        $this->bank($order, 'OK', $second)->assertSessionHas('error', Order::PAYMENT_ISSUES['duplicate_payment'][1]);
        $this->bank($order, 'OK', $first)->assertSessionHas('status'); // repeat of the first: still fine

        $this->assertSame(4, $this->gpu->fresh()->stock_quantity);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->count());
        $this->assertSame('duplicate_payment', $order->fresh()->payment_issue);
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_canceling_a_paid_order_returns_exactly_what_it_took(): void
    {
        $this->gpu->update(['stock_quantity' => 3]);
        $order = $this->goToBank($this->ali, 2);
        $this->as($this->ali);
        $this->bank($order, 'OK');
        $this->assertSame(1, $this->gpu->fresh()->stock_quantity);

        $this->actingAsStaff($this->staff());
        $this->post(route('admin.orders.cancel', $order->id), ['note' => 'انصراف'])->assertRedirect();
        $this->assertSame(3, $this->gpu->fresh()->stock_quantity);
    }
}
