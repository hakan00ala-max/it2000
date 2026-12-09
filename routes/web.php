<?php

use App\Http\Controllers\Shop\{AccountController, CartController, CatalogController, CheckoutController, ContentController, HomeController, PaymentController, ProductController, SeoController, TrackController};
use App\Http\Middleware\TrackPageView;
use Illuminate\Support\Facades\Route;

require __DIR__.'/it2000.php';
require __DIR__.'/admin.php';

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::post('/track/view', [TrackController::class, 'view'])->middleware('throttle:120,1')->name('track.view');
Route::post('/track/click', [TrackController::class, 'click'])->middleware('throttle:60,1');

// payment bank return (CSRF-exempt in bootstrap/app.php)
Route::match(['get', 'post'], '/payment/callback/{code}', [PaymentController::class, 'callback'])->middleware('throttle:30,1')->name('payment.callback');
Route::get('/payment/test/{authority}', [PaymentController::class, 'testPage'])->name('payment.test');

Route::middleware(TrackPageView::class)->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/category/{slug}', [CatalogController::class, 'category'])->name('category.show');
    Route::get('/search', [CatalogController::class, 'search'])->name('search');
    Route::get('/discounts', [CatalogController::class, 'discounts'])->name('discounts');
    Route::get('/brands', [CatalogController::class, 'brands'])->name('brands');
    Route::get('/product/{product:slug}', [ProductController::class, 'show'])->name('product.show');
    Route::get('/contact', [ContentController::class, 'contact'])->name('contact');
    Route::get('/licenses', [ContentController::class, 'licenses'])->name('licenses');
    Route::get('/used', [ContentController::class, 'usedIndex'])->name('used.index');
    Route::get('/used/{item:slug}', [ContentController::class, 'usedShow'])->name('used.show');
    Route::get('/blog', [ContentController::class, 'blogIndex'])->name('blog.index');
    Route::get('/blog/{article:slug}', [ContentController::class, 'blogShow'])->name('blog.show');
});
Route::post('/contact', [ContentController::class, 'contactSend'])->middleware('throttle:5,1')->name('contact.send');

Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update/{product}', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove/{product}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->middleware('throttle:10,1')->name('cart.coupon');
Route::post('/cart/coupon/remove', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

Route::middleware('auth:web')->group(function () {
    Route::post('/product/{product}/comment', [ProductController::class, 'comment'])->middleware('throttle:5,1')->name('product.comment');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/payment/result/{number}', [PaymentController::class, 'result'])->name('payment.result');

    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::get('/account/orders', [AccountController::class, 'orders'])->name('account.orders');
    Route::get('/account/orders/{number}', [AccountController::class, 'order'])->name('account.orders.show');
    Route::post('/account/orders/{number}/pay', [AccountController::class, 'pay'])->name('account.orders.pay');
    Route::get('/account/addresses', [AccountController::class, 'addresses'])->name('account.addresses');
    Route::post('/account/addresses', [AccountController::class, 'addressStore'])->name('account.addresses.store');
    Route::post('/account/addresses/{id}/delete', [AccountController::class, 'addressDelete'])->name('account.addresses.delete');
    Route::post('/account/addresses/{id}/default', [AccountController::class, 'addressDefault'])->name('account.addresses.default');
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::post('/account/profile', [AccountController::class, 'profileUpdate'])->name('account.profile.update');
});
