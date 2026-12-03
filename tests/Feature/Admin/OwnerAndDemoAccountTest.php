<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Owner (Settings, admin accounts) and the public demo Manager stay separate accounts. */
class OwnerAndDemoAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['store.demo' => true, 'store.demo_email' => 'admin@aurelle.com', 'store.demo_password' => 'Aurelle-demo-2026!']);
    }

    public function test_the_demo_never_takes_over_the_owner(): void
    {
        Admin::factory()->create(['email' => 'admin@aurelle.com', 'role' => AdminRole::Owner]);

        $this->artisan('store:demo-admin')->assertFailed();

        $this->assertSame(AdminRole::Owner, Admin::query()->where('email', 'admin@aurelle.com')->value('role'));
    }

    public function test_store_admin_makes_the_owner_again_with_its_own_email(): void
    {
        // What happened: the only account had become the demo Manager.
        Admin::factory()->create(['email' => 'admin@aurelle.com', 'role' => AdminRole::Manager]);

        $this->artisan('store:admin')
            ->expectsQuestion('Name', 'Store Owner')
            ->expectsQuestion('Email', 'admin@aurelle.com')
            ->expectsQuestion('New password (min. 8 characters)', 'Owner-pass-2026')
            ->assertFailed();   // the demo email is refused for the Owner

        $this->artisan('store:admin')
            ->expectsQuestion('Name', 'Store Owner')
            ->expectsQuestion('Email', 'demo-owner@example.com')
            ->expectsQuestion('New password (min. 8 characters)', 'Owner-pass-2026')
            ->assertSuccessful();

        $owner = Admin::query()->where('email', 'demo-owner@example.com')->firstOrFail();
        $this->assertSame(AdminRole::Owner, $owner->role);

        // The demo account comes back as its own Manager.
        $this->artisan('store:demo-admin')->assertSuccessful();
        $this->assertSame(AdminRole::Manager, Admin::query()->where('email', 'admin@aurelle.com')->value('role'));
        $this->assertSame(2, Admin::query()->count());

        // The Owner sees Settings (with demo mode off, so it can also save).
        config(['store.demo' => false]);
        $this->actingAs($owner, 'admin')->get('/admin/settings/general')->assertOk();
        $this->actingAs(Admin::query()->where('email', 'admin@aurelle.com')->first(), 'admin')->get('/admin/settings/general')->assertForbidden();
    }

    public function test_the_demo_login_can_be_the_owner_and_still_saves_nothing(): void
    {
        config(['store.demo_email' => 'demo-owner@example.com', 'store.demo_password' => 'Demo-pass-2026', 'store.demo_role' => 'owner']);
        Admin::factory()->create(['email' => 'demo-owner@example.com', 'role' => AdminRole::Owner]);

        $this->artisan('store:demo-admin')->assertSuccessful();
        $demo = Admin::query()->where('email', 'demo-owner@example.com')->firstOrFail();
        $this->assertSame(AdminRole::Owner, $demo->role);

        $this->get('/admin/login')->assertSee('demo-owner@example.com')->assertSee('Demo-pass-2026');
        $this->post('/admin/login', ['email' => 'demo-owner@example.com', 'password' => 'Demo-pass-2026'])->assertRedirect();
        $this->get('/admin/settings/general')->assertOk();   // the Owner sees Settings

        // Read-only: a change is refused and nothing is stored.
        $this->put('/admin/settings/general', ['store_name' => ['en' => 'Hacked'], 'store_email' => 'x@example.com']);
        $this->assertNotSame('Hacked', settings()->trans('general.store_name'));

        // store:admin accepts the demo email as the Owner when DEMO_ROLE=owner.
        $this->artisan('store:admin')
            ->expectsQuestion('Name', 'Owner')
            ->expectsQuestion('Email', 'demo-owner@example.com')
            ->expectsQuestion('New password (min. 8 characters)', 'Demo-pass-2026')
            ->assertSuccessful();
    }
}
