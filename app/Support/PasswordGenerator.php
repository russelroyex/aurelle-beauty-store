<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Passwords the shop generates itself (an admin account created with no ADMIN_PASSWORD).
 * Length and symbols: config/auth.php → generated_password.
 */
final class PasswordGenerator
{
    public static function generate(): string
    {
        return Str::password(
            (int) config('auth.generated_password.length', 16),
            symbols: (bool) config('auth.generated_password.symbols', true),
        );
    }
}
