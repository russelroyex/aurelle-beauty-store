<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Media;
use App\Models\Product;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Content → Journal: articles. Categories have their own small screen (ArticleCategoryController). */
class ArticleController extends AdminController
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('status'), ['published', 'scheduled', 'draft'], true) ? $request->query('status') : null;
        $articles = Article::query()->with(['category', 'image'])
            ->when($tab === 'draft', fn ($q) => $q->where('status', 'draft'))
            ->when($tab === 'published', fn ($q) => $q->where('status', 'published')->where('published_at', '<=', now()))
            ->when($tab === 'scheduled', fn ($q) => $q->where('status', 'published')->where('published_at', '>', now()))
            ->orderByDesc('published_at')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('admin.content.articles.index', ['articles' => $articles, 'tab' => $tab]);
    }

    public function create(): View
    {
        return $this->form(new Article(['status' => 'draft', 'published_at' => now()]));
    }

    public function store(Request $request): RedirectResponse
    {
        $article = $this->save(new Article, $request);

        return redirect()->route('admin.articles.edit', $article)->with('success', __('admin.articles.created'));
    }

    public function edit(Article $article): View
    {
        return $this->form($article->load('products'));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $this->save($article, $request);

        return redirect()->route('admin.articles.edit', $article)->with('success', __('admin.articles.saved'));
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', __('admin.articles.deleted'));
    }

    private function form(Article $article): View
    {
        return view('admin.content.articles.form', [
            'article' => $article,
            'categories' => ArticleCategory::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => $c->name])->all(),
            'products' => Product::query()->orderBy('id')->get(['id', 'name']),
        ]);
    }

    private function save(Article $article, Request $request): Article
    {
        $data = $request->validate([
            'title.en' => ['required', 'string', 'max:160'],
            'title.*' => ['nullable', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9-]+$/', Rule::unique('articles', 'slug')->ignore($article->id)],
            'excerpt.*' => ['nullable', 'string', 'max:300'],
            'body.*' => ['nullable', 'string', 'max:100000'],
            'takeaways.*' => ['nullable', 'string', 'max:5000'],
            'article_category_id' => ['nullable', 'integer', Rule::exists(ArticleCategory::class, 'id')],
            'image_id' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            'author' => ['nullable', 'string', 'max:120'],
            'reading_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
            'status' => ['required', Rule::in(Article::STATUSES)],
            'published_at' => ['nullable', 'date'],
            'is_pick' => ['boolean'],
            'product_ids' => ['nullable', 'array', 'max:8'],
            'product_ids.*' => ['integer', Rule::exists(Product::class, 'id')],
            'seo_title.*' => ['nullable', 'string', 'max:70'],
            'seo_description.*' => ['nullable', 'string', 'max:160'],
        ]);

        DB::transaction(function () use ($article, $data, $request) {
            $article->fill([
                'title' => array_filter($data['title']),
                'excerpt' => array_filter($data['excerpt'] ?? []),
                'body' => array_filter($data['body'] ?? []),
                'takeaways' => array_filter($data['takeaways'] ?? []),
                'article_category_id' => $data['article_category_id'] ?? null,
                'image_id' => $data['image_id'] ?? null,
                'author' => $data['author'] ?? null,
                'reading_minutes' => $data['reading_minutes'] ?? null,
                'status' => $data['status'],
                'published_at' => filled($data['published_at'] ?? null) ? \Illuminate\Support\Carbon::parse($data['published_at'], config('store.display_timezone'))->utc() : ($data['status'] === 'published' ? now() : null),
                'is_pick' => $request->boolean('is_pick'),
                'seo_title' => array_filter($data['seo_title'] ?? []),
                'seo_description' => array_filter($data['seo_description'] ?? []),
            ]);
            $article->slug = ($data['slug'] ?? null) ?: ($article->exists ? $article->slug : Slug::unique(Article::class, $data['title']['en'], null, 'article'));
            $article->save();

            // One editor's pick at a time: the big story on the home page.
            if ($article->is_pick) {
                Article::query()->whereKeyNot($article->id)->where('is_pick', true)->update(['is_pick' => false]);
            }
            $article->products()->sync(collect($data['product_ids'] ?? [])->values()->mapWithKeys(fn ($id, $i) => [(int) $id => ['sort_order' => $i]])->all());
        });

        return $article;
    }
}
