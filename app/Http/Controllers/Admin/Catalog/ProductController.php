<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Admin\AdminController;
use App\Support\Search;
use App\Actions\Catalog\SaveProduct;
use App\Enums\ProductStatus;
use App\Http\Requests\Admin\Catalog\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends AdminController
{
    public const SORTS = ['newest', 'oldest', 'updated', 'name', 'name_desc'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'category' => ['nullable', 'integer'],
            'stock' => ['nullable', Rule::in(['in', 'low', 'out'])],
            'featured' => ['nullable', Rule::in(['yes'])],
            'sort' => ['nullable', Rule::in(self::SORTS)],
        ]);
        $low = (int) settings()->get('inventory.low_stock_threshold', 5);
        $inStock = fn ($v) => $v->where('is_active', true)->where(fn ($s) => $s->where('track_inventory', false)->orWhere('stock_quantity', '>', 0)->orWhere('allow_backorder', true));

        $products = Product::query()
            ->with(['media' => fn ($q) => $q->select('media.*'), 'variants', 'categories'])
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['category'] ?? null, fn (Builder $q, int $id) => $q->whereHas('categories', fn ($c) => $c->whereKey($id)))
            ->when($filters['featured'] ?? null, fn (Builder $q) => $q->where('is_featured', true))
            ->when($filters['stock'] ?? null, fn (Builder $q, string $stock) => match ($stock) {
                'in' => $q->whereHas('variants', $inStock),
                'out' => $q->whereDoesntHave('variants', $inStock),
                'low' => $q->whereHas('variants', fn ($v) => $v->where('is_active', true)->where('track_inventory', true)->whereBetween('stock_quantity', [1, $low])),
            })
            ->tap(fn (Builder $q) => match ($filters['sort'] ?? 'newest') {
                'oldest' => $q->oldest('id'),
                'name' => $q->orderBy('name->en'),
                'name_desc' => $q->orderByDesc('name->en'),
                'updated' => $q->latest('updated_at'),
                default => $q->latest('id'),
            })
            ->paginate(50)
            ->withQueryString();

        return view('admin.catalog.products.index', [
            'products' => $products,
            'filters' => $filters,
            // A count per status, through the query builder. Four small indexed counts
            // rather than a hand-written aggregate.
            'statusCounts' => collect(\App\Enums\ProductStatus::cases())
                ->mapWithKeys(fn ($status) => [$status->value => Product::query()->where('status', $status)->count()])
                ->filter(),
            'categories' => Category::flatTree(),
        ]);
    }

    public function create(): View
    {
        return view('admin.catalog.products.form', [
            'product' => new Product(['status' => ProductStatus::Draft]),
            'formState' => $this->formState(null),
            'categories' => Category::flatTree(),
        ]);
    }

    public function store(ProductRequest $request, SaveProduct $save): RedirectResponse
    {
        $product = $save->handle($request->validated(), null, $request->user('admin'));

        return redirect()->route('admin.products.edit', $product)->with('success', __('admin.products.created'));
    }

    public function edit(Product $product): View
    {
        return view('admin.catalog.products.form', [
            'product' => $product,
            'formState' => $this->formState($product),
            'categories' => Category::flatTree(),
        ]);
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $save): RedirectResponse
    {
        $save->handle($request->validated(), $product, $request->user('admin'));

        return redirect()->route('admin.products.edit', $product)->with('success', __('admin.products.saved'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', __('admin.products.deleted'));
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['active', 'draft', 'archived', 'delete'])],
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $query = Product::query()->whereKey($data['ids']);

        if ($data['action'] === 'delete') {
            $count = $query->get()->each->delete()->count();
        } else {
            $count = 0;
            foreach ($query->get() as $product) {
                $product->status = ProductStatus::from($data['action']);
                $product->published_at ??= $data['action'] === 'active' ? now() : null;
                $product->save();
                $count++;
            }
        }

        return back()->with('success', trans_choice('admin.products.bulk_done', $count, ['count' => $count]));
    }

    private function search(Builder $query, string $term): void
    {
        $like = '%'.mb_strtolower($term).'%';

        $query->where(function (Builder $q) use ($term) {
            // Search both languages and SKUs, case-insensitively.
            Search::like($q, 'name->en', $term)
                ->pipe(fn ($inner) => Search::like($inner, 'name->ar', $term, or: true))
                ->orWhereHas('variants', fn ($v) => Search::like($v, 'sku', $term));
        });
    }

    /**
     * Everything the Alpine product editor needs, as plain arrays.
     * On a failed save, the submitted values (old input) are restored instead.
     */
    private function formState(?Product $product): array
    {
        $product?->load(['options.values', 'variants.optionValues', 'media']);

        $options = old('options', $product?->options->map(fn (ProductOption $o) => [
            'id' => $o->id,
            'key' => 'o'.$o->id,
            'name' => ['en' => $o->getTranslation('name', 'en', false), 'ar' => $o->getTranslation('name', 'ar', false)],
            'values' => $o->values->map(fn ($v) => [
                'id' => $v->id,
                'key' => 'v'.$v->id,
                'value' => ['en' => $v->getTranslation('value', 'en', false), 'ar' => $v->getTranslation('value', 'ar', false)],
            ])->all(),
        ])->all() ?? []);

        $variants = old('variants', $product?->variants->map(fn (ProductVariant $v) => [
            'id' => $v->id,
            'option_keys' => $v->optionValues->map(fn ($value) => 'v'.$value->id)->all(),
            'price' => $v->price->toDecimal(),
            'compare_at_price' => $v->compare_at_price?->toDecimal(),
            'cost_price' => $v->cost_price?->toDecimal(),
            'sku' => $v->sku,
            'barcode' => $v->barcode,
            'weight_grams' => $v->weight_grams,
            'track_inventory' => $v->track_inventory,
            'allow_backorder' => $v->allow_backorder,
            'is_active' => $v->is_active,
            'stock_quantity' => $v->stock_quantity,
            'original_stock' => $v->stock_quantity,
            'media_id' => $v->media_id,
        ])->all() ?? []);

        $mediaIds = old('media_ids', $product?->media->pluck('id')->all() ?? []);
        $media = \App\Models\Media::query()->whereKey($mediaIds)->get()->keyBy('id');

        return [
            'options' => array_values($options),
            'variants' => array_values($variants),
            'media' => collect($mediaIds)->map(fn ($id) => $media->get($id)?->toPickerArray())->filter()->values()->all(),
            'uploadUrl' => route('admin.media.store'),
            'libraryUrl' => route('admin.media.index', ['format' => 'json']),
            'baseCurrency' => config('store.base_currency'),
        ];
    }
}
