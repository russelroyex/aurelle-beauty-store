<?php

namespace Tests\Feature\Checkout;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Countries in the admin's "create order", the base checkout and address book, and the customer filter. */
class CountriesEverywhereTest extends TestCase
{
    use RefreshDatabase;

    private \App\Models\ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([\Database\Seeders\SettingsSeeder::class, \Database\Seeders\CurrencySeeder::class, \Database\Seeders\AurelleSeeder::class]);
        app(SettingsService::class)->setMany('checkout', ['countries' => ['AE', 'US']]);
        $this->variant = Product::query()->where('slug', 'midnight-renewal-serum')->firstOrFail()->variants()->firstOrFail();
    }

    public function test_the_admin_creates_an_order_to_another_country(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get('/admin/orders/create')->assertOk()->assertSee('<option value="US">United States</option>', false)->assertSee('name="region"', false);
        $rates = $this->getJson('/admin/orders/create/rates?country=US&lines['.$this->variant->id.']=1')->assertOk()->json('rates');
        $this->assertNotEmpty($rates);
        $this->getJson('/admin/orders/create/rates?country=AE&lines['.$this->variant->id.']=1')->assertStatus(422);   // the UAE needs an emirate

        $this->post('/admin/orders/create', [
            'lines' => [$this->variant->id => 1], 'email' => 'sam@example.com', 'phone' => '+14155550123', 'name' => 'Sam Lee',
            'country' => 'US', 'region' => 'California', 'city' => 'San Francisco', 'address_line' => '500 Market St',
            'shipping_method' => $rates[0]['code'], 'payment' => 'cod', 'locale' => 'en',
        ])->assertSessionHasNoErrors();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(['US', 'California', null], [$order->ship_country, $order->ship_region, $order->ship_emirate]);
    }

    public function test_the_base_checkout_and_address_book_ask_for_the_country(): void
    {
        // No theme: the base storefront's own forms.
        $this->postJson('/cart/items', ['variant_id' => $this->variant->id, 'quantity' => 1])->assertOk();
        $token = \App\Models\Cart::query()->value('token');
        $this->withCredentials()->withCookie(\App\Services\Cart\CartService::COOKIE, $token)->get('/checkout')->assertOk()->assertSee('id="country"', false)->assertSee('<option value="US"', false)->assertSee('id="region"', false);

        $this->actingAs($user = User::factory()->create(), 'web');
        $this->get('/account/addresses/new')->assertOk()->assertSee('id="country"', false);
        $this->post('/account/addresses', ['name' => 'Sam', 'phone' => '+14155550123', 'country' => 'US', 'region' => 'California', 'city' => 'San Francisco', 'address_line' => '500 Market St'])->assertRedirect();
        $this->assertSame('US', $user->addresses()->value('country'));
    }

    public function test_the_admin_filters_customers_by_country(): void
    {
        $sam = User::factory()->create(['name' => 'Sam Lee']);
        $sam->addresses()->create(['name' => 'Sam', 'phone' => '+1415', 'country' => 'US', 'region' => 'California', 'city' => 'SF', 'address_line' => 'Market St']);
        $omar = User::factory()->create(['name' => 'Omar Rahman']);
        $omar->addresses()->create(['name' => 'Omar', 'phone' => '+97150', 'country' => 'AE', 'emirate' => 'dubai', 'city' => 'Dubai', 'address_line' => 'SZR']);

        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get('/admin/customers?country=US')->assertOk()->assertSee('Sam Lee')->assertDontSee('Omar Rahman');
    }
}
