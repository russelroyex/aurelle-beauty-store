<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Menu;
use App\Services\Currency\CurrencyService;
use App\Services\Navigation\MenuRepository;
use App\Services\Settings\SettingsService;
use Illuminate\Database\Seeder;

/**
 * The Aurelle store (theme resources/themes/aurelle), from the design in beauty_product_html:
 * store details, currencies, categories, brands and menus, in English and Arabic. Then the
 * products (AurelleCatalogSeeder), the homepage content (AurelleHomeSeeder) and the pages
 * (AurellePagesSeeder). Demo data: database/seed-data/aurelle-*.json.
 *
 * Runs from DatabaseSeeder when STORE_THEME=aurelle. Safe to run again: categories and brands
 * are matched by their address (slug), and store details and menus are written only the first
 * time, so later changes made in the admin are kept. Photos: `php artisan store:import-aurelle-images`.
 */
class AurelleSeeder extends Seeder
{
    public const CATALOG = 'aurelle-catalog';

    public const CONTENT = 'aurelle-content';

    /** Dirhams per dollar (the fixed peg), for the second currency and an AED-based store. */
    public const AED_PER_USD = '3.6725';

    public function run(SettingsService $settings): void
    {
        $firstRun = ! $settings->get('aurelle.seeded');
        if ($firstRun) {
            $this->storeDetails($settings);
        }
        $this->currency();
        $this->categories();
        $this->brands();
        $this->call(AurelleCatalogSeeder::class);
        if ($firstRun) {
            $this->menus();
        }
        $this->call(AurelleHomeSeeder::class);
        $this->call(AurellePagesSeeder::class);
        if ($firstRun) {
            $settings->setMany('aurelle', ['seeded' => true]);
        }
    }

    /** Settings → Demo data → Import: categories (into a store without any) and missing brands. */
    public function importCategories(): void
    {
        if (! Category::query()->exists()) {
            $this->categories();
        }
        $this->brands();
    }

    /** Settings → Demo data → Import: menus the store no longer has, homepage content, pages. */
    public function importContent(): void
    {
        $missing = array_diff_key(SeedData::load(self::CONTENT)['menus'], Menu::query()->pluck('id', 'handle')->all());
        if ($missing !== []) {
            $this->menus(array_keys($missing));
        }
        app(AurelleHomeSeeder::class)->importContent();
        app()->call([app(AurellePagesSeeder::class), 'run']);
    }

