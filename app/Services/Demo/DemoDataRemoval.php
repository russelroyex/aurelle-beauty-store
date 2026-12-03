<?php

namespace App\Services\Demo;

use App\Models\Media;
use App\Services\Media\MediaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Settings → Demo data → "Remove the demo data": what each group holds, how many rows it has now,
 * and removing one group.
 *
 * Each group lists its tables parents last; the foreign keys' own delete rules (docs/database.md)
 * then take care of the rest — a product takes its variants, options, pictures links, reviews and
 * stock history with it; an order its items, payments, refunds, returns and shipments. Nothing
 * here touches admins, settings, currencies, taxes, shipping, email texts or wording.
 */
class DemoDataRemoval
{
    /** Group => tables emptied, in this order. "pictures" is handled on its own (files too). */
    public const GROUPS = [
        'products' => ['inventory_movements', 'stock_alerts', 'cart_items', 'wishlist_items', 'product_reviews', 'combo_items', 'combos', 'concern_product', 'products', 'concerns', 'categories', 'brands', 'labels'],
        'pictures' => [],
        'orders' => ['discount_usages', 'orders', 'order_drafts', 'custom_order_requests'],
        'customers' => ['product_reviews', 'reward_points', 'subscribers', 'email_opt_outs', 'stock_alerts', 'carts', 'password_reset_tokens', 'users'],
        'marketing' => ['discounts', 'promotions'],
        'journal' => ['article_product', 'articles', 'article_categories'],
        'statistics' => ['funnel_counts', 'search_misses', 'traffic_visits', 'traffic_bot_counts', 'audit_logs'],
        'content' => ['menu_items', 'menus', 'banners', 'pages'],
    ];

    /** Ticked when the page opens: everything but the store's layout (pages, banners, menus). */
    public const DEFAULT = ['products', 'pictures', 'orders', 'customers', 'marketing', 'journal', 'statistics'];

    public function __construct(private MediaService $media) {}

    /**
     * The groups this store has: one whose tables are all missing (a design without a journal)
     * is left off the page and the command. Pictures are always offered.
     *
     * @return list<string>
     */
    public static function available(): array
    {
        return array_values(array_filter(array_keys(self::GROUPS), fn (string $group) => self::GROUPS[$group] === []
            || collect(self::GROUPS[$group])->contains(fn (string $table) => Schema::hasTable($table))));
    }

    /** DEFAULT, without the groups this store does not have. @return list<string> */
    public static function defaults(): array
    {
        return array_values(array_intersect(self::DEFAULT, self::available()));
    }

    /** @return array<string, int> group => rows (pictures: files) that would go now */
    public function counts(): array
    {
        $count = fn (string $table) => Schema::hasTable($table) ? DB::table($table)->count() : 0;

        return [
            'products' => $count('products'),
            'categories' => $count('categories'),
            'pictures' => $this->pictures(self::DEFAULT, DemoDataRun::source()?->pictureNames() ?? [])->count(),
            'orders' => $count('orders'),
            'customers' => $count('users'),
            'reviews' => $count('product_reviews'),
            'marketing' => $count('discounts') + $count('promotions'),
            'journal' => $count('articles'),
            'statistics' => $count('traffic_visits') + $count('funnel_counts') + $count('search_misses'),
            'pages' => $count('pages'),
            'banners' => $count('banners'),
            'menus' => $count('menus'),
        ];
    }

    /** Empty one group's tables. @return int rows removed (pictures: none — see removePictures()) */
    public function remove(string $group): int
    {
        $removed = 0;

        foreach (self::GROUPS[$group] ?? [] as $table) {
            if (Schema::hasTable($table)) {
                // Only date- or group-bound tables are listed above; whole tables go on purpose.
                $removed += DB::table($table)->delete();
            }
        }

        return $removed;
    }

    /**
     * Up to $limit demo pictures, with their files, that nothing being kept still shows.
     *
     * @param  list<string>  $removing  the other groups being removed in this run
     * @param  list<string>  $names  how the theme's demo pictures are named (DemoSource::pictureNames())
     * @return int how many were removed; 0 when none are left
     */
    public function removePictures(array $removing, int $limit, array $names): int
    {
        $removed = 0;

        foreach ($this->pictures($removing, $names)->limit($limit)->get() as $media) {
            $this->media->delete($media);
            $removed++;
        }

        return $removed;
    }

    /**
     * Demo pictures not shown by anything that stays: a page, banner, category, article or product
     * (or brand or concern) that is kept keeps its pictures.
     *
     * Only the theme's own demo pictures ($names): a picture the owner uploaded is never removed.
     *
     * @param  list<string>  $removing
     * @param  list<string>  $names
     */
    public function pictures(array $removing, array $names): \Illuminate\Database\Eloquent\Builder
    {
        if ($names === []) {
            return Media::query()->whereKey([]);
        }

        $kept = collect();
        $keeps = fn (string $group) => ! in_array($group, $removing, true);

        if ($keeps('content')) {
            $kept = $kept->merge($this->ids('banners', 'image_id'))->merge($this->jsonIds('pages'));
            // The design's own pictures a theme keeps in its settings (newsletter, sign-in, …).
            $source = DemoDataRun::source();
            if ($source && method_exists($source, 'keptPictureIds')) {
                $kept = $kept->merge($source->keptPictureIds());
            }
        }
        if ($keeps('journal')) {
            $kept = $kept->merge($this->ids('articles', 'image_id'));
        }
        if ($keeps('products')) {
            $kept = $kept->merge($this->ids('media_product', 'media_id'))->merge($this->ids('product_variants', 'media_id'))->merge($this->ids('categories', 'image_id'))->merge($this->ids('combos', 'image_id'))
                ->merge($this->ids('brands', 'image_id'))->merge($this->ids('concerns', 'image_id'));
        }
        if ($keeps('customers') && $keeps('products')) {
            $kept = $kept->merge($this->ids('media_product_review', 'media_id'));
        }

        return Media::query()
            ->where(fn ($q) => collect($names)->each(fn ($name) => $q->orWhere('original_name', 'like', $name)))
            ->whereNotIn('id', $kept->filter()->unique()->values()->all())
            ->orderBy('id');
    }

    /** @return \Illuminate\Support\Collection<int, int> */
    private function ids(string $table, string $column): \Illuminate\Support\Collection
    {
        return Schema::hasTable($table) ? DB::table($table)->whereNotNull($column)->pluck($column)->map(fn ($id) => (int) $id) : collect();
    }

    /** @return \Illuminate\Support\Collection<int, int> the ids in a table's image_ids lists */
    private function jsonIds(string $table): \Illuminate\Support\Collection
    {
        return ! Schema::hasTable($table)
            ? collect()
            : DB::table($table)->whereNotNull('image_ids')->pluck('image_ids')
                ->flatMap(fn ($json) => (array) json_decode((string) $json, true))
                ->map(fn ($id) => (int) $id);
    }
}
