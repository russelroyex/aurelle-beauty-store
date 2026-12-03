<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Concern;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Products → Concerns: "Shop by concern", the Shop filter and the mega menus. */
class ConcernController extends AdminController
{
    public function index(): View
    {
        return view('admin.catalog.concerns.index', ['concerns' => Concern::query()->withCount('products')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.catalog.concerns.form', ['concern' => new Concern]);
    }

    public function store(Request $request): RedirectResponse
    {
        $concern = $this->save(new Concern, $request);

        return redirect()->route('admin.concerns.edit', $concern)->with('success', __('admin.concerns.created'));
    }

    public function edit(Concern $concern): View
    {
        return view('admin.catalog.concerns.form', ['concern' => $concern]);
    }

    public function update(Request $request, Concern $concern): RedirectResponse
    {
        $this->save($concern, $request);

        return redirect()->route('admin.concerns.edit', $concern)->with('success', __('admin.concerns.saved'));
    }

    public function destroy(Concern $concern): RedirectResponse
    {
        $concern->delete();   // products stay; only the link to the concern goes

        return redirect()->route('admin.concerns.index')->with('success', __('admin.concerns.deleted'));
    }

    private function save(Concern $concern, Request $request): Concern
    {
        $data = $request->validate([
            'name.en' => ['required', 'string', 'max:80'],
            'name.*' => ['nullable', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/', Rule::unique('concerns', 'slug')->ignore($concern->id)],
            'description.*' => ['nullable', 'string', 'max:300'],
            'ingredients.*' => ['nullable', 'string', 'max:200'],
            'icon' => ['nullable', Rule::in(Concern::ICONS)],
            'image_id' => ['nullable', 'integer', 'exists:media,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
        ]);

        $concern->fill([
            'name' => array_filter($data['name']),
            'description' => array_filter($data['description'] ?? []),
            'ingredients' => array_filter($data['ingredients'] ?? []),
            'icon' => $data['icon'] ?? null,
            'image_id' => $data['image_id'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);
        $concern->slug = ($data['slug'] ?? null) ?: ($concern->exists ? $concern->slug : Slug::unique(Concern::class, $data['name']['en'], null, 'concern'));
        $concern->save();

        return $concern;
    }
}
