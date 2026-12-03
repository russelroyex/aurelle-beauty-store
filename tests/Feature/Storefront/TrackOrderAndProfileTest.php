<?php

namespace Tests\Feature\Storefront;

use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Track order and the profile page exist for every theme (base views when a theme has none). */
class TrackOrderAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_base_pages_work(): void
    {
        $this->seed([SettingsSeeder::class, CurrencySeeder::class]);

        $this->get('/track-order')->assertOk();
        $this->post('/track-order', ['number' => 'SH-9999', 'email' => 'a@b.com'])->assertOk()->assertSee(__('store.track.not_found'));
        $this->post('/track-order', [])->assertSessionHasErrors(['number', 'email']);

        $this->get('/account/profile')->assertRedirect();
        $this->actingAs(User::factory()->create(), 'web')->get('/account/profile')->assertOk();
    }
}
