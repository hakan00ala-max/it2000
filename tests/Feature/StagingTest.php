<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Services\Payment\Gateways\TestGateway;
use App\Services\Payment\Gateways\UnsupportedGateway;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The staging copy (new.it2000.ir): fake bank only with APP_ENV=staging + PAYMENT_TEST_GATEWAY, never on the live site. */
class StagingTest extends TestCase
{
    use RefreshDatabase;

    private PaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = PaymentGateway::create(['code' => 'test', 'title' => 'آزمایشی', 'is_active' => true, 'is_default' => true]);
    }

    private function runAs(string $env, bool $flag): void
    {
        $this->app['env'] = $env;
        config(['it2000.payment.test_gateway' => $flag]);
    }

    public function test_fake_bank_follows_environment_and_flag(): void
    {
        $cases = [
            ['local', false, true],
            ['testing', false, true],
            ['staging', true, true],
            ['staging', false, false],
            ['production', true, false], // the flag never opens it on the live site
            ['production', false, false],
        ];
        foreach ($cases as [$env, $flag, $allowed]) {
            $this->runAs($env, $flag);
            $service = app(PaymentService::class);
            $this->assertSame($allowed, TestGateway::allowed(), "$env flag=".(int) $flag);
            $this->assertSame($allowed, $service->activeGateways()->contains('code', 'test'), "$env flag=".(int) $flag);
            $this->assertInstanceOf($allowed ? TestGateway::class : UnsupportedGateway::class, $service->driver($this->gateway));
        }
    }

    /** Checkout runs as 'testing' (CSRF is only skipped there); the bank pages then run in the environment under test. */
    private function placeOrder(): array
    {
        $this->runAs('testing', false);
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $product = Product::create(['name' => 'Monitor', 'slug' => 'monitor-24', 'category_id' => $cat->id, 'price' => 10_000_000, 'stock_quantity' => 5, 'status' => 'active']);
        $ship = ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        $this->actingAs(Customer::create(['mobile' => '09121111111']), 'web');

        $this->post(route('cart.add', $product->id), ['qty' => 1]);
        $this->post(route('checkout.store'), [
            'address_id' => 'new', 'shipping_method_id' => $ship->id, 'receiver_name' => 'علی', 'receiver_mobile' => '09123456789',
            'province' => 'تهران', 'city' => 'تهران', 'address' => 'خیابان آزادی، پلاک ۱',
        ])->assertRedirectContains('/payment/test/');

        return [$product, Payment::latest('id')->firstOrFail()];
    }

    public function test_full_purchase_works_on_staging(): void
    {
        [$product, $payment] = $this->placeOrder();
        $this->runAs('staging', true);

        $this->get(route('payment.test', $payment->authority))->assertOk()->assertSee('پرداخت موفق');
        $this->get(route('payment.callback', ['code' => 'test', 'authority' => $payment->authority, 'status' => 'OK']));

        $this->assertSame('paid', Order::firstOrFail()->status);
        $this->assertSame(4, $product->fresh()->stock_quantity);
    }

    public function test_fake_success_is_refused_on_the_live_site(): void
    {
        [$product, $payment] = $this->placeOrder();

        // same database, now running as the live site: a forged "success" return must not mark the order paid
        $this->runAs('production', true);
        $this->get(route('payment.test', $payment->authority))->assertNotFound();
        $this->get(route('payment.callback', ['code' => 'test', 'authority' => $payment->authority, 'status' => 'OK']));

        $this->assertNotSame('paid', Order::firstOrFail()->status);
        $this->assertSame('initiated', $payment->fresh()->status); // the live site does not even look the payment up
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_staging_is_hidden_from_search_engines_and_marked(): void
    {
        $this->runAs('staging', true);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap');
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('نسخه آزمایشی سایت');

        $this->runAs('production', false);
        $this->get('/')->assertHeaderMissing('X-Robots-Tag')->assertDontSee('نسخه آزمایشی سایت');
    }
}
