<?php

namespace App\Support\Themes;

use App\Services\Cart\CartLine;
use App\Services\Cart\CartSummary;
use App\Support\Money;

/** The bag drawer and bag page values: lines in the design's shape and the free-delivery bar. */
class AurelleBag
{
    /** @return list<array<string, mixed>> */
    public static function lines(CartSummary $summary): array
    {
        return array_map(function (CartLine $l) {
            $image = $l->variant->image ?? $l->product->media->first();
            $variantTitle = $l->variant->title();

            return [
                'id' => $l->item->id,
                'url' => store_route('products.show', ['slug' => $l->product->slug]),
                'bg' => AurelleCards::bg($image, 'thumb'),
                'brand' => $l->product->brandRecord?->name ?? $l->product->brand,
                'name' => $l->product->name,
                'size' => $variantTitle !== '' ? $variantTitle : (string) $l->product->getTranslation('size', app()->getLocale(), true),
                'qty' => $l->item->quantity,
                'max' => $l->available,
                'lineStr' => price($l->lineTotal),
                'origStr' => $l->variant->isOnSale() ? price($l->variant->compare_at_price->multiply($l->item->quantity)) : '',
                'update' => store_route('cart.update', ['item' => $l->item->id]),
                'remove' => store_route('cart.remove', ['item' => $l->item->id]),
                'wishProduct' => $l->product->id,
            ];
        }, $summary->lines);
    }

    /**
     * The free-delivery bar: the amount still needed and how full the bar is. The threshold is
     * Settings → Shipping → "Free delivery over" (or the "rest of the world" row of the
     * flat-rate table). Null when the store has no free-delivery amount.
     *
     * @return array{msg: string, pct: int}|null
     */
    public static function freeDelivery(CartSummary $summary): ?array
    {
        $threshold = settings()->bool('shipping.free_enabled') ? settings()->get('shipping.free_threshold') : null;
        if (blank($threshold)) {
            $row = collect((array) settings()->get('shipping.country_rates', []))->firstWhere('country', '*');
            $threshold = $row['free_over'] ?? null;
        }
        if (blank($threshold)) {
            return null;
        }
        $limit = Money::of((string) $threshold, $summary->subtotal->currency);
        $have = $summary->discountedSubtotal();
        if ($summary->isEmpty()) {
            return ['msg' => __('aurelle.sidebar.free_add_items'), 'pct' => 0];
        }
        if (! $limit->isGreaterThan($have)) {
            return ['msg' => __('aurelle.sidebar.free_unlocked'), 'pct' => 100];
        }

        return [
            'msg' => __('aurelle.sidebar.free_away', ['amount' => price($limit->subtract($have))]),
            'pct' => $limit->minor > 0 ? (int) min(100, round($have->minor / $limit->minor * 100)) : 0,
        ];
    }

    /** Glow points this bag would earn a signed-in customer (null when rewards are off or for guests). */
    public static function earns(CartSummary $summary): ?int
    {
        $rewards = app(\App\Services\Rewards\RewardsService::class);
        $user = auth('web')->user();
        if (! $rewards->enabled() || ! $user || $summary->isEmpty()) {
            return null;
        }
        $rate = (float) ($rewards->standing($user)['tier']['rate'] ?? 1) * (float) $rewards->setting('per_unit');

        return (int) floor(max(0, (float) $summary->discountedSubtotal()->toDecimal()) * $rate);
    }

    /** Payment methods switched on (Settings → Payments), for the marks under the button. */
    public static function methods(): array
    {
        return array_keys(app(\App\Services\Payments\PaymentManager::class)->available());
    }

    /** "4 interest-free payments of …" when Tabby is on, in the shopper's currency. */
    public static function tabbyQuarter(CartSummary $summary): ?string
    {
        if (! in_array('tabby', self::methods(), true) || $summary->isEmpty()) {
            return null;
        }
        $total = $summary->discountedSubtotal();

        return price(Money::ofMinor(intdiv($total->minor + 3, 4), $total->currency));
    }
}
