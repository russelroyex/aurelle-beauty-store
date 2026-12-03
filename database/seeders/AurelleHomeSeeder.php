<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Combo;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\Settings\SettingsService;
use App\Support\Money;
use Illuminate\Database\Seeder;

/**
 * The Aurelle homepage and journal, from the design (database/seed-data/aurelle-content.json):
 * hero slides, promo and mega-menu banners (Content → Banners), the combo packages, the journal
 * articles, the GLOW10 and SCENT20 codes, the K-Beauty "buy 2, get 1 free" deal and the
 * newsletter's welcome code. Pictures: `php artisan store:import-aurelle-images`.
 *
 * Written once (a later run keeps admin changes); Demo data → Import adds only what is missing.
 */
class AurelleHomeSeeder extends Seeder
{
    public function run(SettingsService $settings): void
    {
        $this->combos();
        $this->journal();
        if ($settings->get('aurelle.home_seeded')) {
            return;
        }
        $this->banners();
        $this->codes($settings);
        $this->deals();
        $settings->setMany('aurelle', ['home_seeded' => true]);
    }

    /** Settings → Demo data → Import: banners (into a store without any), combos, journal, codes. */
    public function importContent(): void
    {
        if (! Banner::query()->exists()) {
            $this->banners();
        }
        $this->combos();
        $this->journal();
        $this->codes(app(SettingsService::class));
        $this->deals();
    }

    /** {free} in banner texts: the store's free-delivery amount. */
    private function fill(array $text): array
    {
        $free = AurelleSeeder::amount((string) (settings()->get('shipping.free_threshold') ?: AurelleSeeder::fromUsd('75')));

        $out = [];
        foreach ($text as $locale => $value) {
            $out[$locale] = str_replace('{free}', $free[$locale] ?? $free['en'], (string) $value);
        }

        return $out;
    }

    private function banners(): void
    {
        $data = SeedData::load(AurelleSeeder::CONTENT);
        foreach ($data['hero'] as $i => $b) {
            Banner::query()->create(['placement' => 'hero', 'eyebrow' => $b['eyebrow'], 'title' => $b['title'], 'text' => $this->fill($b['text']), 'button_label' => $b['button'], 'url' => $b['url'], 'is_active' => true, 'sort_order' => $i]);
        }
        // Their sort order is their place: 1 flash-sale tile, 2 combo tile, 3–5 offers, 6 luxe.
        foreach ($data['promo'] as $i => $b) {
            Banner::query()->create(['placement' => 'promo', 'eyebrow' => array_filter($b['eyebrow']) ?: null, 'title' => $this->fill($b['title']), 'text' => array_filter($this->fill($b['text'])) ?: null,
                'button_label' => array_filter($b['button']) ?: null, 'url' => $b['url'], 'is_active' => true, 'sort_order' => $i + 1]);
        }
        // Mega menu pictures: sort order = the header item's place.
        foreach ($data['mega'] as $b) {
            Banner::query()->create(['placement' => 'mega', 'title' => $b['title'], 'url' => $b['url'], 'is_active' => true, 'sort_order' => $b['position']]);
        }
    }

    /** The design's seven combo packages, priced at the design's saving off the products bought one by one. */
    private function combos(): void
    {
        $data = SeedData::load(AurelleSeeder::CATALOG);
        $ids = collect($data['products'])->pluck('slug', 'id');
        foreach ($data['combos'] as $i => $c) {
            if (Combo::query()->where('slug', $c['slug'])->exists()) {
                continue;
            }
            $products = Product::query()->whereIn('slug', array_map(fn ($id) => $ids[$id], $c['products']))->with('variants')->get()->keyBy('slug');
            if ($products->count() < count($c['products'])) {
                continue;   // the demo products are not all there
            }
            $sum = Money::zero(config('store.base_currency'));
            foreach ($products as $p) {
                $sum = $sum->add($p->variants->sortBy(fn ($v) => $v->price->minor)->first()->price);
            }
            $price = Money::ofMinor((int) (round($sum->minor * (100 - $c['save']) / 100 / 100) * 100), $sum->currency);
            $combo = Combo::query()->create(['name' => $c['name'], 'slug' => $c['slug'], 'tagline' => $c['tagline'], 'description' => $c['description'], 'price' => $price,
                'category_id' => Category::query()->where('slug', $c['category'])->value('id'), 'is_active' => true, 'sort_order' => $i]);
            foreach ($c['products'] as $k => $id) {
                $combo->items()->create(['product_id' => $products[$ids[$id]]->id, 'quantity' => 1, 'sort_order' => $k]);
            }
        }
    }

    private function journal(): void
    {
        $data = SeedData::load(AurelleSeeder::CONTENT);
        $cats = [];
        foreach ($data['article_categories'] as $i => $c) {
            $cats[$c['slug']] = ArticleCategory::query()->firstOrCreate(['slug' => $c['slug']], ['name' => $c['name'], 'sort_order' => $i])->id;
        }
        $productIds = collect(SeedData::load(AurelleSeeder::CATALOG)['products'])->pluck('slug', 'id');
        foreach ($data['articles'] as $i => $a) {
            if (Article::query()->where('slug', $a['slug'])->exists()) {
                continue;
            }
            $article = Article::query()->create(['slug' => $a['slug'], 'title' => $a['title'], 'excerpt' => $a['excerpt'], 'body' => $a['body'], 'takeaways' => $a['takeaways'],
                'article_category_id' => $cats[$a['category']] ?? null, 'author' => 'Aurelle Edit Team', 'reading_minutes' => $a['minutes'], 'is_pick' => $a['pick'],
                'status' => 'published', 'published_at' => now()->subDays(3 + $i * 6)]);
            $article->products()->sync(Product::query()->whereIn('slug', array_map(fn ($id) => $productIds[$id], $a['products']))->pluck('id'));
        }
    }

    /** GLOW10 (the newsletter's welcome code, once per customer) and SCENT20. */
    private function codes(SettingsService $settings): void
    {
        foreach (SeedData::load(AurelleSeeder::CONTENT)['discounts'] as $d) {
            Discount::query()->firstOrCreate(['code' => $d['code']], ['type' => $d['type'], 'value' => $d['value'], 'usage_limit_per_customer' => $d['per_customer'], 'is_active' => true]);
        }
        if (! $settings->get('aurelle.welcome_code')) {
            $settings->setMany('aurelle', ['welcome_code' => 'GLOW10']);
        }
    }

    /** "Buy 2, get 1 free" on the K-Beauty house's products (Marketing → Deals). */
    private function deals(): void
    {
        foreach (SeedData::load(AurelleSeeder::CONTENT)['deals'] as $d) {
            if (Promotion::query()->where('name->en', $d['name']['en'])->exists()) {
                continue;
            }
            $brand = Brand::query()->where('slug', $d['brand'])->value('id');
            $ids = Product::query()->where('brand_id', $brand)->pluck('id')->all();
            if ($ids) {
                Promotion::query()->create(['name' => $d['name'], 'buy_quantity' => $d['buy'], 'get_quantity' => $d['get'], 'get_percent' => $d['percent'], 'applies_to' => 'products', 'product_ids' => $ids, 'is_active' => true]);
            }
        }
    }
}
