<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Create the Owner (full access, Settings included), or change its email/password if you're
 * locked out. Always leaves that account as an active Owner.
 *
 *   php artisan store:admin
 */
class ManageAdmin extends Command
{
    protected $signature = 'store:admin';

    protected $description = 'Create the store admin account, or reset its email and password';

    public function handle(): int
    {
        // The Owner (full access, Settings included); if there is none — for instance the only
        // account became the demo Manager — the first account is made the Owner again.
        $admin = Admin::query()->where('role', \App\Enums\AdminRole::Owner->value)->oldest('id')->first()
            ?? Admin::query()->oldest('id')->first();

        $this->components->info($admin
            ? "Updating the admin account ({$admin->email})."
            : 'Creating the admin account.');

        $name = text('Name', default: $admin->name ?? 'Store Owner', required: true);
        $email = text('Email', default: $admin->email ?? '', required: true);
        $secret = password('New password (min. 8 characters)', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $secret],
            ['name' => ['required', 'max:120'], 'email' => ['required', 'email'], 'password' => [Password::min(8)]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        // The public demo account (DEMO_EMAIL) is a Manager: the Owner needs its own email.
        if (config('store.demo_role') !== 'owner' && filled(config('store.demo_email')) && mb_strtolower($email) === mb_strtolower((string) config('store.demo_email'))) {
            $this->components->error('That is the demo email (DEMO_EMAIL), which is a Manager account. Use another email for the Owner.');

            return self::FAILURE;
        }
        if (Admin::query()->where('email', $email)->when($admin, fn ($q) => $q->whereKeyNot($admin->id))->exists()) {
            $this->components->error("Another admin already uses {$email}.");

            return self::FAILURE;
        }

        $admin ??= new Admin;
        $admin->fill(['name' => $name, 'email' => $email, 'password' => $secret]);
        $admin->forceFill(['role' => \App\Enums\AdminRole::Owner, 'is_active' => true])->save();
        $this->components->info("{$email} is the Owner: full access, including Settings and admin accounts.");

        $this->components->info('Done. Sign in at '.url(config('store.admin_path').'/login'));

        return self::SUCCESS;
    }
}
