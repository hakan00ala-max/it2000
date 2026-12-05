<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The customer purchase path with the local test gateway, sending the same fields as the real checkout form. */
class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private Product $monitor;
    private ShippingMethod $ship;

    protected function setUp(): void
    {
        parent::setUp();
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $this->monitor = Product::create(['name' => 'Monitor', 'slug' => 'monitor-24', 'category_id' => $cat->id, 'price' => 10_000_000, 'stock_quantity' => 5, 'status' => 'active']);
        $this->customer = Customer::create(['mobile' => '09121111111']);
        $this->ship = ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        DB::table('payment_gateways')->insert(['code' => 'test', 'title' => 'test', 'is_active' => true, 'is_default' => true]);
        $this->actingAs($this->customer, 'web');
    }

    private function newAddressForm(array $over = []): array
    {
        // a first-time customer: the form sends address_id=new together with the new address fields
        return $over + [
            'address_id' => 'new', 'shipping_method_id' => $this->ship->id,
            'receiver_name' => 'علی', 'receiver_mobile' => '۰۹۱۲۳۴۵۶۷۸۹', 'province' => 'تهران', 'city' => 'تهران',
            'address' => 'خیابان آزادی، پلاک ۱', 'postal_code' => '',
        ];
    }

    private function placeOrder(array $form): Order
    {
        $this->post(route('cart.add', $this->monitor->id), ['qty' => 2]);
        $this->post(route('checkout.store'), $form)->assertRedirectContains('/payment/test/');

        return Order::latest('id')->firstOrFail();
    }

    private function bank(Order $order, string $status)
    {
        $authority = Payment::where('order_id', $order->id)->latest('id')->value('authority');

        return $this->get(route('payment.callback', ['code' => 'test', 'authority' => $authority, 'status' => $status]));
    }

    public function test_first_time_customer_can_check_out_with_a_new_address(): void
    {
        $order = $this->placeOrder($this->newAddressForm());

        $this->assertSame('pending_payment', $order->status);
        $this->assertSame('09123456789', $order->ship_receiver_mobile);
        $this->assertSame(1, $this->customer->addresses()->count());
        $this->assertTrue((bool) $this->customer->addresses()->first()->is_default);
    }

    public function test_saved_address_can_be_chosen(): void
    {
        $a = $this->customer->addresses()->create(['receiver_name' => 'رضا', 'receiver_mobile' => '09120000000', 'province' => 'تهران', 'city' => 'تهران', 'address' => 'ونک']);
        $order = $this->placeOrder(['address_id' => $a->id, 'shipping_method_id' => $this->ship->id]);

        $this->assertSame('رضا', $order->ship_receiver_name);
    }

    public function test_bad_address_id_is_rejected(): void
    {
        $this->post(route('cart.add', $this->monitor->id), ['qty' => 1]);
        $this->from(route('checkout'))->post(route('checkout.store'), ['address_id' => 'abc', 'shipping_method_id' => $this->ship->id])
            ->assertSessionHasErrors('address_id');
    }

    public function test_validation_errors_are_in_persian(): void
    {
        $this->post(route('cart.add', $this->monitor->id), ['qty' => 1]);
        $this->from(route('checkout'))->post(route('checkout.store'), $this->newAddressForm(['address' => '']))
            ->assertSessionHasErrors(['address' => 'وارد کردن آدرس الزامی است.']);
    }

    public function test_successful_payment_reduces_stock_once_and_empties_the_cart(): void
    {
        $order = $this->placeOrder($this->newAddressForm());
        $this->bank($order, 'OK')->assertRedirect(route('payment.result', $order->order_number));
        $this->bank($order, 'OK'); // the bank (or the customer) hits the return URL twice

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame(3, $this->monitor->fresh()->stock_quantity);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->count());
        $this->get(route('cart'))->assertOk()->assertSee('خالی است');
        $this->get(route('account.orders.show', $order->order_number))->assertOk()->assertSee($order->order_number);
    }

    public function test_failed_and_canceled_payments_keep_the_order_payable(): void
    {
        $order = $this->placeOrder($this->newAddressForm());

        $this->bank($order, 'NOK')->assertSessionHas('error', 'پرداخت آزمایشی ناموفق شد.');
        $this->post(route('account.orders.pay', $order->order_number));
        $this->bank($order, 'CANCEL')->assertSessionHas('error', 'پرداخت توسط شما لغو شد.');

        $order->refresh();
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame('failed', $order->payment_status);
        $this->assertSame(5, $this->monitor->fresh()->stock_quantity);

        // try again from the account page and pay
        $this->post(route('account.orders.pay', $order->order_number))->assertRedirectContains('/payment/test/');
        $this->bank($order, 'OK');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(3, $this->monitor->fresh()->stock_quantity);
    }

    // ---------------- no duplicate order after a failed payment ----------------

    public function test_paying_again_from_the_cart_reuses_the_unpaid_order(): void
    {
        \App\Models\Discount::create(['code' => 'YALDA', 'title' => 'یلدا', 'type' => 'percent', 'value' => 10, 'is_active' => true, 'usage_limit_per_customer' => 1]);
        $this->post(route('cart.add', $this->monitor->id), ['qty' => 2]);
        $this->post(route('cart.coupon'), ['code' => 'YALDA']);
        $this->post(route('checkout.store'), $this->newAddressForm())->assertRedirectContains('/payment/test/');
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('YALDA', $order->discount_code);
        $this->bank($order, 'NOK');

        // the cart still has the same items; the customer checks out again (the code is no longer in the session)
        $this->post(route('checkout.store'), $this->newAddressForm(['address' => 'آدرس تازه']))->assertRedirectContains('/payment/test/');

        $this->assertSame(1, Order::count());
        $order->refresh();
        $this->assertSame('آدرس تازه', $order->ship_address);
        $this->assertSame('YALDA', $order->discount_code);      // discount kept
        $this->assertSame(18_000_000, $order->grand_total);

        $this->bank($order, 'OK');
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame(3, $this->monitor->fresh()->stock_quantity);
        $this->assertSame(1, \App\Models\Discount::first()->used_count);
    }

    public function test_a_changed_cart_creates_a_new_order(): void
    {
        $first = $this->placeOrder($this->newAddressForm());
        $this->bank($first, 'NOK');

        $this->post(route('cart.update', $this->monitor->id), ['qty' => 1]);
        $this->post(route('checkout.store'), $this->newAddressForm())->assertRedirectContains('/payment/test/');

        $this->assertSame(2, Order::count());
        $this->assertSame(1, Order::latest('id')->first()->items()->value('quantity'));
        $this->assertSame(2, $first->items()->value('quantity'));
    }

    public function test_a_price_change_creates_a_new_order(): void
    {
        $first = $this->placeOrder($this->newAddressForm());
        $this->bank($first, 'NOK');

        $this->monitor->update(['price' => 9_000_000]);
        $this->post(route('checkout.store'), $this->newAddressForm())->assertRedirectContains('/payment/test/');

        $this->assertSame(2, Order::count());
        $this->assertSame(18_000_000, Order::latest('id')->first()->grand_total);
    }

    public function test_a_paid_order_is_never_reused(): void
    {
        $first = $this->placeOrder($this->newAddressForm());
        $this->bank($first, 'OK');

        $this->placeOrder($this->newAddressForm());
        $this->assertSame(2, Order::count());
    }
}
