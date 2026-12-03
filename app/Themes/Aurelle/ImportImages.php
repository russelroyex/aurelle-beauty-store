<?php

namespace App\Themes\Aurelle;

use App\Services\Media\ImageProcessor;
use Illuminate\Console\Command;

/**
 * Downloads the photos the Aurelle design uses (hosted on Unsplash) into the media library:
 * each product's gallery, categories, brands, skin concerns, the homepage and mega-menu banners,
 * journal articles, the About page and the design's own pictures (flash sale, luxe, newsletter,
 * listing, sign-in, order tracking, 404). Safe to run again — anything that
 * already has pictures is skipped, and downloads are kept so later runs need no internet.
 * The work is done by DemoImages (also used by Settings → Demo data). Registered through
 * config('store.themes.aurelle.commands').
 */
class ImportImages extends Command
{
    protected $signature = 'store:import-aurelle-images';

    protected $description = 'Download the Aurelle design photos (Unsplash) into the media library';

    /** Where downloads are kept between runs (tests point this elsewhere). */
    public static ?string $cacheDir = null;

    private int $done = 0;

    private int $failed = 0;

    public function handle(DemoImages $images): int
    {
        if (! ImageProcessor::isSupported()) {
            $this->error('PHP’s image extension (GD with WebP) is off — switch on extension=gd in php.ini first.');

            return self::FAILURE;
        }

        // Only the photos still missing somewhere (products, banners, categories, pages, the
        // design's own pictures); everything that already has pictures is left alone.
        $jobs = $images->needed();
        $bar = $this->output->createProgressBar(count($jobs));
        foreach ($jobs as $job) {
            if ($images->store($job, $error)) {
                $this->done++;
            } else {
                $this->failed++;
                $this->newLine();
                $this->warn("  Couldn’t download {$job[3]}: {$error}");
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
        $images->attach();

        $this->newLine();
        $this->info("Downloaded {$this->done} image(s).");
        if ($this->failed) {
            $this->warn("{$this->failed} image(s) could not be downloaded. Run the command again to retry them.");
            $this->line('  These photos come from the internet, so this usually means no connection, a firewall,');
            $this->line('  or (on Windows) PHP cannot verify secure connections: download https://curl.se/ca/cacert.pem,');
            $this->line('  set curl.cainfo and openssl.cafile to it in php.ini, then restart Apache.');
        }

        return self::SUCCESS;
    }

    public static function url(string $photo, int $w, int $h): string
    {
        return 'https://images.unsplash.com/photo-'.$photo.'?w='.$w.'&h='.$h.'&fit=crop&q=80';
    }
}
