<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Footer "quick links" are managed from the admin menu manager (location = footer). */
class FooterLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_footer_has_no_used_items_link_and_shows_credit(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $footer = substr($html, strpos($html, '<footer'));

        $this->assertStringNotContainsString('کالای دست دوم', $footer);
        $this->assertStringContainsString('href="'.url('/contact').'"', $footer);
        $this->assertStringContainsString('https://wa.me/@meisam20', $footer);
        $this->assertStringContainsString('Meisam.A', $footer);
        $this->assertStringNotContainsString('همه حقوق محفوظ است', $footer);
    }

    public function test_owner_can_add_hide_and_reorder_footer_links(): void
    {
        MenuItem::create(['title' => 'کالای دست دوم', 'url' => '/used', 'location' => 'footer', 'is_visible' => true, 'sort_order' => 0]);
        MenuItem::where('location', 'footer')->where('url', '/blog')->update(['is_visible' => false]);

        $html = $this->get('/')->assertOk()->getContent();
        $footer = substr($html, strpos($html, '<footer'));

        $this->assertStringContainsString('کالای دست دوم', $footer);
        $this->assertStringNotContainsString('href="'.url('/blog').'"', $footer);
    }

    public function test_footer_links_do_not_leak_into_the_header_menu(): void
    {
        MenuItem::create(['title' => 'فقط-فوتر', 'url' => '/only-footer', 'location' => 'footer', 'is_visible' => true]);

        $html = $this->get('/')->assertOk()->getContent();
        $header = substr($html, 0, strpos($html, '<footer'));

        $this->assertStringNotContainsString('فقط-فوتر', $header);
    }

    public function test_footer_shows_default_links_before_the_new_migration_is_run(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            $t->dropIndex(['location']);
            $t->dropColumn('location');
        });

        $html = $this->get('/')->assertOk()->getContent();
        $footer = substr($html, strpos($html, '<footer'));
        $this->assertStringContainsString('href="'.url('/contact').'"', $footer);
        $this->assertStringNotContainsString('کالای دست دوم', $footer);
    }
}
