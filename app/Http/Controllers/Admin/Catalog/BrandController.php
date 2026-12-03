<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Brand;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Brands: the makers behind the pieces, shown on product and brand pages. */
class BrandController extends AdminController
{
    public function index(): View
    {
        return view('admin.catalog.brands.index', [
            'brands' => Brand::query()->withCount('products')->orderBy('position')->orderBy('id')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('admin.catalog.brands.form', ['brand' => new Brand]);
    }

    public function store(Request $request): RedirectResponse
    {
        $brand = new Brand;
        $this->fill($brand, $this->validated($request, $brand));

        return redirect()->route('admin.brands.edit', $brand)->with('success', __('admin.brands.created'));
    }

    public function edit(Brand $brand): View
    {
        return view('admin.catalog.brands.form', ['brand' => $brand]);
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $this->fill($brand, $this->validated($request, $brand));

        return redirect()->route('admin.brands.edit', $brand)->with('success', __('admin.brands.saved'));
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        // Products keep working; they simply no longer name a brand.
        // Only this brand's products (WHERE brand_id = this brand): they keep existing, unbranded.
        \App\Models\Product::query()->where('brand_id', $brand->id)->update(['brand_id' => null]);
        $brand->delete();

        return redirect()->route('admin.brands.index')->with('success', __('admin.brands.deleted'));
    }

    private function validated(Request $request, Brand $brand): array
    {
        return $request->validate([
            'name.*' => ['nullable', 'string', 'max:120'],
            'name.en' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9-]+$/', Rule::unique('brands', 'slug')->ignore($brand->id)],
            'origin.*' => ['nullable', 'string', 'max:120'],
            'description.*' => ['nullable', 'string', 'max:10000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'logo_small' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'image_id' => ['nullable', 'integer', 'exists:media,id'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_logo_small' => ['nullable', 'boolean'],
            'is_active' => ['boolean'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    private function fill(Brand $brand, array $data): void
    {
        $brand->fill([
            'name' => array_filter($data['name']),
            'origin' => array_filter($data['origin'] ?? []),
            'description' => array_filter($data['description'] ?? []),
            'is_active' => (bool) ($data['is_active'] ?? false),
            'position' => (int) ($data['position'] ?? 0),
            'image_id' => $data['image_id'] ?? null,
        ]);

        $brand->slug = ($data['slug'] ?? null)
            ?: ($brand->exists ? $brand->slug : Slug::unique(Brand::class, $data['name']['en'], null, 'brand'));

        foreach (['logo', 'logo_small'] as $field) {
            if (! empty($data["remove_{$field}"])) {
                $this->deleteUpload($brand->{$field});
                $brand->{$field} = null;
            }

            if (isset($data[$field])) {
                $this->deleteUpload($brand->{$field});
                $brand->{$field} = $data[$field]->store('brands', config('store.uploads.disk', 'public'));
            }
        }

        $brand->save();
    }

    /** Only files we uploaded are removed; theme assets (themes/…) are left alone. */
    private function deleteUpload(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'themes/')) {
            Storage::disk(config('store.uploads.disk', 'public'))->delete($path);
        }
    }
}