    private function storeDetails(SettingsService $settings): void
    {
        $disk = \Illuminate\Support\Facades\Storage::disk(config('store.uploads.disk'));
        foreach (['logo' => 'aurelle-logo.png', 'logo_white' => 'aurelle-logo-white.png'] as $key => $file) {
            $source = public_path('themes/aurelle/images/'.$file);
            if (! $settings->get('general.'.$key) && is_file($source)) {
                $disk->put('branding/'.$file, (string) file_get_contents($source));
                $settings->setMany('general', [$key => 'branding/'.$file]);
            }
        }
        $free = self::amount(self::fromUsd('75'));
        $settings->setMany('general', [
            'store_name' => ['en' => 'Aurelle', 'ar' => 'Aurelle'],
            'tagline' => [
                'en' => 'An international beauty atelier curating skincare, makeup and fragrance from independent houses — shipped to 60+ countries.',
                'ar' => 'أتيليه جمال عالمي يختار العناية بالبشرة والمكياج والعطور من دور مستقلة — ويشحنها إلى أكثر من 60 دولة.',
            ],
            'meta_title' => ['en' => 'Aurelle — Skincare, Makeup & Fragrance from Independent Houses', 'ar' => 'Aurelle — العناية بالبشرة والمكياج والعطور من دور مستقلة'],
            'meta_description' => [
                'en' => 'Shop serums, K-Beauty, makeup, haircare and rare fragrance at Aurelle. 100% authentic, cruelty-free, free delivery over '.$free['en'].'.',
                'ar' => 'تسوّقي السيرومات والجمال الكوري والمكياج والعناية بالشعر والعطور النادرة من Aurelle. أصلي 100% وخالٍ من القسوة، وتوصيل مجاني فوق '.$free['ar'].'.',
            ],
            'announcement_enabled' => true,
            'announcement_text' => [
                'en' => 'Complimentary shipping on orders over '.$free['en'].' | The Winter Ritual Edit — up to 25% off selected skincare | Shipping to 60+ countries | 100% authentic — sourced direct from the brands',
                'ar' => 'شحن مجاني للطلبات فوق '.$free['ar'].' | مختارات طقوس الشتاء — خصم حتى 25% على منتجات مختارة | نشحن إلى أكثر من 60 دولة | أصلي 100% — مباشرة من العلامات',
            ],
            'store_email' => 'care@aurelle.com',
            'store_phone' => '+44 20 4520 1180',
            'whatsapp' => '+44 7700 900500',
            'address' => ['en' => '22 Kensington Row, London W8 5NP', 'ar' => '22 كنسينغتون رو، لندن W8 5NP'],
            'instagram_url' => 'https://www.instagram.com/aurelle',
            'tiktok_url' => 'https://www.tiktok.com/@aurelle',
        ]);
        $settings->setMany('contact', ['pinterest_url' => 'https://www.pinterest.com/aurelle', 'youtube_url' => 'https://www.youtube.com/@aurelle']);

        // Delivery (Settings → Shipping): Standard, free over the threshold, and Express,
        // the same everywhere ("*" = rest of the world).
        $standard = self::fromUsd('6.00');
        $express = self::fromUsd('15.00');
        $settings->setMany('shipping', [
            'free_enabled' => true, 'free_threshold' => self::fromUsd('75.00'), 'flat_rate' => $standard,
            'flat_description' => ['en' => '4–8 business days', 'ar' => 'خلال 4–8 أيام عمل'],
            'country_rates' => [[
                'country' => '*', 'standard' => $standard, 'free_over' => self::fromUsd('75.00'), 'express' => $express,
                'standard_note' => ['en' => '4–8 business days', 'ar' => 'خلال 4–8 أيام عمل'], 'express_note' => ['en' => '2–4 business days', 'ar' => 'خلال 2–4 أيام عمل'],
                // Live quotes join in once Aramex or UPS is switched on and tested (Settings → Shipping).
                'carriers' => ['aramex', 'ups'],
            ]],
        ]);
        $settings->setMany('payments', ['cod_fee' => self::fromUsd('3.00')]);
        // An international store: checkout offers every country (Settings → Checkout narrows it).
        $settings->setMany('checkout', ['countries' => array_keys((array) config('countries'))]);

        // Product page reassurances ("Title | detail" per line) and its "Delivery & returns" part.
        $settings->setMany('theme', ['trust_badges' => [
            'en' => "Free delivery | Over {$free['en']}\n30-day returns | Unopened products\n100% authentic | Sourced direct",
            'ar' => "توصيل مجاني | فوق {$free['ar']}\nإرجاع خلال 30 يوماً | للمنتجات غير المفتوحة\nأصلي 100% | من العلامة مباشرة",
        ]]);
        $settings->setMany('product_page', ['delivery_returns' => [
            'en' => "<p>Free standard delivery over {$free['en']} — 4–8 business days, or 2–4 with Express. Unopened products can be returned within 30 days.</p>",
            'ar' => "<p>توصيل عادي مجاني فوق {$free['ar']} — خلال 4–8 أيام عمل، أو 2–4 أيام مع التوصيل السريع. يمكن إرجاع المنتجات غير المفتوحة خلال 30 يوماً.</p>",
        ]]);
    }

