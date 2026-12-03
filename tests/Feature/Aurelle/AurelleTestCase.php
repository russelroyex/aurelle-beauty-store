<?php

namespace Tests\Feature\Aurelle;

use App\Actions\Catalog\SaveProduct;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\AurelleSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/** Runs the Aurelle theme (resources/themes/aurelle) as a dollar store (dirhams as a second currency), in English and Arabic. */
abstract class AurelleTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // English and Arabic come from phpunit.xml (STORE_LOCALES=en,ar).
        config(['store.theme' => 'aurelle', 'store.base_currency' => 'USD', 'app.url' => 'http://localhost']);
        // Links in the pages are checked as http://localhost/…, whatever APP_URL the .env has.
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        View::prependLocation(resource_path('themes/aurelle/views'));
        Storage::fake('public');
    }

    protected function seedAurelle(): void
    {
        $this->seed([SettingsSeeder::class, CurrencySeeder::class, AurelleSeeder::class]);
    }

    /** The guest's cart across requests (PHPUnit keeps no cookies between them). */
    protected function guestCart(): static
    {
        $token = \App\Models\Cart::query()->value('token');

        return $token ? $this->withCredentials()->withCookie(\App\Services\Cart\CartService::COOKIE, $token) : $this;
    }

    /** A product on sale in a category (slug), with one variant. */
    protected function makeProduct(string $name, ?string $category = 'skincare', string $price = '150.00', ?string $compareAt = null, int $stock = 10): Product
    {
        return app(SaveProduct::class)->handle([
            'name' => ['en' => $name, 'ar' => null],
            'status' => 'active',
            'is_featured' => false,
            'short_description' => ['en' => null],
            'category_ids' => $category ? [Category::query()->where('slug', $category)->value('id')] : [],
            'media_ids' => [],
            'options' => [],
            'variants' => [['price' => $price, 'compare_at_price' => $compareAt, 'track_inventory' => true, 'allow_backorder' => false, 'is_active' => true, 'stock_quantity' => $stock]],
        ]);
    }
}
