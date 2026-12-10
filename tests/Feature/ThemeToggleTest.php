<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dark neon theme: toggle button in the storefront header, saved choice applied in <head> before paint. */
class ThemeToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_header_has_theme_toggle_and_early_script(): void
    {
        foreach (['/', '/contact', '/blog', '/cart'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('data-theme-toggle', $html, $url);
            $head = substr($html, 0, strpos($html, '</head>'));
            $this->assertStringContainsString("localStorage.getItem('theme')==='dark'", $head, $url);
        }
    }

    public function test_customer_login_page_follows_saved_theme(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString("setAttribute('data-theme','dark')", substr($html, 0, strpos($html, '</head>')));
    }

    public function test_dark_tokens_exist_and_admin_layout_has_no_toggle(): void
    {
        $css = file_get_contents(public_path('css/tokens.css'));
        $this->assertStringContainsString('[data-theme="dark"]', $css);
        $this->assertStringContainsString('--color-on-primary', $css);
        $this->assertStringNotContainsString('data-theme-toggle', file_get_contents(resource_path('views/admin/layout.blade.php')));
    }
}
