<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Console\Command;

/**
 * Create (or reset) the account the demo sign-in panel advertises.
 *
 * The panel on the admin sign-in page shows DEMO_EMAIL and DEMO_PASSWORD; this makes sure
 * an account with exactly those details exists. Its role is DEMO_ROLE: "manager" (default; no
 * Settings) or "owner" (visitors see every screen). Saved keys are always masked, and while
 * DEMO_MODE is on nothing can be saved by anyone.
 *
 * Refuses to run unless DEMO_MODE=true, so it can never add a public account to a real shop.
 */
class DemoAdmin extends Command
{
    protected $signature = 'store:demo-admin';

    protected $description = 'Create the demo admin account shown on the sign-in page';

    public function handle(): int
    {
        if (! config('store.demo')) {
            $this->components->error('Refusing to run: this is not a demo site (DEMO_MODE is not true).');

            return self::FAILURE;
        }

        $email = (string) config('store.demo_email');
        $password = (string) config('store.demo_password');

        if ($email === '' || $password === '') {
            $this->components->error('Set DEMO_EMAIL and DEMO_PASSWORD in .env first.');

            return self::FAILURE;
        }

        $admin = Admin::query()->firstOrNew(['email' => $email]);
        $role = config('store.demo_role') === 'owner' ? AdminRole::Owner : AdminRole::Manager;
        // Never turn the store's Owner into a demo Manager (unless DEMO_ROLE=owner).
        if ($admin->exists && $admin->role === AdminRole::Owner && $role !== AdminRole::Owner) {
            $this->components->error("{$email} is the Owner's account. Set DEMO_EMAIL to a different email for the public demo.");

            return self::FAILURE;
        }
        $existed = $admin->exists;

        $admin->fill([
            'name' => 'Demo',
            'password' => $password,
            'role' => $role,
            'locale' => 'en',
            'is_active' => true,
        ])->save();

        $this->components->info(($existed ? 'Reset' : 'Created')." the demo admin: {$email} ({$role->value}; nothing saves while DEMO_MODE is on)");
        $this->components->info('Sign in at '.url(config('store.admin_path').'/login'));

        return self::SUCCESS;
    }
}
