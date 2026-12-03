<?php

namespace Tests\Feature\Aurelle;

use App\Themes\Aurelle\ImportImages;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Concern;
use App\Models\Currency;
use App\Models\Product;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Http;

/** The Aurelle shop as seeded, its listing filters, and the design photos command. */
class AurelleCatalogTest extends AurelleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAurelle();
    }

    public function test_the_seeded_store_is_a_dollar_store_with_dirhams_on(): void
    {
        $this->assertSame('Aurelle', settings()->trans('general.store_name'));
        $this->assertSame(30, Product::query()->count());
        $this->assertSame(6, Concern::query()->count());
        $this->assertTrue(Currency::query()->where('code', 'USD')->value('is_base'));
        $this->assertSame('3.67250000', (string) Currency::query()->where('code', 'AED')->value('exchange_rate'));
        $this->assertTrue((bool) Currency::query()->where('code', 'AED')->value('is_active'));
        // The shared example rates were put against the dollar, and start switched off.
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();
        $this->assertEqualsWithDelta(0.863, (float) $eur->exchange_rate, 0.001);
        $this->assertFalse((bool) $eur->is_active);
        // Every country can check out.
        $this->assertContains('US', \App\Support\Countries::allowedCodes());
        $this->assertContains('GB', \App\Support\Countries::allowedCodes());
    }

    public function test_running_the_seeder_again_keeps_the_admins_changes(): void
    {
        settings()->setMany('general', ['store_name' => ['en' => 'My Beauty']]);
        Product::query()->where('slug', 'midnight-renewal-serum')->firstOrFail()->update(['status' => 'draft']);

        $this->seedAurelle();

        $this->assertSame('My Beauty', settings()->trans('general.store_name'));
        $this->assertSame(30, Product::query()->count());
        $this->assertSame('draft', Product::query()->where('slug', 'midnight-renewal-serum')->value('status')->value);
    }

    public function test_the_listing_filters_by_concern_skin_type_brand_and_price(): void
    {
        $this->get('/shop')->assertOk()->assertSee('30 products');
        $brand = Brand::query()->where('slug', 'maison-lune')->value('id');
        $this->get('/shop?concern[]=hair-fall')->assertOk()->assertSee('5 products');
        $this->get('/shop?skin[]=sensitive')->assertOk()->assertSee('10 products');
        $this->get('/shop?brand[]='.$brand)->assertOk()->assertSee('5 products');
        $this->get('/shop?concern[]=hair-fall&brand[]='.$brand)->assertOk()->assertSee('No products');
        $this->get('/shop?max=25')->assertOk()->assertDontSee('Midnight Renewal Serum')->assertSee('Rice Water Glow Toner');
        // Unknown values are ignored, never an error.
        $this->get('/shop?concern[]=<script>&skin[]=x&sort=drop')->assertOk()->assertSee('30 products');
    }

    public function test_the_brand_directory_and_a_brand_page(): void
    {
        $brand = Brand::query()->where('slug', 'maison-lune')->firstOrFail();
        $this->get('/brands')->assertOk()->assertSee($brand->getTranslation('name', 'en'));
        $this->get('/brands/maison-lune')->assertOk()->assertSee('Midnight Renewal Serum');
        $this->get('/brands/no-such-house')->assertNotFound();
    }

    public function test_the_design_photos_are_downloaded_once_and_put_in_place(): void
    {
        if (! \App\Services\Media\ImageProcessor::isSupported()) {
            $this->markTestSkipped('GD with WebP is not available.');
        }
        $image = imagecreatetruecolor(400, 400);
        imagefill($image, 0, 0, imagecolorallocate($image, 181, 96, 111));
        ob_start();
        imagejpeg($image, null, 90);
        Http::fake(['images.unsplash.com/*' => Http::response(ob_get_clean(), 200, ['Content-Type' => 'image/jpeg'])]);
        ImportImages::$cacheDir = $cache = sys_get_temp_dir().'/au-images-'.uniqid();

        $this->artisan('store:import-aurelle-images')->assertSuccessful();

        $this->assertSame(0, Product::query()->doesntHave('media')->count());
        $this->assertSame(0, Banner::query()->whereNull('image_id')->count(), 'hero, promo and mega-menu banners');
        $this->assertSame(0, Concern::query()->whereNull('image_id')->count());
        $this->assertSame(0, Brand::query()->whereNull('image_id')->count());
        foreach (array_keys(\App\Themes\Aurelle\DemoImages::SETTINGS) as $key) {
            $this->assertNotNull(app(SettingsService::class)->get('aurelle.'.$key), $key);
        }
        $this->assertSame(0, \App\Models\Media::query()->where('original_name', 'not like', 'aurelle-%')->count());

        $requests = count(Http::recorded());
        $this->artisan('store:import-aurelle-images')->assertSuccessful();
        $this->assertSame($requests, count(Http::recorded()), 'nothing is downloaded twice');

        array_map('unlink', glob($cache.'/*') ?: []);
        @rmdir($cache);
        ImportImages::$cacheDir = null;
    }
}
