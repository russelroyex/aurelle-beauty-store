<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Category;
use App\Models\Combo;
use App\Models\Media;
use App\Models\Product;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Products → Combo packages: products sold together at one price (the bag gives the saving). */
class ComboController extends AdminController
{
    public function index(): View
    {
        $combos = Combo::query()->with(['items.product.variants', 'items.product.media', 'image'])->orderBy('sort_order')->orderBy('id')->paginate(30);

        return view('admin.catalog.combos.index', ['combos' => $combos]);
    }

    public function create(): View
    {
        return $this->form(new Combo);
    }

    public function store(Request $request): RedirectResponse
    {
        $combo = $this->save(new Combo, $request);

        return redirect()->route('admin.combos.edit', $combo)->with('success', __('admin.combos.created'));
    }

    public function edit(Combo $combo): View
    {
        return $this->form($combo->load(['items.product.variants', 'items.product.media']));
    }

    public function update(Request $request, Combo $combo): RedirectResponse
    {
        $this->save($combo, $request);

        return redirect()->route('admin.combos.edit', $combo)->with('success', __('admin.combos.saved'));
    }

    public function destroy(Combo $combo): RedirectResponse
    {
        $combo->delete();

        return redirect()->route('admin.combos.index')->with('success', __('admin.combos.deleted'));
    }

    private function form(Combo $combo): View
    {
        $products = Product::query()->with(['variants', 'media'])->orderBy('id')->get()->map(fn (Product $p) => [
            'id' => $p->id, 'name' => $p->name, 'status' => $p->status->value,
            'price' => $p->variants->where('is_active', true)->min(fn ($v) => $v->price->minor),
            'stock' => $p->variants->sum(fn ($v) => $v->availableQuantity() ?? 999),
            'image' => $p->media->first()?->url('thumb'),
        ])->values();

        return view('admin.catalog.combos.form', [
            'combo' => $combo,
            'products' => $products,
            'categories' => Category::query()->orderBy('parent_id')->orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => $c->name])->all(),
        ]);
    }

    private function save(Combo $combo, Request $request): Combo
    {
        $data = $request->validate([
            'name.en' => ['required', 'string', 'max:120'],
            'name.*' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9-]+$/', Rule::unique('combos', 'slug')->ignore($combo->id)],
            'tagline.*' => ['nullable', 'string', 'max:80'],
            'description.*' => ['nullable', 'string', 'max:400'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:9999999.99', 'decimal:0,2'],
            'category_id' => ['nullable', 'integer', Rule::exists(Category::class, 'id')],
            'image_id' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            'items' => ['required', 'array', 'min:2', 'max:8'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists(Product::class, 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
        ], ['items.min' => __('admin.combos.need_two')]);

        $tz = config('store.display_timezone');
        DB::transaction(function () use ($combo, $data, $request, $tz) {
            $combo->fill([
                'name' => array_filter($data['name']),
                'tagline' => array_filter($data['tagline'] ?? []),
                'description' => array_filter($data['description'] ?? []),
                'price' => $data['price'],
                'category_id' => $data['category_id'] ?? null,
                'image_id' => $data['image_id'] ?? null,
                'starts_at' => filled($data['starts_at'] ?? null) ? \Illuminate\Support\Carbon::parse($data['starts_at'], $tz)->utc() : null,
                'ends_at' => filled($data['ends_at'] ?? null) ? \Illuminate\Support\Carbon::parse($data['ends_at'], $tz)->utc() : null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => $request->boolean('is_active'),
            ]);
            $combo->slug = ($data['slug'] ?? null) ?: ($combo->exists ? $combo->slug : Slug::unique(Combo::class, $data['name']['en'], null, 'combo'));
            $combo->save();

            $combo->items()->delete();
            foreach (array_values($data['items']) as $i => $item) {
                $combo->items()->create(['product_id' => $item['product_id'], 'quantity' => $item['quantity'], 'sort_order' => $i]);
            }
        });

        return $combo;
    }
}
