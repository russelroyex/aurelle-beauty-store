<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Catalog\StorefrontCatalog;
use App\Services\Wishlist\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request, WishlistService $wishlist, StorefrontCatalog $catalog): View
    {
        // A shared list carries its pieces in the link, so the person opening it sees the
        // same pieces rather than their own (probably empty) wishlist.
        $shared = array_filter(explode(',', (string) $request->query('items')));
        $products = $shared
            ? $catalog->products()->whereIn('slug', array_slice($shared, 0, 60))->get()
            : $wishlist->products($catalog->products());

        return view('storefront.wishlist.index', [
            'products' => $products,
            'shared' => (bool) $shared,
            'shareUrl' => $shared
                ? $request->fullUrl()
                : store_route('wishlist').($products->isNotEmpty() ? '?items='.$products->pluck('slug')->implode(',') : ''),
        ]);
    }

    public function toggle(Request $request, int $product, WishlistService $wishlist, StorefrontCatalog $catalog): JsonResponse|RedirectResponse
    {
        $product = $catalog->products()->whereKey($product)->first() ?? abort(404);
        $saved = $wishlist->toggle($product);
        $message = __($saved ? 'store.wishlist.added' : 'store.wishlist.removed', ['name' => $product->name]);

        if ($request->expectsJson()) {
            return response()->json(['saved' => $saved, 'count' => $wishlist->count(), 'message' => $message]);
        }

        return back()->with('store_toast', $message);
    }
}
