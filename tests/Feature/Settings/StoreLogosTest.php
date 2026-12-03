<?php

namespace Tests\Feature\Settings;

use App\Models\Admin;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class StoreLogosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([\Database\Seeders\SettingsSeeder::class, \Database\Seeders\CurrencySeeder::class, \Database\Seeders\AurelleSeeder::class]);
        Storage::fake(config('store.uploads.disk'));
        // The storefront checks below are about the Aurelle header and footer.
        config(['store.theme' => 'aurelle']);
        View::prependLocation(resource_path('themes/aurelle/views'));
        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    private function save(array $extra): void
    {
        $this->put('/admin/settings/general', array_merge([
            'store_name' => ['en' => 'Aurelle'],
            'store_email' => 'hello@aurelle.com',
        ], $extra))->assertSessionDoesntHaveErrors();
    }

    public function test_both_logos_can_be_uploaded(): void
    {
        $this->save([
            'logo' => UploadedFile::fake()->image('dark.png', 320, 90),
            'logo_white' => UploadedFile::fake()->image('white.png', 320, 90),
        ]);

        $settings = app(SettingsService::class);
        $dark = $settings->get('general.logo');
        $white = $settings->get('general.logo_white');

        $this->assertNotNull($dark);
        $this->assertNotNull($white);
        $this->assertNotSame($dark, $white, 'They are two separate files.');
        Storage::disk(config('store.uploads.disk'))->assertExists($dark);
        Storage::disk(config('store.uploads.disk'))->assertExists($white);
    }

    public function test_the_storefront_shows_the_uploaded_logos(): void
    {
        $this->save([
            'logo' => UploadedFile::fake()->image('dark.png', 320, 90),
            'logo_white' => UploadedFile::fake()->image('white.png', 320, 90),
        ]);

        $settings = app(SettingsService::class);
        $page = $this->get('/')->assertOk();

        // Aurelle's header, footer and checkout are light, so they show the logo for light backgrounds.
        $page->assertSee($settings->get('general.logo'), false);
        $page->assertDontSee('themes/aurelle/images/aurelle-logo.png', false);
    }

    public function test_without_uploads_the_designs_own_logos_are_used(): void
    {
        // (The Aurelle setup stores its logos as the store's; take them away first.)
        app(SettingsService::class)->setMany('general', ['logo' => null, 'logo_white' => null]);

        $this->get('/')->assertOk()
            ->assertSee('themes/aurelle/images/aurelle-logo.png', false);
    }

    public function test_each_logo_can_be_removed_on_its_own(): void
    {
        $this->save([
            'logo' => UploadedFile::fake()->image('dark.png', 320, 90),
            'logo_white' => UploadedFile::fake()->image('white.png', 320, 90),
        ]);
        $white = app(SettingsService::class)->get('general.logo_white');

        $this->save(['remove_logo' => 1]);

        $this->assertNull(app(SettingsService::class)->get('general.logo'));
        $this->assertSame($white, app(SettingsService::class)->get('general.logo_white'), 'The white one is untouched.');
    }
}
