<?php

namespace Tests\Feature\Aurelle;

use App\Themes\Aurelle\ImportImages;
use App\Models\Admin;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Services\Demo\DemoDataRun;
use App\Services\Maintenance\DatabaseBackup;
use App\Services\Media\ImageProcessor;
use App\Services\Settings\SettingsService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\AurelleSeeder;
use Database\Seeders\SeedData;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Settings → Demo data and store:demo-data: removing the Aurelle demo shop, and importing it again. */
class AurelleDemoDataTest extends AurelleTestCase
{
    private Admin $owner;

    private string $cache;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->owner = Admin::factory()->create(['name' => 'Store Owner']);

        // A real little picture for every Unsplash address, and the downloads kept out of the real cache.
        $image = imagecreatetruecolor(300, 300);
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 120, 200));
        ob_start();
        imagejpeg($image, null, 90);
        Http::fake(['images.unsplash.com/*' => Http::response(ob_get_clean(), 200, ['Content-Type' => 'image/jpeg'])]);
        ImportImages::$cacheDir = $this->cache = sys_get_temp_dir().'/au-demo-'.uniqid();
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->cache.'/*') ?: []);
        @rmdir($this->cache);
        ImportImages::$cacheDir = null;
        parent::tearDown();
    }

    /** Post to start, then call "step" the way the page does until the run is finished. */
    private function runDemo(string $action, array $data): array
    {
        $this->actingAs($this->owner, 'admin')->postJson('/admin/settings/demo-data/'.$action, $data)->assertOk();

        for ($i = 0; $i < 300; $i++) {
            $status = $this->postJson('/admin/settings/demo-data/step')->assertOk()->json();
            if ($status['finished']) {
                return $status;
            }
        }

        $this->fail('The run never finished.');
    }

    private function productCount(): int
    {
        return count(SeedData::load(AurelleSeeder::CATALOG)['products']);
    }

    public function test_only_the_owner_sees_the_page_and_never_on_a_public_demo(): void
    {
        $this->seedAurelle();

        $this->actingAs($this->owner, 'admin')->get('/admin/settings/demo-data')->assertOk()
            ->assertSee('Remove the demo data')->assertSee('Import the demo data')
            ->assertSee('Type REMOVE to confirm')->assertSee('The store already has products')
            // Aurelle has a journal, so its articles can be removed too.
            ->assertSee('data-group="journal"', false);
        $this->get('/admin/settings')->assertSee('Demo data');

        $this->actingAs(Admin::factory()->create(['role' => 'manager']), 'admin');
        $this->get('/admin/settings/demo-data')->assertForbidden();
        $this->post('/admin/settings/demo-data/remove', ['groups' => ['products'], 'confirm' => 'REMOVE'])->assertForbidden();

        config(['store.demo' => true]);
        $this->actingAs($this->owner, 'admin');
        $this->get('/admin/settings/demo-data')->assertNotFound();
        // Demo mode turns back every write before it reaches the page's controller.
        $this->postJson('/admin/settings/demo-data/step')->assertForbidden();
        $this->postJson('/admin/settings/demo-data/remove', ['groups' => ['products'], 'confirm' => 'REMOVE'])->assertForbidden();
        $this->assertSame($this->productCount(), Product::query()->count());
        $this->get('/admin/settings')->assertDontSee('Remove the demo products');
    }

    public function test_removing_needs_the_word_and_at_least_one_group(): void
    {
        $this->seedAurelle();
        $this->actingAs($this->owner, 'admin');

        $this->postJson('/admin/settings/demo-data/remove', ['groups' => ['products'], 'confirm' => 'yes'])->assertJsonValidationErrors('confirm');
        $this->postJson('/admin/settings/demo-data/remove', ['groups' => [], 'confirm' => 'REMOVE'])->assertJsonValidationErrors('groups');
        $this->postJson('/admin/settings/demo-data/remove', ['groups' => ['admins'], 'confirm' => 'REMOVE'])->assertJsonValidationErrors('groups.0');
        $this->assertSame($this->productCount(), Product::query()->count());
    }

    public function test_removing_backs_up_first_then_empties_the_ticked_groups_and_keeps_the_rest(): void
    {
        $this->seedAurelle();
        $this->artisan('store:demo-history', ['--days' => 30])->assertSuccessful();
        $this->assertGreaterThan(0, Order::query()->count());
        DB::table('admin_views')->insert(['admin_id' => $this->owner->id, 'resource' => 'orders', 'name' => 'Mine', 'query' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        $storeName = settings()->trans('general.store_name');

        $status = $this->runDemo('remove', ['groups' => ['products', 'pictures', 'orders', 'customers', 'marketing', 'statistics'], 'confirm' => 'remove']);

        $this->assertNull($status['error']);
        $this->assertNotNull($status['backup']);
        $this->assertNotNull(app(DatabaseBackup::class)->path($status['backup']), 'the backup file exists');
        $this->assertSame(0, Product::withTrashed()->count());
        $this->assertSame(0, Category::query()->count());
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, DB::table('payments')->count(), 'an order takes its payments with it');
        $this->assertSame(0, DB::table('discounts')->count());
        $this->assertSame(0, DB::table('funnel_counts')->count());

        // Kept: the layout, the admins, their saved filters and the settings.
        $this->assertGreaterThan(0, Page::query()->count());
        $this->assertGreaterThan(0, Banner::query()->count());
        $this->assertGreaterThan(0, Menu::query()->count());
        $this->assertSame(1, DB::table('admin_views')->count(), 'the admins’ saved filters stay');
        $this->assertTrue($this->owner->fresh()->exists);
        $this->assertSame($storeName, settings()->trans('general.store_name'));

        // The shop still opens, empty, ready for the owner's own products.
        auth('admin')->logout();
        foreach (['/', '/shop', '/collections/skincare', '/search?q=serum', '/search?q=x', '/cart', '/wishlist', '/combos', '/brands', '/journal', '/pages/about'] as $url) {
            $this->get($url)->assertStatus($url === '/collections/skincare' ? 404 : 200);
        }
    }

    public function test_pictures_still_shown_by_kept_content_and_the_owners_own_uploads_stay(): void
    {
        $this->skipUnlessImagesWork();
        $this->seedAurelle();
        $this->artisan('store:import-aurelle-images')->assertSuccessful();
        $settings = app(SettingsService::class);
        $mine = Media::query()->create(['disk' => 'public', 'directory' => 'media/mine', 'original_name' => 'shop-front.jpg', 'mime_type' => 'image/jpeg', 'size' => 10, 'width' => 10, 'height' => 10, 'sizes' => []]);
        $kept = Banner::query()->whereNotNull('image_id')->pluck('image_id')
            ->merge(Page::query()->pluck('image_ids')->flatten())
            ->merge(\App\Models\Article::query()->pluck('image_id'))   // the journal is kept
            ->merge(collect(array_keys(\App\Themes\Aurelle\DemoImages::SETTINGS))->map(fn ($k) => $settings->get('aurelle.'.$k)))
            ->filter()->unique();
        $this->assertGreaterThan(8, $kept->count());

        $this->runDemo('remove', ['groups' => ['products', 'pictures'], 'confirm' => 'REMOVE']);

        $this->assertModelExists($mine);
        $this->assertSame($kept->count(), Media::query()->whereIn('id', $kept)->count(), 'banner, page, journal and design pictures stay');
        $this->assertSame(0, Media::query()->where('original_name', 'like', 'aurelle-%')->whereNotIn('id', $kept)->count(), 'every other demo picture is gone');
    }

    public function test_import_fills_an_empty_store_without_touching_its_settings(): void
    {
        $this->skipUnlessImagesWork();
        $this->seed([SettingsSeeder::class, CurrencySeeder::class]);
        settings()->setMany('general', ['store_name' => ['en' => 'Sufian Tech', 'ar' => 'Sufian Tech']]);

        $status = $this->runDemo('import', ['items' => ['catalogue', 'content']]);

        $this->assertNull($status['error']);
        $this->assertSame($this->productCount(), Product::query()->count());
        $this->assertGreaterThan(0, Category::query()->count());
        $this->assertGreaterThan(5, Page::query()->count());
        $this->assertSame(21, Banner::query()->count(), '3 hero slides, 6 promo banners, 12 mega-menu pictures');
        $this->assertTrue(Menu::query()->where('handle', 'footer-trust')->exists());
        $this->assertSame('Sufian Tech', settings()->trans('general.store_name'));
        $this->assertSame(0, Product::query()->doesntHave('media')->count(), 'every product has its photos');
        $this->assertSame(0, Banner::query()->whereNull('image_id')->count());
        $this->assertNotNull(app(SettingsService::class)->get('aurelle.auth_image_id'));
        $this->assertSame(0, Media::query()->where('original_name', 'not like', 'aurelle-%')->count(), 'every demo picture is named aurelle-…');

        $this->assertSame(0, \App\Models\Concern::query()->whereNull('image_id')->count(), 'every concern has its picture');
        $this->assertSame(0, \App\Models\Article::query()->whereNull('image_id')->count(), 'every article has its picture');
        $this->assertGreaterThan(0, \App\Models\Combo::query()->count(), 'the combo packages came with the content');

        // The home page opens with it.
        $this->get('/')->assertOk()->assertSee('Up to 30% off glow serums');
    }

    public function test_sample_orders_go_only_into_a_store_without_orders(): void
    {
        $this->seedAurelle();
        $this->actingAs($this->owner, 'admin');

        $status = $this->runDemo('import', ['items' => ['history']]);
        $this->assertNull($status['error']);
        $this->assertGreaterThan(100, Order::query()->count());

        $this->postJson('/admin/settings/demo-data/import', ['items' => ['history']])->assertStatus(422)->assertJson(['message' => __('admin_demo.history_has_orders')]);
        // The command refuses too, even with --force (that only works on a public demo).
        $this->artisan('store:demo-history', ['--force' => true])->assertFailed();
    }

    public function test_an_import_can_start_straight_after_a_removal(): void
    {
        $this->seedAurelle();

        // The removal's many step requests do not use up the limit on starting a run.
        $this->runDemo('remove', ['groups' => ['products', 'pictures', 'orders', 'customers', 'marketing', 'statistics', 'content'], 'confirm' => 'REMOVE']);
        $status = $this->runDemo('import', ['items' => ['catalogue', 'content']]);

        $this->assertNull($status['error']);
        $this->assertSame($this->productCount(), Product::query()->count());
        $this->assertTrue(Menu::query()->where('handle', 'header')->exists() || Menu::query()->count() > 3, 'the menus are back');
        auth('admin')->logout();
        $this->get('/')->assertOk();
    }

    public function test_import_refuses_a_store_that_has_products_and_one_run_at_a_time(): void
    {
        $this->seedAurelle();
        $this->actingAs($this->owner, 'admin');

        $this->postJson('/admin/settings/demo-data/import', ['items' => ['catalogue']])->assertStatus(422)->assertJson(['message' => __('admin_demo.has_products')]);

        $this->postJson('/admin/settings/demo-data/remove', ['groups' => ['statistics'], 'confirm' => 'REMOVE'])->assertOk();
        $this->postJson('/admin/settings/demo-data/remove', ['groups' => ['orders'], 'confirm' => 'REMOVE'])->assertStatus(422)->assertJson(['message' => __('admin_demo.busy')]);
    }

    public function test_the_command_removes_and_imports(): void
    {
        $this->seedAurelle();

        $this->artisan('store:demo-data', ['action' => 'remove', '--only' => 'products', '--force' => true])->assertSuccessful();
        $this->assertSame(0, Product::query()->count());

        $this->artisan('store:demo-data', ['action' => 'import', '--only' => 'catalogue'])->assertSuccessful();
        $this->assertSame($this->productCount(), Product::query()->count());
        $this->assertSame('import', app(DemoDataRun::class)->status()['action']);

        config(['store.demo' => true]);
        $this->artisan('store:demo-data', ['action' => 'remove', '--force' => true])->assertFailed();
    }

    private function skipUnlessImagesWork(): void
    {
        if (! ImageProcessor::isSupported()) {
            $this->markTestSkipped('PHP GD with WebP is needed for the design pictures.');
        }
    }
}
