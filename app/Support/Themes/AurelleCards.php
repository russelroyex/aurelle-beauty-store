<?php

namespace App\Support\Themes;

use App\Models\Media;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Wishlist\WishlistService;

/**
 * The Aurelle design's product card values (its script's deco()), from a real product:
 * two photos, the badge and its colours, prices and the saving, stars, the wishlist heart.
 * Products need brandRecord, media and variants loaded.
 */
class AurelleCards
{
    /** Badge colours by label, as the design paints them: [background, text]. */
    public const BADGES = ['best_seller' => ['#222634', '#F5F8FC'], 'new' => ['#F5F8FC', '#222634'], 'sale' => ['#D98C9A', '#222634'], 'hot' => ['#222634', '#F5F8FC'], 'limited' => ['#F5F8FC', '#222634']];

    /** A picture as the design's background-image value, or a soft gradient when there is none. */
    public static function bg(?Media $media, string $size = 'medium'): string
    {
        $url = $media?->url($size);

        return $url ? 'url('.$url.')' : 'linear-gradient(160deg,#F6E3EC,#E6EEF8)';
    }

    /** The variant a card adds to the bag: the cheapest one that can be bought, else the first. */
    public static function variant(Product $product): ?ProductVariant
    {
        $active = $product->variants->where('is_active', true);

        return $active->filter(fn (ProductVariant $v) => $v->isPurchasable())->sortBy(fn ($v) => $v->price->minor)->first() ?? $active->first();
    }

    /** @return array<string, mixed> the card's values */
    public static function card(Product $product): array
    {
        $variant = self::variant($product);
        $price = $variant?->price;
        $orig = $variant && $variant->isOnSale() ? $variant->compare_at_price : null;
        $labels = $product->labelList();
        $badgeKey = $labels[0]['key'] ?? ($orig ? 'sale' : null);
        $colors = self::BADGES[$badgeKey] ?? ['transparent', '#222634'];
        $rating = (float) ($product->rating_average ?? 0);
        $wished = in_array($product->id, self::wishIds(), true);
        $media = $product->media->values();

        return [
            'id' => $product->id,
            'url' => store_route('products.show', ['slug' => $product->slug]),
            'quick' => \Illuminate\Support\Facades\Route::has('products.quick') ? store_route('products.quick', ['slug' => $product->slug]) : null,
            'brand' => $product->brandRecord?->name ?? $product->brand,
            'name' => $product->name,
            'type' => (string) $product->getTranslation('product_type', app()->getLocale(), true),
            'size' => (string) $product->getTranslation('size', app()->getLocale(), true),
            'bg' => self::bg($media->get(0)),
            'bg2' => self::bg($media->get(1) ?? $media->get(0)),
            'priceStr' => $price ? price($price) : '',
            'origStr' => $orig ? price($orig) : '',
            'hasOrig' => (bool) $orig,
            'off' => $orig && $orig->minor > 0 ? '-'.round((1 - $price->minor / $orig->minor) * 100).'%' : '',
            'rating' => $rating > 0 ? number_format($rating, 1) : '',
            'reviewsStr' => number_format((int) $product->rating_count),
            'stars' => self::stars($rating),
            'hasBadge' => $badgeKey !== null,
            'badge' => $labels[0]['text'] ?? ($orig ? __('store.labels.sale') : ''),
            'badgeBg' => $colors[0],
            'badgeFg' => $colors[1],
            'wished' => $wished,
            'heartFill' => $wished ? '#D98C9A' : 'none',
            'heartStroke' => $wished ? '#D98C9A' : '#222634',
            'variantId' => $variant?->id,
            'canBuy' => (bool) $variant?->isPurchasable(),
            'hasOptions' => $product->variants->where('is_active', true)->count() > 1,
            'desc' => \App\Support\RichText::text((string) ($product->short_description ?: $product->description)),
        ];
    }

    /** "★★★★☆" for 4.2, as the design writes it. */
    public static function stars(float $rating): string
    {
        $full = (int) round($rating);

        return mb_substr('★★★★★', 0, $full).mb_substr('☆☆☆☆☆', 0, 5 - $full);
    }

    /** @return list<int> the visitor's wishlist (WishlistService reads it once per request) */
    public static function wishIds(): array
    {
        return array_map('intval', app(WishlistService::class)->ids());
    }
}
