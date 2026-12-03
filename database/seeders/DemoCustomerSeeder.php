<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoCustomerSeeder extends Seeder
{
    public function run(): void
    {
        // Not on a real shop; on a public demo (DEMO_MODE=true) the demo customer is listed in README.md.
        if (app()->isProduction() && ! config('store.demo')) {
            return;
        }

        User::firstOrCreate(['email' => 'customer@example.com'], [
            'name' => 'Mariam Al Hashimi',
            'phone' => '+971501234567',
            'locale' => 'en',
            'password' => 'Demo-Shopper-2026!',   // demo only; delete the demo customer before going live
            'email_verified_at' => now(),
        ]);
    }
}
