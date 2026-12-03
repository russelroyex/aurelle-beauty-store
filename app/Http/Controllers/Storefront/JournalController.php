<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\Catalog\StorefrontCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The journal (Content → Journal): the list with its category filter, and one article. */
class JournalController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(view()->exists('storefront.journal.index'), 404);   // only themes that have this page
        $categories = ArticleCategory::query()->whereHas('articles', fn ($q) => $q->published())->orderBy('sort_order')->orderBy('id')->get();
        $chosen = $categories->firstWhere('slug', (string) $request->query('category'));

        $articles = Article::query()->published()->with(['category', 'image'])
            ->when($chosen, fn ($q) => $q->where('article_category_id', $chosen->id))
            ->paginate(12)->withQueryString();

        return view('storefront.journal.index', ['articles' => $articles, 'categories' => $categories, 'chosen' => $chosen]);
    }

    public function show(string $slug, StorefrontCatalog $catalog): View
    {
        abort_unless(view()->exists('storefront.journal.show'), 404);   // only themes that have this page
        $article = Article::query()->published()->where('slug', $slug)->with(['category', 'image'])->firstOrFail();

        // Only products customers can buy now.
        $products = $catalog->products()->whereIn('products.id', $article->products()->pluck('products.id'))
            ->with(['brandRecord', 'media', 'variants'])->get()
            ->sortBy(fn ($p) => $article->products()->pluck('products.id')->search($p->id))->values();

        return view('storefront.journal.show', [
            'article' => $article,
            'products' => $products,
            'more' => Article::query()->published()->whereKeyNot($article->id)->with(['category', 'image'])->limit(3)->get(),
        ]);
    }
}
