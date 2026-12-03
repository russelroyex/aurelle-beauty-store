<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Services\Discounts\DiscountService;
use App\Services\Promotions\PromotionService;
use App\Services\Rewards\RewardsService;
use App\Support\Money;

/**
 * Prices a bag: fresh prices and stock for every line, then the automatic deals (combo
 * packages, "buy X get Y"), then the discount code, then the Glow points the customer chose to
 * spend. Lines that can no longer be bought are removed and quantities above the stock are
 * lowered, each with a notice for the shopper.
 */
class CartPricing
{
    public function __construct(private DiscountService $discounts, private RewardsService $rewards) {}

    public function price(?Cart $cart): CartSummary
    {
        $currency = config('store.base_currency');

        if (! $cart) {
            return new CartSummary([], Money::zero($currency), 0);
        }

        [$lines, $subtotal, $notices] = $this->lines($cart, $currency);
        $count = array_sum(array_map(fn (CartLine $l) => $l->item->quantity, $lines));

        $deals = app(PromotionService::class)->apply(
            array_map(fn (CartLine $l) => ['key' => $l->item->id, 'product_id' => $l->product->id, 'quantity' => $l->item->quantity, 'unit' => $l->unitPrice], $lines),
            $currency,
        );
        $afterDeals = $subtotal->subtract($deals['total']);

        // A discount code that stopped working is removed with a notice.
        [$discount, $discountAmount] = [null, null];
        if ($cart->discount_code && $lines) {
            $discount = $this->discounts->find($cart->discount_code);

            if ($problem = $this->discounts->problem($discount, $afterDeals)) {
                $notices[] = __('store.discount.removed', ['code' => $cart->discount_code, 'reason' => $problem]);
                $cart->update(['discount_code' => null]);
                $discount = null;
            } else {
                $discountAmount = $this->discounts->itemsDiscount($discount, $afterDeals);
            }
        }

        // Glow points last, on what is left to pay for the items.
        [$points, $pointsAmount] = [0, null];
        if ($cart->points_to_use > 0 && $lines && $cart->user_id) {
            $left = $discountAmount ? $afterDeals->subtract($discountAmount) : $afterDeals;
            [$points, $pointsAmount] = $this->rewards->redeemable($cart->user_id, $left, $cart->points_to_use);
            $pointsAmount = $points > 0 ? $pointsAmount : null;
        }

        return new CartSummary($lines, $subtotal, $count, $notices, $discount, $discountAmount,
            $deals['total']->isZero() ? null : $deals['total'],
            array_map(fn ($a) => ['name' => $a['name'], 'amount' => $a['amount']], $deals['applied']),
            $points, $pointsAmount, (bool) $cart->gift_wrap, $cart->gift_note);
    }

    /** @return array{0: list<CartLine>, 1: Money, 2: list<string>} */
    private function lines(Cart $cart, string $currency): array
    {
        $items = $cart->items()->with(['variant.product.media', 'variant.product.brandRecord', 'variant.optionValues', 'variant.image'])->get();
        $lines = [];
        $notices = [];
        $subtotal = Money::zero($currency);

        foreach ($items as $item) {
            $variant = $item->variant;
            $name = $variant?->product?->name;

            if (! $variant || ! $variant->isPurchasable()) {
                $item->delete();
                $notices[] = __('store.cart.notice_removed', ['name' => $name ?? __('store.cart.an_item')]);

                continue;
            }

            $available = $variant->availableQuantity();

            if ($available === 0) {
                $item->delete();
                $notices[] = __('store.cart.notice_sold_out', ['name' => $name]);

                continue;
            }

            if ($available !== null && $item->quantity > $available) {
                $item->update(['quantity' => $available]);
                $notices[] = __('store.cart.notice_reduced', ['name' => $name, 'count' => $available]);
            }

            $lineTotal = $variant->price->multiply($item->quantity);
            $subtotal = $subtotal->add($lineTotal);
            $lines[] = new CartLine($item, $variant, $variant->product, $variant->price, $lineTotal, $available);
        }

        return [$lines, $subtotal, $notices];
    }
}
