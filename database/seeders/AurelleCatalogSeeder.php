<?php

namespace Database\Seeders;

use App\Actions\Catalog\SaveProduct;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Database\Seeder;

/**
 * The Aurelle demo products (database/seed-data/aurelle-catalog.json): 30 beauty products in
 * English and Arabic — brand, category, type, size, skin types, concerns, key ingredients,
 * benefits, how to use, prices (the design's dollars, converted in a dirham store), stock,
 * shades or sizes where the design has them, and sample reviews. The concerns are created here
 * too, since products link to them. Photos: `php artisan store:import-aurelle-images`.
 *
 * Never adds demo products to a store that already has products.
 */
class AurelleCatalogSeeder extends Seeder
{
    public function run(SaveProduct $save): void
    {
        $data = SeedData::load(AurelleSeeder::CATALOG);
        $this->concerns($data['concerns']);
        if (Product::withTrashed()->exists()) {
            if (! Product::withTrashed()->where('slug', 'midnight-renewal-serum')->exists()) {
                $this->command?->warn('Products already exist, so the Aurelle demo products were not added. For the demo on a new store: php artisan config:clear && php artisan migrate:fresh --seed --force');
            }

            return;
        }

        $categories = Category::query()->pluck('id', 'slug');
        $brands = Brand::query()->pluck('id', 'slug');
        $concerns = Concern::query()->pluck('id', 'slug');

        foreach ($data['products'] as $position => $item) {
            $option = $item['option'];
            $product = $save->handle([
                'name' => $item['name'],
                'slug' => $item['slug'],
                'status' => 'active',
                'is_featured' => (bool) $item['featured'],
                'labels' => $item['label'] ? [$item['label']] : [],
                'short_description' => $item['short'],
                'description' => $item['description'],
                'brand_id' => $brands[$item['brand']] ?? null,
                'category_ids' => array_values(array_filter([$categories[$item['category']] ?? null, $item['root'] !== $item['category'] ? ($categories[$item['root']] ?? null) : null])),
                'media_ids' => [],
                'size' => $item['size'],
                'product_type' => $item['type'],
                'skin_types' => $item['skin_types'],
                'key_ingredients' => $item['key_ingredients'],
                'benefits' => $item['benefits'],
                'how_to_use' => $item['how_to_use'],
                'concern_ids' => array_values(array_filter(array_map(fn ($s) => $concerns[$s] ?? null, $item['concerns']))),
                'options' => $option ? [['key' => $option['key'], 'name' => $option['name'], 'values' => $option['values']]] : [],
                'variants' => array_map(fn ($v) => [
                    'sku' => $v['sku'],
                    'option_keys' => $v['option'] ? [$v['option']] : [],
                    'price' => AurelleSeeder::fromUsd($v['price']),
                    'compare_at_price' => $v['compare_at_price'] ? AurelleSeeder::fromUsd($v['compare_at_price']) : null,
                    'track_inventory' => true,
                    'allow_backorder' => false,
                    'is_active' => true,
                    'stock_quantity' => $v['stock'],
                ], $item['variants']),
            ]);

            // The design's NEW products are the recent ones (they lead "New arrivals").
            $product->forceFill(['published_at' => $item['new'] ? now()->subMinutes($position) : now()->subDays(90)->subMinutes($position)])->saveQuietly();
            $this->reviews($product, (float) $item['rating'], $data['review_names'], $data['review_texts'], $position);
        }
    }

    /** The six concerns (Products → Concerns), added when missing. */
    private function concerns(array $rows): void
    {
        foreach ($rows as $i => $c) {
            Concern::query()->firstOrCreate(['slug' => $c['slug']], ['name' => $c['name'], 'description' => $c['description'], 'ingredients' => $c['ingredients'], 'icon' => $c['icon'], 'sort_order' => $i, 'is_active' => true]);
        }
    }

    /** 12–15 sample reviews for any product (php artisan store:demo-reviews). */
    public static function sampleReviews(Product $product): void
    {
        $data = SeedData::load(AurelleSeeder::CATALOG);
        (new self)->reviews($product, 4.4 + ((int) $product->id % 5) / 10, $data['review_names'], $data['review_texts'], (int) $product->id);
    }

    /** Mostly 4 and 5 stars, landing on the design's score. */
    private function reviews(Product $product, float $rating, array $names, array $texts, int $seed): void
    {
        $count = 12 + ($seed % 4);
        $fives = (int) round(($rating - 4) * $count);
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $at = now()->subDays(6 + $i * 7)->subMinutes($seed + $i);
            $rows[] = [
                'product_id' => $product->id, 'user_id' => null, 'name' => $names[($seed + $i) % count($names)],
                'rating' => $i < $fives ? 5 : 4, 'title' => null, 'body' => $texts[($seed + $i) % count($texts)],
                'status' => 'approved', 'verified_purchase' => true, 'locale' => 'en', 'created_at' => $at, 'updated_at' => $at,
            ];
        }
        ProductReview::query()->insert($rows);
        ProductReview::refreshProductRating($product->id);
    }
}