    /** USD is the base the design is priced in; AED stays on at the peg. Others start off (Settings → Currencies). */
    private function currency(): void
    {
        $base = self::base();
        // The shared seeder writes its example rates against dirhams: put them against the new
        // base (EUR 0.235 per dirham becomes ~0.86 per dollar). Only the first time the base moves.
        $was = Currency::query()->where('is_base', true)->first();
        $pivot = (float) Currency::query()->where('code', $base)->value('exchange_rate');
        if ($was && $was->code !== $base && $pivot > 0) {
            foreach (Currency::query()->whereNotIn('code', [$base, $was->code])->get() as $c) {
                $c->forceFill(['exchange_rate' => number_format((float) $c->exchange_rate / $pivot, 8, '.', ''), 'is_active' => false])->save();
            }
        }
        $names = ['AED' => [['en' => 'UAE Dirham', 'ar' => 'درهم إماراتي'], 'AED', 'د.إ'], 'USD' => [['en' => 'US Dollar', 'ar' => 'دولار أمريكي'], '$', 'دولار']];
        Currency::query()->where('code', '!=', $base)->update(['is_base' => false]);
        $row = Currency::query()->firstOrNew(['code' => $base]);
        $row->fill(['exchange_rate' => '1', 'is_active' => true, 'sort_order' => 0]);
        // The design writes dollars as "$48.00": the symbol, unless the admin already chose one.
        if (! $row->exists || in_array($row->symbol, [null, '', $base], true)) {
            $row->fill(['name' => $names[$base][0] ?? ['en' => $base], 'symbol' => $names[$base][1] ?? $base, 'symbol_ar' => $names[$base][2] ?? $base]);
        }
        $row->is_base = true;
        $row->save();

        $other = $base === 'USD' ? 'AED' : ($base === 'AED' ? 'USD' : null);
        if ($other) {
            $cur = Currency::query()->firstOrNew(['code' => $other]);
            $cur->fill(['name' => $names[$other][0], 'symbol' => $names[$other][1], 'symbol_ar' => $names[$other][2], 'is_active' => true, 'sort_order' => 1,
                'exchange_rate' => $other === 'AED' ? self::AED_PER_USD : number_format(1 / (float) self::AED_PER_USD, 6, '.', '')]);
            $cur->is_base = false;
            $cur->save();
        }
        app(CurrencyService::class)->flush();
    }

    public static function base(): string
    {
        return strtoupper((string) config('store.base_currency', 'USD'));
    }

    /** A design price in dollars, in the base currency ("48.00" → "176.28" in a dirham store). */
    public static function fromUsd(string $usd): string
    {
        return self::base() === 'AED' ? number_format(round((float) $usd * (float) self::AED_PER_USD, 2), 2, '.', '') : number_format((float) $usd, 2, '.', '');
    }

    /** ['en' => '$75', 'ar' => '75 دولار'] for a base-currency amount. */
    public static function amount(string $value): array
    {
        $n = rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
        $base = self::base();

        return ['en' => ($base === 'USD' ? '$' : $base.' ').$n, 'ar' => $n.' '.(['USD' => 'دولار', 'AED' => 'درهم'][$base] ?? $base)];
    }

    private function categories(): void
    {
        foreach (SeedData::load(self::CATALOG)['categories'] as $position => $cat) {
            $parent = Category::query()->firstOrCreate(['slug' => $cat['slug']], ['name' => $cat['name'], 'description' => $cat['description'], 'is_active' => true, 'sort_order' => $position]);
            foreach ($cat['children'] as $i => $child) {
                Category::query()->firstOrCreate(['slug' => $child['slug']], ['parent_id' => $parent->id, 'name' => $child['name'], 'is_active' => true, 'sort_order' => $i]);
            }
        }
    }

    /** Brands in the design's order. Logos: public/themes/aurelle/images/brands (the design's). */
    private function brands(): void
    {
        foreach (SeedData::load(self::CATALOG)['brands'] as $position => $b) {
            $logo = 'themes/aurelle/images/brands/'.$b['slug'].'.png';
            Brand::query()->firstOrCreate(['slug' => $b['slug']], [
                'name' => ['en' => $b['name'], 'ar' => $b['name']], 'origin' => $b['origin'], 'description' => $b['description'],
                'logo' => is_file(public_path($logo)) ? $logo : null, 'is_active' => true, 'position' => $position,
            ]);
        }
    }

    /** @param  list<string>|null  $only  just these menus (Demo data → Import) */
    private function menus(?array $only = null): void
    {
        foreach (SeedData::load(self::CONTENT)['menus'] as $handle => [$name, $items]) {
            if ($only !== null && ! in_array($handle, $only, true)) {
                continue;
            }
            $menu = Menu::query()->updateOrCreate(['handle' => $handle], ['name' => $name]);
            $menu->clearItems();
            $this->createItems($menu, $items);
        }
        app(MenuRepository::class)->flush();
    }

    private function createItems(Menu $menu, array $items, ?int $parentId = null): void
    {
        foreach ($items as $position => $item) {
            $created = $menu->items()->create(['parent_id' => $parentId, 'label' => $item[0], 'url' => $item[1], 'sort_order' => $position, 'is_active' => true]);
            if (! empty($item[2])) {
                $this->createItems($menu, $item[2], $created->id);
            }
        }
    }
}
