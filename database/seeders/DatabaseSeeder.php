<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed
     *
     * Safe to run more than once: every seeder updates existing rows instead of duplicating them.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            SettingsSeeder::class,
            CurrencySeeder::class,
            MenuSeeder::class,
            // A theme brings its own catalog, pages and menus; otherwise the Demo Store demo.
            ...((array) (config('store.themes.'.config('store.theme').'.seeder') ?: [CatalogSeeder::class, ContentSeeder::class])),
            DemoCustomerSeeder::class,
        ]);

        // A public demo (DEMO_MODE=true): the sign-in shown on the admin login page
        // (DEMO_EMAIL / DEMO_PASSWORD) is created with the store.
        if (config('store.demo') && filled(config('store.demo_email')) && filled(config('store.demo_password'))) {
            \Illuminate\Support\Facades\Artisan::call('store:demo-admin');
        }
    }
}
