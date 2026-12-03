<?php

namespace App\Support\Themes;

use App\Models\Product;
use App\Models\ProductReview;
use App\Services\Catalog\StorefrontCatalog;
use App\Support\RichText;
use Illuminate\Support\Collection;

/**
 * The Aurelle product page's parts, from the product (Products → edit): gallery, skin types,
 * the reassurance row (Online Store → Preferences → trust badges, "Title | detail" per line),
 * the accordion (description, key ingredients, benefits, how to use, specifications),
 * "Frequently bought together", the rating spread and the reviews.
 */
class AurelleProduct
{
    /** @return list<array{bg: string, big: string}> */
    public static function gallery(Product $product): array
    {
        return $product->media->values()->map(fn ($m) => ['bg' => AurelleCards::bg($m, 'small'), 'big' => AurelleCards::bg($m, 'large'), 'alt' => $m->alt ?? $product->name])->all()
            ?: [['bg' => AurelleCards::bg(null), 'big' => AurelleCards::bg(null), 'alt' => $product->name]];
    }

    /** Every skin type, ticked or struck through. */
    public static function skins(Product $product): array
    {
        $mine = (array) $product->skin_types;

        return array_map(fn ($s) => ['label' => __('aurelle.skin.'.$s), 'ok' => in_array($s, $mine, true)], Product::SKIN_TYPES);
    }

    /** The three reassurances under the buttons: the product's own, else the store's. */
    public static function trust(Product $product): array
    {
        $text = (string) ($product->getTranslation('trust_badges', app()->getLocale(), false) ?: settings()->trans('theme.trust_badges'));
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $text))));

        return array_map(fn ($l) => Aurelle::pair($l), array_slice($lines, 0, 3));
    }

    /** Accordion parts that have text: [key, title, html]. */
    public static function accordion(Product $product): array
    {
        $parts = [
            ['desc', __('aurelle.product_detail.description'), (string) $product->description],
            ['ing', __('aurelle.product_detail.key_ingredients'), (string) $product->key_ingredients],
            ['ben', __('aurelle.product_detail.benefits'), (string) $product->benefits],
            ['how', __('aurelle.product_detail.how_to_use'), (string) $product->how_to_use],
        ];
        $specs = collect((array) $product->specifications)->map(fn ($row) => '<li><strong>'.e($row['label'][app()->getLocale()] ?? $row['label']['en'] ?? '').' —</strong> '.e($row['value'][app()->getLocale()] ?? $row['value']['en'] ?? '').'</li>')->implode('');
        $basics = collect([
            [__('aurelle.product_detail.size'), $product->size],
            [__('aurelle.product_detail.type'), $product->product_type],
            [__('aurelle.product_detail.brand'), $product->brandRecord?->name],
            [__('aurelle.product_detail.origin'), $product->brandRecord?->origin],
        ])->filter(fn ($r) => filled($r[1]))->map(fn ($r) => '<li><strong>'.e($r[0]).' —</strong> '.e($r[1]).'</li>')->implode('');
        $parts[] = ['spec', __('aurelle.product_detail.specifications'), $basics || $specs ? '<ul>'.$basics.$specs.'</ul>' : ''];
        // Delivery & returns: the product's own text, else the store's (Settings → Product page).
        $parts[] = ['ship', __('aurelle.product_detail.delivery_returns'), (string) ($product->delivery_returns ?: settings()->trans('product_page.delivery_returns'))];

        return array_values(array_filter($parts, fn ($p) => trim(strip_tags($p[2])) !== ''));
    }

    /** This product plus two in-stock products from other categories, all single-choice. */
    public static function together(Product $product): array
    {
        $variant = AurelleCards::variant($product);
        if (! $variant?->isPurchasable() || $product->variants->where('is_active', true)->count() > 1) {
            return [];
        }
        $cats = $product->categories->pluck('id');
        $others = app(StorefrontCatalog::class)->products()->with('brandRecord')->whereKeyNot($product->id)
            ->whereDoesntHave('categories', fn ($q) => $q->whereIn('categories.id', $cats))
            ->orderByDesc('rating_count')->limit(8)->get()
            ->filter(fn ($p) => $p->variants->where('is_active', true)->count() === 1 && AurelleCards::variant($p)?->isPurchasable())->take(2);

        return collect([$product])->concat($others)->map(fn ($p) => AurelleCards::card($p) + ['minor' => AurelleCards::variant($p)->price->minor])->values()->all();
    }

    /** Share of reviews at each star, 5 → 1, as whole percentages. */
    public static function spread(Product $product): array
    {
        $counts = ProductReview::query()->approved()->where('product_id', $product->id)->selectRaw('rating, count(*) as n')->groupBy('rating')->pluck('n', 'rating');
        $total = max(1, $counts->sum());

        return array_map(fn ($s) => ['s' => $s, 'w' => round(($counts[$s] ?? 0) / $total * 100).'%'], [5, 4, 3, 2, 1]);
    }

    public static function reviews(Product $product, int $limit = 6): Collection
    {
        return $product->reviews()->approved()->with('photos')->latest()->latest('id')->limit($limit)->get();
    }

    /** The product's description as plain text for the summary under the price. */
    public static function summary(Product $product): string
    {
        return RichText::text((string) ($product->short_description ?: $product->description));
    }
}
