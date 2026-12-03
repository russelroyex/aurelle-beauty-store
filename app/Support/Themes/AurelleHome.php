<?php

namespace App\Support\Themes;

use App\Models\Article;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Combo;
use App\Models\Concern;
use App\Models\Discount;
use App\Models\Product;
use App\Services\Catalog\StorefrontCatalog;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data for the Aurelle homepage sections (resources/themes/aurelle/views/storefront/home).
 *   - hero slides: Content → Banners, placement "Hero" (eyebrow = tag, title, button, link,
 *     picture; text = "sub-title | badge small | badge big | from-price")
 *   - promo banners by sort order: 1 flash-sale tile, 2 combo tile, 3–5 the offer cards
 *     (text = "description | big | small 1 | small 2 | code"), 6 the luxe collection
 *   - categories, products, combos, concerns, brands and journal articles from their screens
 *   - the countdown, welcome code and extra pictures: Online Store → Theme content
 * The wording around them is the theme's text (Online Store → Theme content → Texts).
 */
class AurelleHome
{
    /** Hero slide backgrounds, in turn (the design's three). */
    public const SLIDE_BGS = ['linear-gradient(120deg,#FBE5DD 0%,#F6E3EC 60%,#EEF3FA 100%)', 'linear-gradient(120deg,#E3ECF8 0%,#EAF0F8 55%,#F3E8F0 100%)', 'linear-gradient(120deg,#F0E6F2 0%,#F6E3EC 55%,#FBEDE7 100%)'];

    /** Category tiles: [background, accent], in turn. */
    public const TILES = [['linear-gradient(150deg,#FBE5DD,#F6E3EC)', '#B5606F'], ['linear-gradient(150deg,#F3E8F0,#EEE6F6)', '#9A5C9E'], ['linear-gradient(150deg,#F4EADF,#FBEDE7)', '#8A6B44'], ['linear-gradient(150deg,#E6F1EC,#EEF3FA)', '#4C8A70'], ['linear-gradient(150deg,#E3ECF8,#EEF3FA)', '#4D6BB0'], ['linear-gradient(150deg,#EEF3FA,#F6E3EC)', '#B5606F']];

    private ?Collection $promos = null;

    public function __construct(private StorefrontCatalog $catalog) {}

    private function products(): Builder
    {
        return $this->catalog->products()->with('brandRecord');
    }

    /** @return list<array<string, mixed>> */
    public function slides(): array
    {
        return Banner::query()->live()->where('placement', 'hero')->with('image')->orderBy('sort_order')->orderBy('id')->get()
            ->values()->map(function (Banner $b, int $i) {
                [$sub, $badgeTop, $badge, $from] = array_pad(array_map('trim', explode('|', (string) $b->text, 4)), 4, '');

                return [
                    'tag' => $b->eyebrow, 'h' => $b->title, 'sub' => $sub, 'cta' => $b->button_label ?: __('aurelle.home_hero.shop_now'),
                    'url' => $b->href() ?: store_route('shop'), 'img' => Aurelle::bg($b->image, 'large'),
                    'badgeTop' => $badgeTop, 'badge' => $badge, 'bg' => self::SLIDE_BGS[$i % 3],
                    'fromStr' => is_numeric($from) ? price(Money::of($from, config('store.base_currency'))) : '',
                ];
            })->all();
    }

    /** The first hero slide's picture as a full URL, for link previews (og:image). */
    public function shareImage(): ?string
    {
        return Banner::query()->live()->where('placement', 'hero')->with('image')->orderBy('sort_order')->orderBy('id')->first()?->image?->absoluteUrl('large');
    }

    /** A promo banner by its place (sort order), or null. */
    public function promo(int $position): ?Banner
    {
        $this->promos ??= Banner::query()->live()->where('placement', 'promo')->with('image')->orderBy('sort_order')->orderBy('id')->get();

        return $this->promos->firstWhere('sort_order', $position);
    }

    /** An offer card (promo 3–5): the banner and its text split into its parts. */
    public function offer(int $position): ?array
    {
        $b = $this->promo($position);
        if (! $b) {
            return null;
        }
        $parts = array_map('trim', explode('|', (string) $b->text)) + ['', '', '', '', ''];

        return ['b' => $b, 'desc' => $parts[0], 'big' => $parts[1], 'small1' => $parts[2], 'small2' => $parts[3], 'code' => $parts[4],
            'url' => $b->href() ?: store_route('shop'), 'img' => $b->image ? Aurelle::bg($b->image, 'medium') : null];
    }

