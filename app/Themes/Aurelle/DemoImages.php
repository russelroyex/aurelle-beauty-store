<?php

namespace App\Themes\Aurelle;

use App\Models\Article;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Media;
use App\Models\Page;
use App\Models\Product;
use App\Services\Media\MediaService;
use App\Services\Settings\SettingsService;
use Database\Seeders\AurelleSeeder;
use Database\Seeders\SeedData;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The Aurelle design's photos (hosted on Unsplash): which ones the demo shop uses, storing them
 * in the media library, and putting them on the products, categories, brands, concerns, banners
 * (hero, promo, mega menu), journal articles, the About page and the design's own pictures
 * (flash sale, luxe, newsletter, listing, sign-in, order tracking, 404).
 *
 * Used by `php artisan store:import-aurelle-images` (all at once) and by Settings → Demo data →
 * Import (a few photos per step). Downloads are kept in storage/app/private/aurelle-images, so a
 * second import needs no internet.
 *
 * Every picture stored here is named "aurelle-…", which is how Settings → Demo data → Remove
 * knows a demo picture from the owner's own uploads.
 */
class DemoImages
{
    public const PREFIX = 'aurelle-';

    /** The design's own pictures (settings group "aurelle"): key => [width, height]. */
    public const SETTINGS = [
        'flash_sale_image_id' => [900, 900], 'luxe_image_2_id' => [800, 1000], 'luxe_image_3_id' => [800, 1000],
        'newsletter_image_id' => [700, 840], 'listing_image_id' => [1800, 500], 'auth_image_id' => [800, 1100],
        'track_image_id' => [1800, 600], 'not_found_image_id' => [1200, 900],
    ];

    /** Banner sizes by placement. */
    private const BANNERS = ['hero' => [1100, 1100], 'promo' => [1000, 900], 'mega' => [600, 700]];

    public function __construct(private MediaService $media, private SettingsService $settings) {}

    /**
     * Every photo the demo shop uses, once per size: [photo, width, height, name, alt, targets].
     * A target is [type, key, position]: type product|category|brand|concern|banner|article|page|setting.
     *
     * @param  list<string>  $items  catalogue and/or content
     * @return list<array{0: string, 1: int, 2: int, 3: string, 4: string, 5: list<array>}>
     */
    public function jobs(array $items = ['catalogue', 'content']): array
    {
        $jobs = [];
        $add = function (?string $photo, int $w, int $h, string $name, string $alt, array $target) use (&$jobs) {
            if (! $photo) {
                return;
            }
            $key = "{$photo}@{$w}x{$h}";
            $jobs[$key] ??= [$photo, $w, $h, self::PREFIX.$name, $alt, []];
            $jobs[$key][5][] = $target;
        };

        if (in_array('catalogue', $items, true)) {
            $catalog = SeedData::load(AurelleSeeder::CATALOG);
            foreach ($catalog['products'] as $item) {
                foreach ($item['photos'] as $i => $photo) {
                    $add($photo, 1100, 1100, $item['slug'].'-'.($i + 1).'.jpg', $item['name']['en'], ['product', $item['slug'], $i]);
                }
            }
            foreach ($catalog['categories'] as $c) {
                $add($c['photo'] ?? null, 600, 600, 'category-'.$c['slug'].'.jpg', $c['name']['en'], ['category', $c['slug'], 0]);
            }
            foreach ($catalog['brands'] as $b) {
                $add($b['photo'] ?? null, 1000, 700, 'brand-'.$b['slug'].'.jpg', $b['name'], ['brand', $b['slug'], 0]);
            }
            foreach ($catalog['concerns'] as $c) {
                $add($c['photo'] ?? null, 900, 900, 'concern-'.$c['slug'].'.jpg', $c['name']['en'], ['concern', $c['slug'], 0]);
            }
        }

        if (in_array('content', $items, true)) {
            $content = SeedData::load(AurelleSeeder::CONTENT);
            foreach (self::BANNERS as $placement => [$w, $h]) {
                foreach ($content[$placement] as $i => $b) {
                    $add($b['photo'] ?? null, $w, $h, "{$placement}-".($i + 1).'.jpg', 'Aurelle', ['banner', $placement, $i]);
                }
            }
            foreach ($content['articles'] as $a) {
                $add($a['photo'] ?? null, 1200, 800, 'journal-'.$a['slug'].'.jpg', $a['title']['en'], ['article', $a['slug'], 0]);
            }
            foreach ($content['about_photos'] as $i => $photo) {
                $add($photo, 1000, 1200, 'about-'.($i + 1).'.jpg', 'Aurelle', ['page', 'about', $i]);
            }
            foreach (self::SETTINGS as $key => [$w, $h]) {
                $add($content['pictures'][$key] ?? null, $w, $h, str_replace('_', '-', preg_replace('/_image|_id$/', '', $key)).'.jpg', 'Aurelle', ['setting', $key, 0]);
            }
        }

        return array_values($jobs);
    }

