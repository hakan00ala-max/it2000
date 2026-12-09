<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Telegram low-stock and failed-payment alerts fire from the real payment flow, each behind its own switch. */
class TelegramAlertsTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Str0ng-Passw0rd-x';

    private Product $monitor;
    private ShippingMethod $ship;

    protected function setUp(): void
    {
        parent::setUp();
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $this->monitor = Product::create(['name' => 'Monitor', 'slug' => 'monitor-24', 'category_id' => $cat->id, 'price' => 10_000_000, 'stock_quantity' => 5, 'low_stock_threshold' => 3, 'status' => 'active']);
        $this->ship = ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        DB::table('payment_gateways')->insert(['code' => 'test', 'title' => 'test', 'is_active' => true, 'is_default' => true]);
        $this->actingAs(Customer::create(['mobile' => '09121111111']), 'web');

        Setting::put('telegram_enabled', '1', 'telegram');
        Setting::put('telegram_bot_token', '123:SECRET', 'telegram', true);
        Setting::put('telegram_chat_id', '42', 'telegram');
        Setting::put('telegram_on_paid_order', '0', 'telegram');
        Http::fake(['*' => Http::response(['ok' => true])]);
    }

    private function order(int $qty): Order
    {
        $this->post(route('cart.add', $this->monitor->id), ['qty' => $qty]);
        $this->post(route('checkout.store'), [
            'address_id' => 'new', 'shipping_method_id' => $this->ship->id, 'receiver_name' => 'علی', 'receiver_mobile' => '09123456789',
            'province' => 'تهران', 'city' => 'تهران', 'address' => 'خیابان آزادی', 'postal_code' => '',
        ])->assertRedirectContains('/payment/test/');

        return Order::latest('id')->firstOrFail();
    }

    private function bank(Order $order, string $status): void
    {
        $authority = Payment::where('order_id', $order->id)->latest('id')->value('authority');
        $this->get(route('payment.callback', ['code' => 'test', 'authority' => $authority, 'status' => $status]));
    }

    private function sentTexts(): array
    {
        return Http::recorded()->map(fn ($pair) => $pair[0]['text'])->all();
    }

    public function test_low_stock_alert_is_sent_once_when_stock_crosses_the_threshold(): void
    {
        Setting::put('telegram_on_low_stock', '1', 'telegram');

        $this->bank($this->order(2), 'OK'); // 5 -> 3: reaches the threshold
        Http::assertSent(fn (Request $r) => str_contains($r['text'], 'موجودی این کالاها کم شد') && str_contains($r['text'], 'Monitor: 3'));
        $this->assertCount(1, $this->sentTexts());

        $this->bank($this->order(1), 'OK'); // 3 -> 2: already low, no second alert
        $this->assertCount(1, $this->sentTexts());
    }

    public function test_low_stock_alert_respects_its_switch(): void
    {
        $this->bank($this->order(2), 'OK');
        Http::assertNothingSent();
    }

    public function test_failed_payment_alert(): void
    {
        $order = $this->order(1);
        $this->bank($order, 'NOK');
        Http::assertNothingSent(); // switch is off by default

        Setting::put('telegram_on_failed_payment', '1', 'telegram');
        $this->post(route('account.orders.pay', $order->order_number));
        $this->bank($order, 'CANCEL');
        Http::assertSent(fn (Request $r) => str_contains($r['text'], 'پرداخت ناموفق') && str_contains($r['text'], $order->order_number)
            && str_contains($r['text'], 'لغو') && $r['chat_id'] === '42');
    }

    public function test_settings_page_saves_the_new_switch_and_never_shows_the_token(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsStaff(\App\Models\StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => self::PW,
            'role_id' => \App\Models\Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]));
        $this->post(route('admin.settings.save', 'telegram'), ['telegram_chat_id' => '42', 'telegram_enabled' => '1', 'telegram_on_failed_payment' => '1'])->assertRedirect(route('admin.settings'));
        $this->assertSame('1', Setting::get('telegram_on_failed_payment'));
        $this->assertSame('123:SECRET', Setting::get('telegram_bot_token')); // empty token field keeps the old one
        $this->get(route('admin.settings'))->assertOk()->assertSee('پرداخت ناموفق')->assertDontSee('SECRET');
    }
}
