<?php

use App\Models\Admin;
use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Guards
    |--------------------------------------------------------------------------
    |
    | "web" is used by storefront customers, "admin" by the store owner.
    | They are completely separate: a customer session can never reach
    | the admin panel, whatever permissions or data it carries.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        'admins' => [
            'driver' => 'eloquent',
            'model' => Admin::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 300,   // one reset email per address every 5 minutes (same for admins and customers: a reset still needs the emailed link)
        ],

        'admins' => [
            'provider' => 'admins',
            'table' => 'admin_password_reset_tokens',
            'expire' => 30,
            'throttle' => 300,   // one reset email per address every 5 minutes (same for admins and customers: a reset still needs the emailed link)
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),


    /*
    | Sign-in lockout (App\Http\Requests\Concerns\AuthenticatesWithThrottle): wrong passwords
    | allowed for one email from one IP, how long it is then locked, and the hourly limit for
    | an email from any IP.
    */
    // A password the installer generates (empty ADMIN_PASSWORD when seeding): length, symbols.
    'generated_password' => [
        'length' => 16,
        'symbols' => true,
    ],

    'login' => [
        'max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 3),
        'lockout_seconds' => (int) env('LOGIN_LOCKOUT_SECONDS', 900),
        'max_attempts_per_email' => (int) env('LOGIN_MAX_ATTEMPTS_PER_EMAIL', 10),
    ],

];
