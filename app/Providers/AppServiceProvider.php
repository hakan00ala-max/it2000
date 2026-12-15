<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\License;
use App\Models\MenuItem;
use App\Services\CartService;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Validator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
        $this->app->singleton(CartService::class);
        $this->app->scoped(\App\Services\StockService::class);
    }

    public function boot(): void
    {
        // opt-in fallback for very old MySQL/MariaDB (see config/database.php default_string_length)
        if ($len = (int) config('database.default_string_length')) {
            Schema::defaultStringLength($len);
        }

        $proxies = trim((string) config('app.trusted_proxies'));
        if ($proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // on the live site every generated link (redirects, payment callback, images) uses https
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // staff-entered links: only site paths, http(s), tel: and mailto: (see App\Support\SafeUrl)
        Validator::extend('safe_link', fn ($attr, $value) => \App\Support\SafeUrl::isSafe(is_string($value) ? $value : null),
            'لینک باید با / شروع شود (مثلاً /discounts) یا یک آدرس کامل http/https باشد.');

        Paginator::defaultView('vendor.pagination.it2000');
        Paginator::defaultSimpleView('vendor.pagination.it2000');

        // Data every storefront page needs (menus, promo banner, cart badge).
        // Every variable always gets a safe default first, so the layout can never hit
        // "Undefined variable" (that used to happen when the early return below skipped
        // everything). Each part is loaded on its own; if one fails (missing table, old
        // database, ...) the page still renders and the reason is written to the log.
        View::composer('shop.layout', function ($view) {
            $data = [
                'navCategories' => collect(),
                'menuItems' => collect(),
                'footerLinks' => collect(),
                'promoBanner' => null,
                'cartCount' => 0,
                'footerLicenses' => collect(),
            ];
            $load = function (string $key, callable $fn) use (&$data) {
                try {
                    $data[$key] = $fn();
                } catch (\Throwable $e) {
                    Log::warning("Storefront layout: could not load {$key}: ".$e->getMessage());
                }
            };
            $load('navCategories', fn () => Category::where('is_active', true)->where('show_in_menu', true)->whereNull('parent_id')->orderBy('sort_order')->get());
            // "location" column arrives with a 2026-12-05 migration; until it runs, fall back to the old single menu
            $hasLocation = rescue(fn () => Schema::hasColumn('menu_items', 'location'), false, false);
            $load('menuItems', fn () => $hasLocation ? MenuItem::visible()->in('header')->get() : MenuItem::visible()->get());
            $load('footerLinks', fn () => $hasLocation ? MenuItem::visible()->in('footer')->get() : collect());
            if (! $hasLocation) {
                // database not migrated yet (no "location" column): show the default quick links
                $data['footerLinks'] = collect([['تماس با ما', '/contact'], ['مجله', '/blog'], ['برندها', '/brands'], ['مجوزها و گواهینامه‌ها', '/licenses']])
                    ->map(fn ($l) => (object) ['title' => $l[0], 'url' => $l[1]]);
            }
            $load('promoBanner', fn () => Banner::activePromo());
            $load('cartCount', fn () => (int) app(CartService::class)->count());
            $load('footerLicenses', fn () => License::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()->toDateString()))
                ->orderBy('sort_order')->limit(4)->get());
            $view->with($data);
        });
    }
}
