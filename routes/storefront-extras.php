<?php

use App\Http\Controllers\Storefront\Account\ExtrasController as AccountExtras;
use App\Http\Controllers\Storefront\BagExtrasController;
use App\Http\Controllers\Storefront\ComboController;
use App\Http\Controllers\Storefront\JournalController;
use App\Http\Controllers\Storefront\SocialLoginController;
use Illuminate\Support\Facades\Route;

/*
| Storefront features added in 1.5 (journal, combo packages, brand directory, Glow points,
| gift wrapping, PayPal, saved cards, sign in with Google / Apple). Required at the end of
| routes/storefront.php, so they are registered once per language like the rest.
*/

Route::get('/journal', [JournalController::class, 'index'])->name('journal');
Route::get('/journal/{slug}', [JournalController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('journal.show');

Route::get('/combos', [ComboController::class, 'index'])->name('combos');
Route::post('/combos/{combo}/add', [ComboController::class, 'add'])->whereNumber('combo')->middleware('throttle:30,1,combo-add')->name('combos.add');

Route::get('/brands', [\App\Http\Controllers\Storefront\BrandController::class, 'index'])->name('brands');
Route::get('/products/{slug}/quick', [\App\Http\Controllers\Storefront\ProductController::class, 'quick'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1,quick-view')->name('products.quick');

Route::post('/cart/points', [BagExtrasController::class, 'points'])->middleware('throttle:30,1,bag-points')->name('cart.points');
Route::post('/cart/gift', [BagExtrasController::class, 'gift'])->middleware('throttle:30,1,bag-gift')->name('cart.gift');
Route::post('/cart/items/many', [BagExtrasController::class, 'addMany'])->middleware('throttle:30,1,bag-many')->name('cart.add-many');

Route::get('/checkout/paypal/{token}', [\App\Http\Controllers\PayPalController::class, 'back'])->name('checkout.paypal');

// Sign in with Google / Apple. Apple answers with a POST from its own site: see routes/web.php.
Route::get('/auth/{provider}', [SocialLoginController::class, 'redirect'])->whereIn('provider', ['google', 'apple'])->middleware('throttle:20,1,social-login')->name('auth.social');
Route::get('/auth/google/callback', [SocialLoginController::class, 'google'])->middleware('throttle:20,1,social-login')->name('auth.google.callback');

Route::middleware('auth')->group(function () {
    Route::get('/account/wishlist', [AccountExtras::class, 'wishlist'])->name('account.wishlist');
    Route::get('/account/reviews', [AccountExtras::class, 'reviews'])->name('account.reviews');
    Route::get('/account/points', [AccountExtras::class, 'points'])->name('account.points');
    Route::get('/account/payment-methods', [AccountExtras::class, 'cards'])->name('account.cards');
    Route::delete('/account/payment-methods/{card}', [AccountExtras::class, 'removeCard'])->where('card', 'pm_[A-Za-z0-9]+')->middleware('throttle:10,1,cards')->name('account.cards.destroy');
});
