<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\DemoCustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The demo customer (README.md) exists on a public demo, never on a real shop in production. */
class DemoCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_real_shop_in_production_gets_no_demo_customer(): void
    {
        $this->app['env'] = 'production';
        config(['store.demo' => false]);
        \Illuminate\Database\Eloquent\Model::unguarded(fn () => app(DemoCustomerSeeder::class)->run());   // as db:seed runs it

        $this->assertFalse(User::query()->where('email', 'customer@example.com')->exists());
    }

    public function test_a_public_demo_gets_the_demo_customer_with_a_hashed_password(): void
    {
        $this->app['env'] = 'production';
        config(['store.demo' => true]);
        \Illuminate\Database\Eloquent\Model::unguarded(fn () => app(DemoCustomerSeeder::class)->run());   // as db:seed runs it

        $user = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $this->assertNotSame('Demo-Shopper-2026!', $user->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Demo-Shopper-2026!', $user->password));
    }
}
