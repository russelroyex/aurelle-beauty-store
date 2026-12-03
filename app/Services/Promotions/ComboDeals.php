<?php

namespace App\Services\Promotions;

use App\Models\Combo;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * Combo packages in the bag. "Add combo to bag" only adds the products; while a whole set is
 * in the bag, the bag gives the difference between the products' prices and the combo price.
 * Units used by a combo do not also get a "buy X get Y" deal (PromotionService runs this first).
 */
class ComboDeals
{
    private ?Collection $live = null;

    public function live(): Collection
    {
        return $this->live ??= Combo::query()->live()->with('items')->get()->filter(fn (Combo $c) => $c->items->isNotEmpty());
    }

    /**
     * @param  list<array{key: mixed, product_id: int, quantity: int, unit: Money}>  $lines
     * @param  array<string|int, int>  $used  line key => units already given a deal (updated)
     * @return array{total: Money, applied: list<array{name: array, amount: Money}>}
     */
    public function apply(array $lines, string $currency, array &$used): array
    {
        $total = Money::zero($currency);
        $applied = [];

        foreach ($this->live() as $combo) {
            $amount = Money::zero($currency);
            while ($set = $this->takeSet($combo, $lines, $used)) {
                $paid = Money::zero($currency);
                foreach ($set as $unit) {
                    $paid = $paid->add($unit['unit']);
                }
                if (! $paid->isGreaterThan($combo->price)) {
                    break;   // no saving: the set is cheaper bought separately
                }
                foreach ($set as $unit) {
                    $used[$unit['key']] = ($used[$unit['key']] ?? 0) + 1;
                }
                $amount = $amount->add($paid->subtract($combo->price));
            }

            if (! $amount->isZero()) {
                $total = $total->add($amount);
                $applied[] = ['name' => [
                    'en' => __('store.combos.deal_name', ['name' => $combo->getTranslation('name', 'en', true)], 'en'),
                    'ar' => __('store.combos.deal_name', ['name' => $combo->getTranslation('name', 'ar', true)], 'ar'),
                ], 'amount' => $amount];
            }
        }

        return ['total' => $total, 'applied' => $applied];
    }

    /** One complete set from the units not used yet, or null when the bag no longer holds one. */
    private function takeSet(Combo $combo, array $lines, array $used): ?array
    {
        $set = [];
        foreach ($combo->items as $item) {
            $needed = $item->quantity;
            foreach ($lines as $line) {
                if ($line['product_id'] !== $item->product_id) {
                    continue;
                }
                $free = $line['quantity'] - ($used[$line['key']] ?? 0) - count(array_filter($set, fn ($u) => $u['key'] === $line['key']));
                for (; $free > 0 && $needed > 0; $free--, $needed--) {
                    $set[] = ['key' => $line['key'], 'unit' => $line['unit']];
                }
            }
            if ($needed > 0) {
                return null;
            }
        }

        return $set;
    }
}