    /** When the flash sale countdown ends: the Theme content date, else the end of this week. */
    public function saleEnds(): Carbon
    {
        $set = AurelleOptions::get('flash_sale_ends');
        $end = $set ? Carbon::parse($set) : null;

        return $end && $end->isFuture() ? $end : now()->endOfWeek();
    }

    /** @return list<array{k: string, v: string, label: string}> */
    public function countdown(): array
    {
        $t = max(0, now()->diffInSeconds($this->saleEnds(), false));
        $v = ['d' => intdiv($t, 86400), 'h' => intdiv($t % 86400, 3600), 'm' => intdiv($t % 3600, 60), 's' => $t % 60];

        return array_map(fn ($k) => ['k' => $k, 'v' => str_pad((string) (int) $v[$k], 2, '0', STR_PAD_LEFT), 'label' => __('aurelle.countdown.'.$k)], array_keys($v));
    }

    /** Top-level categories (up to six) for the bento tiles. */
    public function categories(): Collection
    {
        return Category::query()->active()->whereNull('parent_id')->with('image')->orderBy('sort_order')->limit(6)->get();
    }

    /** @return list<array<string, mixed>> */
    public function tiles(): array
    {
        $counts = \Illuminate\Support\Facades\Cache::remember('home.category_counts', 600, fn () => Category::query()->active()->whereNull('parent_id')->get()
            ->mapWithKeys(fn ($c) => [$c->id => $this->catalog->inCategory($this->catalog->products(), $c)->count()])->all());

        return $this->categories()->values()->map(fn (Category $c, int $k) => [
            'label' => $c->name, 'tag' => \App\Support\RichText::text((string) $c->description), 'k' => $k,
            'bg' => self::TILES[$k % 6][0], 'accent' => self::TILES[$k % 6][1], 'icon' => 'cat_'.($k % 6),
            'img' => Aurelle::bg($c->image, 'medium'), 'url' => store_route('collections.show', ['slug' => $c->slug]),
            'count' => trans_choice('aurelle.home_categories.products', $counts[$c->id] ?? 0, ['count' => number_format($counts[$c->id] ?? 0)]),
            'rot' => ['-6deg', '5deg', '-5deg', '6deg', '-4deg', '5deg'][$k % 6],
        ])->all();
    }

    /** Three products on sale for the flash-sale cards, with how much of the stock has gone. */
    public function saleMinis(): array
    {
        return $this->catalog->onSale($this->products())->orderByDesc('rating_count')->limit(3)->get()->values()
            ->map(function (Product $p, int $i) {
                $card = AurelleCards::card($p);
                $variant = AurelleCards::variant($p);
                $left = $variant?->availableQuantity();
                // Claimed: share of this month's sales against what is left; without stock tracking a steady figure.
                $sold = (int) \App\Models\OrderItem::query()->whereIn('product_variant_id', $p->variants->pluck('id'))->where('created_at', '>=', now()->subDays(30))->sum('quantity');
                $pct = $left !== null && ($sold + $left) > 0 ? (int) round($sold / ($sold + $left) * 100) : [78, 64, 52][$i];
                $pct = max(5, min(98, $pct));

                return $card + ['delay' => $i * 120, 'soldPct' => $pct.'%', 'soldTxt' => __('aurelle.home_flash_sale.claimed', ['pct' => $pct])];
            })->all();
    }

    /** Best sellers (most units sold, then most reviewed), with each product's category ids for the tabs. */
    public function bestSellers(): array
    {
        $sold = \App\Models\OrderItem::query()->selectRaw('sum(order_items.quantity)')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->whereColumn('product_variants.product_id', 'products.id');

        return $this->products()->with('categories:id,parent_id')->addSelect(['products.*', 'units_sold' => $sold])
            ->orderByDesc('units_sold')->orderByDesc('rating_count')->limit(12)->get()
            ->map(fn (Product $p) => AurelleCards::card($p) + ['cats' => $this->rootsOf($p)])->all();
    }

    /** Tabs over the best sellers: "All" plus the first three categories that have one. */
    public function bestTabs(array $items): array
    {
        $tabs = [['id' => 'all', 'label' => __('aurelle.home_best_sellers.all'), 'icon' => 'grid']];
        foreach ($this->categories()->values() as $k => $c) {
            if (count($tabs) < 4 && collect($items)->contains(fn ($i) => in_array($c->id, $i['cats'], true))) {
                $tabs[] = ['id' => (string) $c->id, 'label' => $c->name, 'icon' => 'cat_'.($k % 6)];
            }
        }

        return $tabs;
    }

