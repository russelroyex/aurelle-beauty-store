<?php

namespace App\Themes\Aurelle;

use App\Services\Demo\DemoSource;
use App\Services\Media\ImageProcessor;
use Database\Seeders\AurelleCatalogSeeder;
use Database\Seeders\AurelleSeeder;
use Database\Seeders\SeedData;
use Illuminate\Support\Facades\Artisan;

/**
 * Settings → Demo data → Import for the Aurelle design (config/store.php → themes.aurelle.demo).
 *
 *   catalogue: categories and brands, the skin concerns, the 30 products with their reviews;
 *   content:   the menus the store no longer has, the homepage banners (hero, promo, mega menu),
 *              the combo packages, the journal, the GLOW10 and SCENT20 codes, the K-Beauty deal
 *              and the pages;
 *   photos:    for both, downloaded from Unsplash 5 at a time (kept in
 *              storage/app/private/aurelle-images, so a second import needs no internet),
 *              then put in place in one last step;
 *   history:   a year of sample orders (store:demo-history), only into a store without orders.
 *
 * It never changes the store's details, currencies, shipping or theme texts.
 */
class DemoData implements DemoSource
{
    private const PICTURES_PER_STEP = 5;

    public function __construct(private DemoImages $images) {}

    public function items(): array
    {
        return ['catalogue', 'content', 'history'];
    }

    public function steps(array $items): array
    {
        $steps = [];

        if (in_array('catalogue', $items, true)) {
            array_push($steps, 'categories', 'products');
        }
        if (in_array('content', $items, true)) {
            $steps[] = 'content';
        }
        if (ImageProcessor::isSupported() && $jobs = $this->images->jobs($this->photoItems($items))) {
            foreach (array_keys(array_chunk($jobs, self::PICTURES_PER_STEP)) as $chunk) {
                $steps[] = 'pictures:'.$chunk.':'.implode(',', $this->photoItems($items));
            }
            $steps[] = 'attach:'.implode(',', $this->photoItems($items));
        }
        if (in_array('history', $items, true)) {
            $steps[] = 'history';
        }

        return $steps;
    }

    public function run(string $step): string
    {
        [$name, $chunk, $items] = array_pad(explode(':', $step, 3), 3, '');

        switch ($name) {
            case 'categories':
                app(AurelleSeeder::class)->importCategories();

                return __('admin_demo.step.categories');
            case 'products':
                app()->call([app(AurelleCatalogSeeder::class), 'run']);

                return __('admin_demo.step.products');
            case 'content':
                app(AurelleSeeder::class)->importContent();

                return __('admin_demo.step.content');
            case 'pictures':
                $jobs = $this->images->jobs(explode(',', $items));
                foreach (array_chunk($jobs, self::PICTURES_PER_STEP)[(int) $chunk] ?? [] as $job) {
                    // A photo that cannot be downloaded is skipped; the rest still go in.
                    $this->images->store($job);
                }

                return __('admin_demo.step.pictures', ['done' => min(count($jobs), ((int) $chunk + 1) * self::PICTURES_PER_STEP), 'total' => count($jobs)]);
            case 'attach':
                $this->images->attach(explode(',', $chunk));

                return __('admin_demo.step.attach');
            case 'history':
                // Refused by the command itself if the store has any order (DemoDataRun checks first).
                $code = Artisan::call('store:demo-history');
                if ($code !== 0) {
                    throw new \RuntimeException(trim(strtok(Artisan::output(), "\n")) ?: 'store:demo-history failed');
                }

                return __('admin_demo.step.history');
        }

        return '';
    }

    /** Every demo picture is named "aurelle-…". */
    public function pictureNames(): array
    {
        return $this->images->names();
    }

    /** The design's own pictures (flash sale, luxe, newsletter, listing, tracking, sign-in, 404): kept with the content. */
    public function keptPictureIds(): array
    {
        return $this->images->settingIds();
    }

    /** The demo products' addresses (store:launch-check warns while they are still for sale). */
    public function productSlugs(): array
    {
        return array_column(SeedData::load(AurelleSeeder::CATALOG)['products'], 'slug');
    }

    /** The demo discount codes (store:launch-check asks to review them). */
    public function discountCodes(): array
    {
        return array_column(SeedData::load(AurelleSeeder::CONTENT)['discounts'], 'code');
    }

    /** @return list<string> */
    private function photoItems(array $items): array
    {
        return array_values(array_intersect(['catalogue', 'content'], $items));
    }
}
