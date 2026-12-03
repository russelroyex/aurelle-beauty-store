<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\Catalog\StorefrontCatalog;
use App\Services\Payments\StripeCards;
use App\Services\Rewards\RewardsService;
use App\Services\Wishlist\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * My account tabs beyond orders, addresses and profile: wishlist, reviews, Glow points and
 * saved cards. Everything is read through the signed-in customer only.
 */
class ExtrasController extends Controller
{
    public function wishlist(WishlistService $wishlist, StorefrontCatalog $catalog): View
    {
        abort_unless(view()->exists('storefront.account.wishlist'), 404);   // only themes that have this page
        return view('storefront.account.wishlist', [
            'products' => $wishlist->products($catalog->products()->with(['brandRecord', 'media', 'variants'])),
        ]);
    }

    public function reviews(Request $request): View
    {
        abort_unless(view()->exists('storefront.account.reviews'), 404);   // only themes that have this page
        return view('storefront.account.reviews', [
            'reviews' => ProductReview::query()->where('user_id', $request->user()->id)->with('product.media')->latest('id')->paginate(10),
        ]);
    }

    public function points(Request $request, RewardsService $rewards): View
    {
        abort_unless(view()->exists('storefront.account.points'), 404);   // only themes that have this page
        $user = $request->user();

        return view('storefront.account.points', [
            'balance' => $rewards->balance($user),
            'pending' => $rewards->pending($user),
            'standing' => $rewards->standing($user),
            'history' => $user->rewardPoints()->with('order')->limit(50)->get(),
        ]);
    }

    public function cards(Request $request, StripeCards $cards): View
    {
        abort_unless(view()->exists('storefront.account.cards'), 404);   // only themes that have this page
        return view('storefront.account.cards', ['cards' => $cards->list($request->user())]);
    }

    public function removeCard(Request $request, string $card, StripeCards $cards): RedirectResponse
    {
        $removed = $cards->remove($request->user(), $card);

        return back()->with($removed ? 'store_toast' : 'error', __($removed ? 'store.account.card_removed' : 'store.account.card_not_removed'));
    }
}
