<?php

namespace Tests\Feature\Security;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Access control, end to end: every admin route belongs to a permission area, each role
 * reaches exactly its areas, customers only reach their own records, and a password reset
 * link works once. Every storefront write is rate limited or needs a customer, and saved cards
 * and orders are only reached through their owner.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_route_is_signed_in_and_mapped_to_an_area(): void
    {
        $open = ['admin.login', 'admin.login.store', 'admin.password.request', 'admin.password.email', 'admin.password.reset', 'admin.password.store', 'admin.locale'];
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! str_starts_with($name, 'admin.') || in_array($name, $open, true)) {
                continue;
            }
            $middleware = implode(',', $route->gatherMiddleware());
            $this->assertStringContainsString('auth:admin', $middleware, $name);
            $this->assertStringContainsString('AuthorizeAdminArea', $middleware, $name);
            $this->assertTrue(AdminRole::isOpenToAll($name) || AdminRole::areaForRoute($name) !== null, "{$name} has no permission area");
        }
    }

    public function test_each_role_reaches_exactly_its_areas(): void
    {
        // One page per area; a role opens it only if it has that area, otherwise 403.
        $pages = [
            '/admin/products' => 'admin.products.index', '/admin/orders' => 'admin.orders.index',
            '/admin/pages' => 'admin.pages.index', '/admin/discounts' => 'admin.discounts.index',
            '/admin/settings/general' => 'admin.settings.general', '/admin/admins' => 'admin.admins.index',
            '/admin/analytics' => 'admin.analytics', '/admin/reviews' => 'admin.reviews.index',
        ];
        foreach (AdminRole::cases() as $role) {
            $admin = Admin::factory()->create(['role' => $role]);
            $this->actingAs($admin, 'admin');
            foreach ($pages as $url => $routeName) {
                $allowed = $admin->mayAccess(AdminRole::areaForRoute($routeName));
                $status = $this->get($url)->getStatusCode();
                $this->assertSame($allowed ? 200 : 403, $status, "{$role->value} → {$url}");
            }
        }
        // Settings and admin accounts belong to the Owner alone.
        foreach ([AdminRole::Manager, AdminRole::Orders, AdminRole::Content] as $role) {
            $this->actingAs(Admin::factory()->create(['role' => $role]), 'admin');
            $this->put('/admin/settings/general', ['store_name' => ['en' => 'X']])->assertForbidden();
            $this->post('/admin/admins', ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        }
    }

    public function test_a_customer_cannot_reach_another_customers_address(): void
    {
        $mine = User::factory()->create();
        $theirs = User::factory()->create();
        $address = CustomerAddress::query()->create(['user_id' => $theirs->id, 'name' => 'T', 'phone' => '+97150', 'country' => 'AE', 'emirate' => 'dubai', 'city' => 'Dubai', 'address_line' => 'SZR']);

        $this->actingAs($mine, 'web');
        $this->get('/account/addresses/'.$address->id.'/edit')->assertNotFound();
        $this->put('/account/addresses/'.$address->id, ['name' => 'Hacked', 'phone' => '+97150', 'emirate' => 'dubai', 'city' => 'X', 'address_line' => 'Y'])->assertNotFound();
        $this->delete('/account/addresses/'.$address->id)->assertNotFound();
        $this->assertSame('T', $address->fresh()->name);
    }

    public function test_a_password_reset_link_works_once(): void
    {
        $user = User::factory()->create(['email' => 'shopper@example.com']);
        $token = Password::broker('users')->createToken($user);
        $form = fn (string $password) => ['token' => $token, 'email' => 'shopper@example.com', 'password' => $password, 'password_confirmation' => $password];

        $this->post('/reset-password', $form('First-New-Pass-26!'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('First-New-Pass-26!', $user->fresh()->password));
        $this->assertSame(0, DB::table(config('auth.passwords.users.table'))->where('email', 'shopper@example.com')->count());

        // The same link again: refused, the password stays.
        $this->post('/reset-password', $form('Second-New-Pass-26!'))->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('First-New-Pass-26!', $user->fresh()->password));
    }

    public function test_reset_emails_and_password_changes_are_rate_limited(): void
    {
        $this->assertSame(300, config('auth.passwords.users.throttle'));
        $this->assertSame(300, config('auth.passwords.admins.throttle'));

        $this->actingAs(Admin::factory()->create(['role' => AdminRole::Owner]), 'admin');
        foreach (range(1, 5) as $i) {
            $this->put('/admin/account/password', ['current_password' => 'wrong', 'password' => 'x', 'password_confirmation' => 'x']);
        }
        $this->put('/admin/account/password', ['current_password' => 'wrong', 'password' => 'x', 'password_confirmation' => 'x'])->assertStatus(429);
    }

    public function test_an_import_file_can_only_be_imported_by_the_admin_who_uploaded_it(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $token = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\Storage::disk('local')->put('imports/'.$token.'.csv', "name\n");

        // Another admin (no such token in their session) is refused.
        $this->actingAs(Admin::factory()->create(['role' => AdminRole::Owner]), 'admin');
        $this->post('/admin/products/import', ['token' => $token])->assertForbidden();
    }

    public function test_orders_staff_only_reach_their_own_drafts(): void
    {
        $owner = Admin::factory()->create(['role' => AdminRole::Owner]);
        $clerk = Admin::factory()->create(['role' => AdminRole::Orders]);
        $theirs = \App\Models\OrderDraft::query()->create(['admin_id' => $owner->id, 'name' => 'Owner draft', 'items_count' => 0, 'subtotal' => 0, 'payload' => []]);
        $mine = \App\Models\OrderDraft::query()->create(['admin_id' => $clerk->id, 'name' => 'Clerk draft', 'items_count' => 0, 'subtotal' => 0, 'payload' => []]);

        $this->actingAs($clerk, 'admin');
        $this->get('/admin/orders/drafts')->assertOk()->assertSee('Clerk draft')->assertDontSee('Owner draft');

        $this->actingAs($owner, 'admin');
        $this->get('/admin/orders/drafts')->assertOk()->assertSee('Clerk draft')->assertSee('Owner draft');
    }

    public function test_login_limits_come_from_config_and_keys_reveal_no_email(): void
    {
        $this->assertSame(3, config('auth.login.max_attempts'));
        $this->assertSame(900, config('auth.login.lockout_seconds'));
        $source = file_get_contents(app_path('Http/Requests/Concerns/AuthenticatesWithThrottle.php'));
        $this->assertStringContainsString('hash_hmac', $source);
    }

    public function test_a_deactivated_customer_is_signed_out_on_the_next_click(): void
    {
        $customer = User::factory()->create(['is_active' => true]);
        $this->actingAs($customer, 'web')->get('/account')->assertOk();

        $customer->forceFill(['is_active' => false])->save();
        $this->get('/account')->assertRedirect();
        $this->assertGuest('web');
    }

    public function test_order_token_pages_are_rate_limited(): void
    {
        foreach (range(1, 60) as $i) {
            $this->get('/orders/'.str_repeat('x', 48));
        }
        $this->get('/orders/'.str_repeat('x', 48))->assertStatus(429);
    }

    public function test_the_password_reset_action_only_knows_the_two_brokers(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(\App\Actions\Auth\PasswordReset::class)->sendLink('suppliers', 'x@example.com');
    }

    public function test_tokens_come_from_one_random_source(): void
    {
        $this->assertSame(40, strlen(\App\Support\Tokens::cart()));
        $this->assertNotSame(\App\Support\Tokens::cart(), \App\Support\Tokens::cart());
        $this->assertTrue(\Illuminate\Support\Str::isUuid(\App\Support\Tokens::import()));
        $this->assertSame(16, strlen(\App\Support\PasswordGenerator::generate()));
    }

    public function test_every_admin_page_sends_a_guest_to_sign_in_and_never_fails_for_any_role(): void
    {
        $this->seed([\Database\Seeders\SettingsSeeder::class, \Database\Seeders\CurrencySeeder::class]);
        $pages = collect(Route::getRoutes())->filter(fn ($r) => in_array('GET', $r->methods(), true) && str_starts_with((string) $r->getName(), 'admin.')
            && ! str_contains($r->uri(), '{') && ! in_array($r->getName(), ['admin.login', 'admin.password.request', 'admin.locale', 'admin.logout'], true))
            ->map(fn ($r) => '/'.$r->uri())->values();
        $this->assertGreaterThan(60, $pages->count());

        foreach ($pages as $url) {
            $this->get($url)->assertRedirect();   // to the sign-in page
        }
        foreach (AdminRole::cases() as $role) {
            $this->actingAs(Admin::factory()->create(['role' => $role]), 'admin');
            foreach ($pages as $url) {
                $status = $this->get($url)->getStatusCode();
                $this->assertContains($status, [200, 302, 403, 404], "{$role->value} → {$url} answered {$status}");
            }
        }
    }

    public function test_every_storefront_write_route_is_limited_or_needs_a_customer(): void
    {
        // A storefront route that changes something is behind a named request limit, or only
        // for a signed-in customer (who is then limited by their own account), or a webhook
        // that checks a signature. Nothing writes unlimited and anonymous.
        // Webhooks check a signature; signing in is limited per address and per email inside
        // the request (AuthenticatesWithThrottle), with its numbers from config.
        $webhooks = ['webhooks.stripe', 'webhooks.tabby', 'webhooks.paypal', 'login.store'];
        $open = [];
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            // (The store's own routes; packages such as Livewire bring and limit their own.)
            if (str_starts_with($name, 'admin.') || ! str_starts_with($route->getActionName(), 'App\\') || ! array_intersect(['POST', 'PUT', 'PATCH', 'DELETE'], $route->methods())) {
                continue;
            }
            $middleware = $route->gatherMiddleware();
            $throttled = collect($middleware)->contains(fn ($m) => is_string($m) && str_starts_with($m, 'throttle:'));
            $signedIn = collect($middleware)->contains(fn ($m) => $m === 'auth:web' || $m === 'auth');
            if (! $throttled && ! $signedIn && ! in_array(preg_replace('/^ar\./', '', $name), $webhooks, true)) {
                $open[] = "{$name} ({$route->uri()})";
            }
        }
        $this->assertSame([], $open, 'storefront writes with no request limit');
    }

    public function test_every_request_limit_has_its_own_name(): void
    {
        // An unnamed "throttle:6,1" shares one counter per visitor with every other unnamed limit.
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->getActionName(), 'App\\') && $route->getActionName() !== 'Closure') {
                continue;   // a package's own routes
            }
            foreach ($route->gatherMiddleware() as $m) {
                if (is_string($m) && preg_match('/^throttle:\d+,\d+$/', $m)) {
                    $this->fail("{$route->getName()} ({$route->uri()}) uses an unnamed limit: {$m}");
                }
            }
        }
        $this->assertTrue(true);
    }

    public function test_a_customer_cannot_remove_or_see_another_customers_saved_card(): void
    {
        // The saved-cards page is the theme's (Aurelle).
        config(['services.stripe.secret' => 'sk_test_x', 'store.theme' => 'aurelle']);
        \Illuminate\Support\Facades\View::prependLocation(resource_path('themes/aurelle/views'));
        $this->seed([\Database\Seeders\SettingsSeeder::class, \Database\Seeders\CurrencySeeder::class]);
        $mine = User::factory()->create(['stripe_customer_id' => 'cus_mine']);
        \Illuminate\Support\Facades\Http::fake([
            'api.stripe.com/v1/customers/cus_mine/payment_methods*' => \Illuminate\Support\Facades\Http::response(['data' => [
                ['id' => 'pm_mine', 'card' => ['brand' => 'visa', 'last4' => '4242', 'exp_month' => 12, 'exp_year' => 2035]],
            ]]),
            'api.stripe.com/v1/payment_methods/pm_theirs' => \Illuminate\Support\Facades\Http::response(['id' => 'pm_theirs', 'customer' => 'cus_theirs']),
            'api.stripe.com/v1/payment_methods/pm_mine' => \Illuminate\Support\Facades\Http::response(['id' => 'pm_mine', 'customer' => 'cus_mine']),
            'api.stripe.com/v1/payment_methods/*/detach' => \Illuminate\Support\Facades\Http::response(['id' => 'x']),
        ]);

        $this->actingAs($mine, 'web');
        $this->get('/account/payment-methods')->assertOk()->assertSee('4242')->assertDontSee('pm_theirs');
        $this->delete('/account/payment-methods/pm_theirs')->assertRedirect();
        \Illuminate\Support\Facades\Http::assertNotSent(fn ($request) => str_contains($request->url(), 'pm_theirs/detach'));

        $this->delete('/account/payment-methods/pm_mine')->assertRedirect();
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => str_contains($request->url(), 'pm_mine/detach'));

        // Signed out: no card page at all.
        auth('web')->logout();
        $this->get('/account/payment-methods')->assertRedirect();
        $this->delete('/account/payment-methods/pm_mine')->assertRedirect();
    }

    public function test_a_customer_cannot_reorder_or_open_another_customers_order(): void
    {
        $this->seed([\Database\Seeders\SettingsSeeder::class, \Database\Seeders\CurrencySeeder::class]);
        $theirs = User::factory()->create();
        $order = \App\Models\Order::query()->forceCreate([
            'number' => 'AU-90001', 'access_token' => \Illuminate\Support\Str::random(48), 'user_id' => $theirs->id, 'email' => $theirs->email, 'phone' => '+15550000',
            'currency' => 'AED', 'locale' => 'en', 'display_currency' => 'AED', 'subtotal' => '10.00', 'shipping_total' => '0.00', 'discount_total' => '0.00', 'tax_total' => '0.00', 'grand_total' => '10.00',
            'status' => 'open', 'payment_status' => 'pending', 'fulfillment_status' => 'unfulfilled', 'payment_method' => 'cod', 'shipping_method' => 'standard', 'shipping_method_name' => 'Standard',
            'ship_name' => 'T', 'ship_emirate' => 'dubai', 'ship_city' => 'Dubai', 'ship_address_line' => 'SZR', 'ship_country' => 'AE', 'placed_at' => now(),
        ]);

        $this->actingAs(User::factory()->create(), 'web');
        $this->post('/account/orders/'.$order->id.'/reorder')->assertNotFound();
        $this->get('/account/orders')->assertOk()->assertDontSee($order->number);
        $this->get('/orders/'.$order->id)->assertNotFound();   // ids never open an order; only its private token does
    }
}
