<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Support\Search;
use App\Http\Controllers\Admin\AdminController;
use App\Actions\Checkout\PlaceOrder;
use App\Mail\OrderPlaced;
use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\OrderService;
use App\Services\Payments\CashOnDeliveryGateway;
use App\Services\Payments\ManualGateway;
use App\Services\Shipping\ShippingService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * "Create order" for phone, WhatsApp and in-person sales. The chosen items go through the
 * same PlaceOrder action as the website checkout, so stock, VAT, deals, discount codes and
 * order numbers work exactly the same.
 */
class DraftOrderController extends AdminController
{
    public function create(Request $request): View
    {
        // ?draft=12 picks up where the team left off.
        $draft = $request->filled('draft')
            ? $this->visibleDrafts($request)->find($request->integer('draft'))
            : null;

        return view('admin.sales.orders.create', ['draft' => $draft]);
    }

    /** The saved, unplaced orders. */
    public function drafts(Request $request): View
    {
        return view('admin.sales.orders.drafts', [
            'drafts' => $this->visibleDrafts($request)->with('admin:id,name')->latest('updated_at')->paginate(25),
        ]);
    }

    /**
     * Save what has been entered so far, without placing anything.
     *
     * A draft is deliberately not an order: it has no number, holds no stock and appears in
     * no report until it is actually placed.
     */
    public function saveDraft(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'draft_id' => ['nullable', 'integer', Rule::exists('order_drafts', 'id')],
            'lines' => ['nullable', 'array', 'max:100'],
            'lines.*' => ['integer', 'min:1', 'max:999'],
            'customer_id' => ['nullable', 'integer', Rule::exists(User::class, 'id')],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'name' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'size:2'],
            'region' => ['nullable', 'string', 'max:100'],
            'emirate' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:100'],
            'address_line' => ['nullable', 'string', 'max:200'],
            'building' => ['nullable', 'string', 'max:100'],
            'shipping_method' => ['nullable', 'string', 'max:60'],
            'discount_code' => ['nullable', 'string', 'max:40'],
            'payment' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'locale' => ['nullable', 'string', 'max:5'],
        ]);

        $lines = collect($data['lines'] ?? [])->filter();
        $variants = ProductVariant::query()->with('product:id,name')->whereIn('id', $lines->keys())->get();
        $subtotal = $variants->sum(fn ($variant) => $variant->price->minor * (int) ($lines[$variant->id] ?? 0));

        $attributes = [
            'admin_id' => $request->user('admin')?->id,
            'customer_id' => $data['customer_id'] ?? null,
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'items_count' => $lines->sum(),
            'subtotal' => $subtotal,
            'payload' => collect($data)->except('draft_id')->all(),
        ];

        // Saving again updates the same draft rather than leaving a trail of copies.
        $draft = filled($data['draft_id'] ?? null)
            ? tap($this->visibleDrafts($request)->findOrFail($data['draft_id']))->update($attributes)
            : \App\Models\OrderDraft::query()->create($attributes);

        return redirect()->route('admin.draft-orders.create', ['draft' => $draft->id])
            ->with('success', __('admin.draft.saved'));
    }

    public function destroyDraft(\App\Models\OrderDraft $draft): RedirectResponse
    {
        $draft->delete();

        return redirect()->route('admin.draft-orders.drafts')->with('success', __('admin.draft.deleted'));
    }

    /** Product search for the "Add products" box. */
    public function variants(Request $request): JsonResponse
    {
        $term = mb_strtolower(trim((string) $request->query('q')));

        // ?ids=3,7 is how a saved draft loads its products back, at today's prices.
        $ids = collect(explode(',', (string) $request->query('ids')))->filter(fn ($id) => ctype_digit(trim($id)))->take(100);

        $variants = ProductVariant::query()
            ->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))
            ->where('is_active', true)
            ->whereHas('product', fn ($p) => $p->where('status', 'active'))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => Search::like($w, 'sku', $term)
                ->orWhereHas('product', fn ($p) => Search::likeAny($p, ['name->en', 'name->ar'], $term))))
            ->with(['product.media', 'optionValues', 'image'])
            ->orderBy('product_id')->orderBy('position')->limit($ids->isNotEmpty() ? 100 : 20)->get();

        return response()->json(['variants' => $variants->map(fn (ProductVariant $v) => [
            'id' => $v->id,
            'title' => $v->product->name,
            'variant' => $v->title() ?: null,
            'sku' => $v->sku,
            'price' => $v->price->minor,
            'price_label' => price_admin($v->price),
            'stock' => $v->track_inventory && ! $v->allow_backorder ? $v->stock_quantity : null,
            'image' => ($v->image ?? $v->product->media->first())?->url('thumb'),
        ])]);
    }

    public function customers(Request $request): JsonResponse
    {
        $term = mb_strtolower(trim((string) $request->query('q')));
        $customers = User::query()->where('is_active', true)
            ->where(fn ($q) => Search::likeAny($q, ['name', 'email'], $term)->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $term).'%'))
            ->with(['addresses' => fn ($q) => $q->where('is_default', true)])->limit(8)->get();

        return response()->json(['customers' => $customers->map(fn (User $u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone,
            'address' => ($a = $u->addresses->first()) ? $a->only(['name', 'phone', 'country', 'region', 'emirate', 'city', 'address_line', 'building']) : null,
        ])]);
    }

    /** Delivery options for the chosen items and emirate. */
    public function rates(Request $request, ShippingService $shipping): JsonResponse
    {
        \App\Support\AddressFields::prepare($request);
        // A quote needs the country (and the emirate in the UAE), not the state yet.
        $data = $request->validate(['lines' => ['array'], 'lines.*' => ['integer', 'min:1'], ...\App\Support\AddressFields::rules($request), 'region' => ['nullable', 'string', 'max:100']]);
        $variants = ProductVariant::query()->whereKey(array_keys($data['lines'] ?? []))->get()->keyBy('id');
        $subtotal = Money::zero(config('store.base_currency'));
        $weight = 0;
        foreach ($data['lines'] ?? [] as $id => $qty) {
            if ($v = $variants->get($id)) {
                $subtotal = $subtotal->add($v->price->multiply($qty));
                $weight += (int) $v->weight_grams * $qty;
            }
        }

        return response()->json(['rates' => collect($shipping->rates($subtotal, (string) ($data['emirate'] ?? ''), $weight, $data['country']))->map(fn ($r) => [
            'code' => $r->code, 'name' => $r->name[app()->getLocale()] ?? reset($r->name), 'price' => price_admin($r->price),
        ])->values()]);
    }

    public function store(Request $request, PlaceOrder $place, CartService $carts, OrderService $orders): RedirectResponse
    {
        $request->merge(['phone' => preg_replace('/[^\d+]/', '', (string) $request->input('phone')), 'email' => mb_strtolower(trim((string) $request->input('email')))]);
        \App\Support\AddressFields::prepare($request);
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*' => ['integer', 'min:1', 'max:999'],
            'customer_id' => ['nullable', 'integer', Rule::exists(User::class, 'id')],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^\+?\d{7,15}$/'],
            'name' => ['required', 'string', 'max:120'],
            ...\App\Support\AddressFields::rules($request),
            'city' => ['required', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:200'],
            'building' => ['nullable', 'string', 'max:100'],
            'shipping_method' => ['required', 'string', 'max:60'],
            'discount_code' => ['nullable', 'string', 'max:40'],
            'payment' => ['required', Rule::in(['paid', 'cod'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'locale' => ['required', Rule::in(app(\App\Support\Localization::class)->codes())],
            'draft_id' => ['nullable', 'integer'],
        ], ['phone.regex' => __('store.checkout.phone_invalid')], ['lines' => __('admin.draft.products')]);

        $admin = $request->user('admin');
        $customer = isset($data['customer_id']) ? User::find($data['customer_id']) : User::query()->where('email', $data['email'])->first();
        $gateway = $data['payment'] === 'paid' ? app(ManualGateway::class) : app(CashOnDeliveryGateway::class);

        // A temporary bag with the chosen items, placed like any other order.
        $cart = Cart::create(['token' => Str::random(40), 'discount_code' => filled($data['discount_code'] ?? null) ? strtoupper($data['discount_code']) : null]);
        try {
            foreach ($data['lines'] as $variantId => $qty) {
                $cart->items()->create(['product_variant_id' => (int) $variantId, 'quantity' => (int) $qty]);
            }
            $carts->useCart($cart);

            // The order (and its emails) use the customer's language, not the admin's.
            $adminLocale = app()->getLocale();
            app()->setLocale($data['locale']);
            $order = $place->handle([
                'email' => $data['email'], 'phone' => $data['phone'], 'name' => $data['name'],
                'country' => $data['country'], 'region' => $data['region'] ?? null,
                'emirate' => $data['emirate'] ?? null, 'city' => $data['city'], 'address_line' => $data['address_line'], 'building' => $data['building'] ?? null,
                'shipping_method' => $data['shipping_method'], 'payment_method' => $gateway->code(), 'notes' => $data['notes'] ?? null,
                'marketing_opt_in' => false, 'save_address' => false, 'locale' => $data['locale'],
            ], $gateway, $customer);
        } finally {
            app()->setLocale($adminLocale ?? app()->getLocale());
            DB::table('carts')->where('id', $cart->id)->delete();
        }

        // The draft has become a real order, so it is no longer waiting to be finished.
        if ($id = $data['draft_id'] ?? null) {
            $this->visibleDrafts($request)->whereKey($id)->delete();
        }

        $orders->log($order, 'created_by_admin', $admin->name, $admin);
        if ($data['payment'] === 'paid') {
            $orders->markPaid($order, __('admin.orders.methods.manual'), $admin);
        }

        if ($request->boolean('notify')) {
            try {
                Mail::to($order->email)->send(new OrderPlaced($order->fresh()));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('admin.orders.show', $order)->with('success', __('admin.draft.created', ['number' => $order->number]));
    }

    /**
     * The drafts this admin may open: the Owner and Managers see every draft; the Orders role
     * only the drafts it started itself.
     */
    private function visibleDrafts(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $admin = $request->user('admin');

        return \App\Models\OrderDraft::query()
            ->when($admin->role === \App\Enums\AdminRole::Orders, fn ($q) => $q->where('admin_id', $admin->id));
    }
}
