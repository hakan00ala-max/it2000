<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\License;
use App\Models\MenuItem;
use App\Services\CartService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
        $this->app->singleton(CartService::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.it2000');
        Paginator::defaultSimpleView('vendor.pagination.it2000');

        // data every storefront page needs (menus, promo banner, cart badge)
        View::composer('shop.layout', function ($view) {
            if (! Schema::hasTable('settings')) {
                return;
            }
            $view->with([
                'navCategories' => Category::where('is_active', true)->where('show_in_menu', true)->whereNull('parent_id')->orderBy('sort_order')->get(),
                'menuItems' => MenuItem::visible()->get(),
                'promoBanner' => Banner::activePromo(),
                'cartCount' => app(CartService::class)->count(),
                'footerLicenses' => License::where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()->toDateString()))
                    ->orderBy('sort_order')->limit(4)->get(),
            ]);
        });
    }
}
