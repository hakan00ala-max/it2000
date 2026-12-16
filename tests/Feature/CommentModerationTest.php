<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductComment;
use App\Models\Role;
use App\Models\StaffUser;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Approving a comment in the panel really saves it, so the comment (and the store's reply) shows on the product page. */
class CommentModerationTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Str0ng-Passw0rd-x';

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $this->product = Product::create(['name' => 'مانیتور تست', 'slug' => 'm1', 'category_id' => $cat->id, 'price' => 1000, 'stock_quantity' => 3, 'status' => 'active']);
    }

    private function admin(): StaffUser
    {
        return StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => self::PW,
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function comment(string $body): ProductComment
    {
        $c = Customer::firstOrCreate(['mobile' => '09121111383']);

        return ProductComment::create(['product_id' => $this->product->id, 'customer_id' => $c->id, 'author_name' => 'مشتری 1383', 'rating' => 5, 'body' => $body, 'ip' => '127.0.0.1']);
    }

    public function test_approved_comment_and_reply_show_on_the_product_page(): void
    {
        $c = $this->comment('بسیار عالی و مرتب');
        $admin = $this->admin();
        $this->get(route('product.show', $this->product))->assertDontSee('بسیار عالی و مرتب');

        $this->actingAsStaff($admin)->post(route('admin.comments.update', $c->id), ['action' => 'approve', 'store_reply' => 'ممنون از شما'])
            ->assertSessionHas('status');

        $c->refresh();
        $this->assertSame('approved', $c->status);
        $this->assertSame('ممنون از شما', $c->store_reply);
        $this->assertSame($admin->id, $c->moderated_by);
        $this->assertNotNull($c->moderated_at);

        $this->get(route('product.show', $this->product))->assertSee('بسیار عالی و مرتب')->assertSee('ممنون از شما');
    }

    public function test_rejected_comment_stays_hidden_and_leaves_the_pending_list(): void
    {
        $c = $this->comment('نظر نامناسب برای رد');
        $this->actingAsStaff($this->admin())->post(route('admin.comments.update', $c->id), ['action' => 'reject']);

        $this->assertSame('rejected', $c->refresh()->status);
        $this->get(route('product.show', $this->product))->assertDontSee('نظر نامناسب برای رد');
        $this->get(route('admin.comments.index'))->assertDontSee('نظر نامناسب برای رد');
    }

    public function test_storefront_cannot_set_the_moderation_fields(): void
    {
        $c = ProductComment::create(['product_id' => $this->product->id, 'author_name' => 'x', 'rating' => 5, 'body' => 'تلاش برای تایید خودکار', 'status' => 'approved']);

        $this->assertSame('pending', $c->refresh()->status);
    }
}
