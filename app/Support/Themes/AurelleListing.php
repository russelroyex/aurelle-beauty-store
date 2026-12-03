<?php

namespace App\Support\Themes;

use App\Models\Category;
use App\Models\Concern;
use App\Models\Product;
use App\Services\Currency\CurrencyService;
use App\Support\Money;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * The Aurelle shop sidebar and chips (the design's Shop screen) from a listing's facets and the
 * filters in the address: every option is a link that adds or removes itself, so filtering
 * works without the theme script and each filtered page has its own address.
 */
class AurelleListing
{
    /** Pill colours, on and off (the design's pill()). */
    public static function pill(bool $on): string
    {
        return 'border:1px solid '.($on ? '#222634' : '#CDD7E6').';background:'.($on ? '#222634' : 'transparent').';color:'.($on ? '#F5F8FC' : '#222634');
    }

    /** The current address with a query value changed (null removes it); the page number always resets. */
    public static function url(array $change): string
    {
        $query = Arr::except(request()->query(), ['page']);
        foreach ($change as $key => $value) {
            if ($value === null || $value === [] || $value === '') {
                unset($query[$key]);
            } else {
                $query[$key] = $value;
            }
        }

        return url()->current().($query ? '?'.http_build_query($query) : '');
    }

    /** A list value in the address with one item switched on or off. */
    public static function toggle(string $key, string|int $value): string
    {
        $list = array_map('strval', (array) request()->query($key, []));
        $list = in_array((string) $value, $list, true) ? array_values(array_diff($list, [(string) $value])) : [...$list, (string) $value];

        return self::url([$key => $list]);
    }

    /** Category options: top-level categories (or a category's own sub-categories), each with its count. */
    public static function categories(array $facets, ?Category $category, Collection $subcategories): array
    {
        $chosen = array_map('intval', (array) request()->query('cat', []));
        $list = $category ? $subcategories : Category::query()->active()->whereNull('parent_id')->orderBy('sort_order')->get();
        $options = [['label' => $category ? __('aurelle.shop.all_in', ['name' => $category->name]) : __('aurelle.shop.all_beauty'), 'count' => $facets['total'], 'on' => $chosen === [], 'url' => self::url(['cat' => null])]];
        foreach ($list as $c) {
            $count = $facets['categories'][$c->id] ?? 0;
            if ($count > 0) {
                $options[] = ['label' => $c->name, 'count' => $count, 'on' => in_array($c->id, $chosen, true), 'url' => self::url(['cat' => [$c->id]])];
            }
        }

        return $options;
    }

    public static function brands(array $facets, Collection $brands): array
    {
        $chosen = array_map('intval', (array) request()->query('brand', []));

        return $brands->map(fn ($b) => ['label' => $b->name, 'on' => in_array($b->id, $chosen, true), 'url' => self::toggle('brand', $b->id)])->all();
    }

    public static function skins(array $facets): array
    {
        $chosen = (array) request()->query('skin', []);

        return collect(Product::SKIN_TYPES)->filter(fn ($s) => ($facets['skins'][$s] ?? 0) > 0)
            ->map(fn ($s) => ['label' => __('aurelle.skin.'.$s), 'on' => in_array($s, $chosen, true), 'url' => self::toggle('skin', $s)])->values()->all();
    }

    public static function concerns(array $facets): array
    {
        $chosen = (array) request()->query('concern', []);

        return Concern::query()->active()->get()->filter(fn ($c) => ($facets['concerns'][$c->slug] ?? 0) > 0)
            ->map(fn ($c) => ['label' => $c->name, 'on' => in_array($c->slug, $chosen, true), 'url' => self::toggle('concern', $c->slug)])->values()->all();
    }

    public static function ratings(): array
    {
        $chosen = (string) request()->query('rating', '');

        return collect([['4.7', '★★★★★'], ['4.5', '★★★★☆'], ['', '']])->map(fn ($r) => [
            'stars' => $r[1], 'label' => $r[0] === '' ? __('aurelle.shop.any_rating') : __('aurelle.shop.rating_up', ['rating' => $r[0]]),
            'on' => $chosen === $r[0], 'url' => self::url(['rating' => $r[0] === '' ? null : $r[0]]),
        ])->all();
    }

    /**
     * The price slider, in the visitor's currency: from the cheapest to the dearest product of the
     * whole catalogue, in steps of 5.
     *
     * @return array{min: int, max: int, value: int, minStr: string, maxStr: string, valueStr: string, pattern: string}
     */
    public static function price(): array
    {
        $currencies = app(CurrencyService::class);
        $base = config('store.base_currency');
        $range = \Illuminate\Support\Facades\Cache::remember('aurelle.price_range', 600, fn () => [
            (string) (\App\Models\ProductVariant::query()->where('is_active', true)->min('price') ?? '0'),
            (string) (\App\Models\ProductVariant::query()->where('is_active', true)->max('price') ?? '0'),
        ]);
        $to = fn (string $amount) => $currencies->convert(Money::of($amount, $base));
        $min = (int) (floor($to($range[0])->minor / 100 / 5) * 5);
        $max = max($min + 5, (int) (ceil($to($range[1])->minor / 100 / 5) * 5));
        $value = is_numeric(request()->query('max')) ? max($min, min($max, (int) request()->query('max'))) : $max;
        $show = fn (int $v) => $currencies->format(Money::of((string) $v, $currencies->current()->code));

        // "$#" / "# د.إ": the script puts the slider's value where the # is while it moves.
        $pattern = str_replace(number_format(1234, 2), '#', $show(1234));

        return ['min' => $min, 'max' => $max, 'value' => $value, 'minStr' => $show($min), 'maxStr' => $show($max), 'valueStr' => $show($value), 'pattern' => $pattern];
    }

    /** Chips for the filters in use, each removing itself. */
    public static function chips(Collection $brands): array
    {
        $chips = [];
        foreach ((array) request()->query('cat', []) as $id) {
            if ($c = Category::query()->find((int) $id)) {
                $chips[] = ['label' => $c->name, 'url' => self::toggle('cat', $c->id)];
            }
        }
        foreach ($brands as $b) {
            if (in_array((string) $b->id, array_map('strval', (array) request()->query('brand', [])), true)) {
                $chips[] = ['label' => $b->name, 'url' => self::toggle('brand', $b->id)];
            }
        }
        foreach (array_intersect((array) request()->query('skin', []), Product::SKIN_TYPES) as $s) {
            $chips[] = ['label' => __('aurelle.skin.'.$s), 'url' => self::toggle('skin', $s)];
        }
        foreach (Concern::query()->whereIn('slug', (array) request()->query('concern', []))->get() as $c) {
            $chips[] = ['label' => $c->name, 'url' => self::toggle('concern', $c->slug)];
        }
        if (is_numeric(request()->query('max'))) {
            $chips[] = ['label' => __('aurelle.shop.up_to', ['price' => self::price()['valueStr']]), 'url' => self::url(['max' => null])];
        }
        if (request()->query('rating')) {
            $chips[] = ['label' => __('aurelle.shop.rating_up', ['rating' => request()->query('rating')]), 'url' => self::url(['rating' => null])];
        }
        if (request()->boolean('in_stock')) {
            $chips[] = ['label' => __('aurelle.sidebar.in_stock_only'), 'url' => self::url(['in_stock' => null])];
        }
        if (request()->boolean('sale')) {
            $chips[] = ['label' => __('aurelle.shop.on_sale'), 'url' => self::url(['sale' => null])];
        }

        return $chips;
    }

    /** The address with no filters (sort and search words kept). */
    public static function clearUrl(): string
    {
        $keep = Arr::only(request()->query(), ['sort', 'q']);

        return url()->current().($keep ? '?'.http_build_query($keep) : '');
    }
}