    /** The top-level categories a product sits in. */
    private function rootsOf(Product $p): array
    {
        return $p->categories->map(fn ($c) => $c->parent_id ? $this->rootId($c->parent_id) : $c->id)->unique()->values()->all();
    }

    private function rootId(int $id): int
    {
        static $parents = null;
        $parents ??= Category::query()->pluck('parent_id', 'id')->all();
        while (! empty($parents[$id])) {
            $id = (int) $parents[$id];
        }

        return $id;
    }

    public function newArrivals(): array
    {
        return $this->products()->latest('published_at')->limit(10)->get()->map(fn ($p) => AurelleCards::card($p))->all();
    }

    /** Live combos that can be bought, as the design's combo cards. */
    public function combos(int $limit = 8): array
    {
        return Combo::query()->live()->with(['image', 'category', 'items.product' => fn ($q) => $q->with(['media', 'variants'])])->get()
            ->filter(fn (Combo $c) => $c->isAvailable())->take($limit)->values()
            ->map(fn (Combo $c) => self::comboCard($c))->all();
    }

    public static function comboCard(Combo $c): array
    {
        $pics = $c->items->map(fn ($i) => $i->product?->media->first())->filter()->values();

        return [
            'id' => $c->id, 'name' => $c->name, 'tag' => $c->tagline ?: $c->category?->name, 'desc' => \App\Support\RichText::text((string) $c->description),
            'img0' => Aurelle::bg($c->image ?? $pics->get(0), 'large'), 'img1' => Aurelle::bg($pics->get(1) ?? $pics->get(0), 'small'), 'img2' => Aurelle::bg($pics->get(2) ?? $pics->get(0), 'small'),
            'count' => $c->items->sum('quantity'), 'savePct' => $c->savingPercent().'%', 'save' => $c->savingPercent(),
            'priceStr' => price($c->price), 'sumStr' => price($c->separatePrice()), 'saveStr' => price($c->savingAmount()),
            'items' => $c->items->map(fn ($i) => ['name' => $i->product?->name, 'qty' => $i->quantity])->all(),
            'add' => \Illuminate\Support\Facades\Route::has('combos.add') ? store_route('combos.add', ['combo' => $c->id]) : null,
            'category' => $c->category_id,
        ];
    }

    public function comboCount(): int
    {
        return Combo::query()->live()->count();
    }

    /** Active concerns with their picture and two products each. */
    public function concerns(): array
    {
        return Concern::query()->active()->with(['image', 'products' => fn ($q) => $q->active()->with(['media', 'brandRecord', 'variants' => fn ($v) => $v->where('is_active', true)])])->limit(6)->get()
            ->values()->map(fn (Concern $c, int $i) => [
                'n' => $c->name, 'd' => $c->description, 'icon' => 'concern_'.($c->icon ?: Concern::ICONS[$i % 6]), 'bg' => Aurelle::bg($c->image, 'large'),
                'no' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT), 'ingredients' => $c->ingredientList(),
                'url' => store_route('shop', ['concern' => $c->slug]),
                'products' => $c->products->filter(fn ($p) => $p->variants->isNotEmpty())->take(2)->map(fn ($p) => AurelleCards::card($p))->values()->all(),
            ])->all();
    }

    /** Brands with a logo, for the moving rows and the feature panel. */
    public function brands(): Collection
    {
        return Brand::query()->where('is_active', true)->with('image')->orderBy('position')->orderBy('id')->get()
            ->filter(fn (Brand $b) => $b->logoUrl())->values();
    }

    public function journal(): Collection
    {
        return Article::query()->published()->with(['image', 'category'])->orderByDesc('is_pick')->latest('published_at')->limit(5)->get();
    }

    /** The welcome discount shown by the newsletter (Theme content), when it is still active. */
    public function welcome(): ?Discount
    {
        $code = AurelleOptions::get('welcome_code');

        return $code ? Discount::query()->where('code', $code)->where('is_active', true)->first() : null;
    }

    /** Three favourites with the welcome code's price, when the code takes a percentage off. */
    public function memberPicks(?Discount $welcome): array
    {
        $pct = $welcome && $welcome->type === 'percentage' ? (float) $welcome->value : 0;

        return $this->products()->where('is_featured', true)->orderByDesc('rating_average')->limit(3)->get()->values()
            ->map(function (Product $p, int $k) use ($pct) {
                $card = AurelleCards::card($p);
                $price = AurelleCards::variant($p)?->price;

                return $card + ['delay' => $k * 110, 'memberStr' => $price && $pct > 0 ? price($price->percentage((string) (100 - $pct))) : $card['priceStr'], 'pct' => (int) $pct];
            })->all();
    }
}
