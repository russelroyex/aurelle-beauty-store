<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Admin\AdminController;
use App\Models\ArticleCategory;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Content → Journal → Categories: the journal's filter tabs, on one screen. */
class ArticleCategoryController extends AdminController
{
    public function index(): View
    {
        return view('admin.content.articles.categories', ['categories' => ArticleCategory::query()->withCount('articles')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        ArticleCategory::create(['name' => array_filter($data['name']), 'slug' => Slug::unique(ArticleCategory::class, $data['name']['en'], null, 'topic'), 'sort_order' => (int) ($data['sort_order'] ?? 0)]);

        return back()->with('success', __('admin.articles.category_saved'));
    }

    public function update(Request $request, ArticleCategory $category): RedirectResponse
    {
        $data = $this->validated($request);
        $category->update(['name' => array_filter($data['name']), 'sort_order' => (int) ($data['sort_order'] ?? 0)]);

        return back()->with('success', __('admin.articles.category_saved'));
    }

    public function destroy(ArticleCategory $category): RedirectResponse
    {
        $category->delete();   // its articles stay, without a category

        return back()->with('success', __('admin.articles.category_deleted'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name.en' => ['required', 'string', 'max:60'],
            'name.*' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }
}
