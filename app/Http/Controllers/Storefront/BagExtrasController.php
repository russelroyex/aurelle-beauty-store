<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The bag's extras: spending Glow points, gift wrapping, and adding several products at once. */
class BagExtrasController extends Controller
{
    /** "Use 500 Glow points": signed-in customers only; the bag checks the balance each time. */
    public function points(Request $request, CartService $cart): JsonResponse|RedirectResponse
    {
        abort_unless($request->user('web'), 403);
        $data = $request->validate(['points' => ['required', 'integer', 'min:0', 'max:10000000']]);
        $cart->usePoints((int) $data['points']);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function gift(Request $request, CartService $cart): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['gift_wrap' => ['boolean'], 'gift_note' => ['nullable', 'string', 'max:300']]);
        $cart->setGift($request->boolean('gift_wrap'), $data['gift_note'] ?? null);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('store_toast', __('store.cart.gift_saved'));
    }

    /** "Frequently bought together → Add selected to bag": all or none. */
    public function addMany(Request $request, CartService $cart): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['variant_ids' => ['required', 'array', 'min:1', 'max:6'], 'variant_ids.*' => ['integer']]);
        $variants = ProductVariant::query()->whereKey($data['variant_ids'])->with('product')->get();
        if ($variants->count() !== count(array_unique($data['variant_ids']))) {
            throw ValidationException::withMessages(['variant_ids' => __('store.cart.unavailable')]);
        }

        DB::transaction(fn () => $variants->each(fn ($v) => $cart->add($v, 1)));
        $message = __('store.cart.added_many', ['count' => $variants->count()]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'count' => $cart->count(), 'cart_url' => store_route('cart')])
            : back()->with('store_toast', $message);
    }
}
