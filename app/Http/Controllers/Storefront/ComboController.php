<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Combo;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Combo packages: the page, and "Add combo to bag" (the bag then gives the combo price). */
class ComboController extends Controller
{
    public function index(): View
    {
        abort_unless(view()->exists('storefront.combos.index'), 404);   // only themes that have this page
        $combos = Combo::query()->live()->with(['items.product.media', 'items.product.variants', 'items.product.brandRecord', 'category', 'image'])->get()
            ->filter(fn (Combo $c) => $c->items->isNotEmpty())->values();

        return view('storefront.combos.index', [
            'combos' => $combos,
            'tabs' => $combos->pluck('category')->filter()->unique('id')->values(),
        ]);
    }

    public function add(Request $request, Combo $combo, CartService $cart): JsonResponse|RedirectResponse
    {
        $combo = Combo::query()->live()->whereKey($combo->id)->with('items.product.variants')->firstOrFail();
        if (! $combo->isAvailable()) {
            throw ValidationException::withMessages(['combo' => __('store.combos.unavailable')]);
        }

        // All or nothing: a set with one product missing would not get the combo price.
        DB::transaction(function () use ($combo, $cart) {
            foreach ($combo->items as $item) {
                $variant = $item->product->variants->filter(fn ($v) => $v->isPurchasable())->sortBy(fn ($v) => $v->price->minor)->first();
                $cart->add($variant, $item->quantity);
            }
        });

        $message = __('store.combos.added', ['name' => $combo->name]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'count' => $cart->count(), 'cart_url' => store_route('cart')])
            : back()->with('store_toast', $message);
    }
}