    /** The jobs whose pictures are still missing somewhere (the command skips the rest). */
    public function needed(array $items = ['catalogue', 'content']): array
    {
        return array_values(array_filter($this->jobs($items), fn ($job) => collect($job[5])->contains(fn ($t) => $this->missing($t))));
    }

    /**
     * Store one photo in the media library, unless it is there already. Returns the media id, or
     * null when it could not be downloaded (the reason goes to $error).
     */
    public function store(array $job, ?string &$error = null): ?int
    {
        [$photo, $w, $h, $name, $alt] = $job;
        if ($id = Media::query()->where('original_name', $name)->value('id')) {
            return (int) $id;
        }

        $url = ImportImages::url($photo, $w, $h);
        $cached = (ImportImages::$cacheDir ?? storage_path('app/private/aurelle-images')).'/'.md5($url);
        $tmp = tempnam(sys_get_temp_dir(), 'img');
        try {
            if (is_file($cached) && filesize($cached) >= 1000) {
                $body = (string) file_get_contents($cached);
            } else {
                $response = Http::timeout(30)->retry(2, 1000, throw: false)->get($url);
                if (! $response->successful() || strlen($body = $response->body()) < 1000) {
                    throw new \RuntimeException($response->successful() ? 'empty file' : 'HTTP '.$response->status());
                }
                @mkdir(dirname($cached), 0775, true);
                @file_put_contents($cached, $body);
            }
            file_put_contents($tmp, $body);

            return $this->media->storeFromPath($tmp, $name, ['en' => $alt])->id;
        } catch (Throwable $e) {
            $error = $e->getMessage();

            return null;
        } finally {
            @unlink($tmp);
        }
    }

    /** Put the stored photos where they belong; only places that have no picture yet are filled. */
    public function attach(array $items = ['catalogue', 'content']): void
    {
        $ids = Media::query()->where('original_name', 'like', self::PREFIX.'%')->pluck('id', 'original_name');
        $grouped = ['product' => [], 'page' => []];

        foreach ($this->jobs($items) as [, , , $name, , $targets]) {
            if (! $id = $ids[$name] ?? null) {
                continue;
            }
            foreach ($targets as [$type, $key, $position]) {
                if (isset($grouped[$type])) {
                    $grouped[$type][$key][$position] = $id;
                } elseif ($this->missing([$type, $key, $position])) {
                    $this->fill([$type, $key, $position], $id);
                }
            }
        }

        foreach ($grouped['product'] as $slug => $media) {
            $product = Product::query()->where('slug', $slug)->with('media')->first();
            if ($product && $product->media->isEmpty()) {
                ksort($media);
                $product->media()->sync(collect(array_values(array_unique($media)))->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]])->all());
            }
        }
        foreach ($grouped['page'] as $slug => $media) {
            $page = Page::query()->where('slug', $slug)->first();
            if ($page && empty($page->image_ids)) {
                ksort($media);
                $page->forceFill(['image_ids' => array_values($media)])->save();
            }
        }
    }

    /** @return list<string> LIKE patterns for every demo picture ("_" matches any one character; harmless here) */
    public function names(): array
    {
        return [self::PREFIX.'%'];
    }

    /** Pictures the design's own settings show (kept while the store's content is kept). */
    public function settingIds(): array
    {
        return collect(array_keys(self::SETTINGS))->map(fn ($key) => (int) $this->settings->get('aurelle.'.$key))->filter()->values()->all();
    }

    private function missing(array $target): bool
    {
        [$type, $key, $position] = $target;

        return match ($type) {
            'product' => Product::query()->where('slug', $key)->doesntHave('media')->exists(),
            'banner' => ($banner = $this->banner($key, $position)) !== null && ! $banner->image_id,
            'setting' => ! ($id = $this->settings->get('aurelle.'.$key)) || ! Media::query()->whereKey($id)->exists(),
            'page' => ($page = Page::query()->where('slug', $key)->first()) !== null && empty($page->image_ids),
            default => ($model = $this->model($type)) !== null && $model::query()->where('slug', $key)->whereNull('image_id')->exists(),
        };
    }

    private function fill(array $target, int $id): void
    {
        [$type, $key, $position] = $target;
        match ($type) {
            'banner' => $this->banner($key, $position)?->forceFill(['image_id' => $id])->save(),
            'setting' => $this->settings->setMany('aurelle', [$key => $id]),
            default => ($model = $this->model($type)) ? $model::query()->where('slug', $key)->first()?->forceFill(['image_id' => $id])->save() : null,
        };
    }

    /** @return class-string|null the model behind a target type that has one picture (image_id) */
    private function model(string $type): ?string
    {
        return ['category' => Category::class, 'brand' => Brand::class, 'concern' => Concern::class, 'article' => Article::class][$type] ?? null;
    }

    /** Hero slides and mega-menu pictures in order (two per menu item); promo banners by their place (sort order 1–6). */
    private function banner(string $placement, int $i): ?Banner
    {
        $banners = Banner::query()->where('placement', $placement)->orderBy('sort_order')->orderBy('id')->get()->values();

        return $placement === 'promo' ? $banners->firstWhere('sort_order', $i + 1) : ($banners[$i] ?? null);
    }
}
