<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffUser;
use App\Support\BlogCta;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Blog redesign: article cards, table of contents, related posts and the call-to-action under articles. */
class BlogDesignTest extends TestCase
{
    use RefreshDatabase;

    private function article(string $slug, array $extra = []): Article
    {
        return Article::create(array_merge([
            'slug' => $slug, 'title' => 'عنوان '.$slug, 'summary' => 'خلاصه '.$slug, 'status' => 'published',
            'published_at' => now()->subDay(), 'body_format' => 'markdown',
            'body' => "## ۱. بخش اول\n\nمتن اول\n\n## بخش دوم\n\nمتن دوم",
        ], $extra));
    }

    public function test_article_page_has_toc_cta_and_related_articles(): void
    {
        $this->article('main-post');
        $this->article('other-post');
        $this->article('draft-post', ['status' => 'draft']);

        $res = $this->get('/blog/main-post')->assertOk();
        $res->assertSee('<h2 id="sec-1">', false)->assertSee('href="#sec-2"', false)
            ->assertSee('فهرست مطالب')
            ->assertSee(BlogCta::DEFAULT_TITLE)->assertSee('href="'.route('discounts').'"', false)
            ->assertSee('مطالب بیشتر از مجله')->assertSee('عنوان other-post')
            ->assertDontSee('عنوان draft-post')
            ->assertDontSee('wa.me/98', false); // no WhatsApp number set yet
        // the "۱." of the heading is not repeated in the numbered list
        $this->assertStringContainsString('<a href="#sec-1">بخش اول</a>', $res->getContent());
    }

    public function test_cta_texts_whatsapp_and_switch_come_from_settings(): void
    {
        $this->article('main-post');
        Setting::put('whatsapp', '0912 123 4567', 'general');
        Setting::put('blog_cta_title', 'مشاوره خرید مانیتور', 'blog');
        Setting::put('blog_cta_link', '/category/monitor', 'blog');

        $this->get('/blog/main-post')->assertOk()
            ->assertSee('مشاوره خرید مانیتور')
            ->assertSee('href="https://wa.me/989121234567"', false)
            ->assertSee('href="'.url('/category/monitor').'"', false);

        Setting::put('blog_cta_enabled', '0', 'blog');
        $this->get('/blog/main-post')->assertOk()->assertDontSee('مشاوره خرید مانیتور');
    }

    public function test_whatsapp_numbers_are_normalised(): void
    {
        $this->assertSame('https://wa.me/989121234567', BlogCta::whatsappUrl('۰۹۱۲۱۲۳۴۵۶۷'));
        $this->assertSame('https://wa.me/989121234567', BlogCta::whatsappUrl('+98 912 123 4567'));
        $this->assertSame('https://wa.me/989121234567', BlogCta::whatsappUrl('0098 912 123 4567'));
        $this->assertNull(BlogCta::whatsappUrl(''));
        $this->assertNull(BlogCta::whatsappUrl('123'));
    }

    public function test_blog_list_and_home_use_the_new_cards(): void
    {
        $this->article('first-post', ['published_at' => now()->subHour()]);
        $this->article('second-post');

        $this->get('/blog')->assertOk()
            ->assertSee('class="acard feat"', false)
            ->assertSee('دقیقه مطالعه')->assertSee('عنوان second-post');
        $this->get('/')->assertOk()->assertSee('class="acard-grid"', false)->assertSee('عنوان first-post');
    }

    public function test_first_body_image_is_used_as_card_picture(): void
    {
        $a = $this->article('pic-post', ['body' => "متن\n\n![عکس](https://example.com/p.jpg)"]);
        $this->assertSame('https://example.com/p.jpg', $a->thumbnailUrl());
        $this->assertNull($this->article('no-pic')->thumbnailUrl());
    }

    public function test_admin_saves_blog_cta_settings_and_rejects_unsafe_link(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);

        $this->actingAsStaff($admin)->get('/admin/settings')->assertOk()->assertSee('کادر دعوت به اقدام پایین مقاله‌ها');

        $this->actingAsStaff($admin)->post('/admin/settings/blog', ['blog_cta_link' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('blog_cta_link');

        $this->actingAsStaff($admin)->post('/admin/settings/blog', [
            'blog_cta_enabled' => '1', 'blog_cta_title' => 'عنوان تازه', 'blog_cta_link' => '/discounts',
        ])->assertSessionHasNoErrors();
        $this->assertSame('عنوان تازه', Setting::get('blog_cta_title'));
        $this->assertSame('1', Setting::get('blog_cta_enabled'));
    }
}
