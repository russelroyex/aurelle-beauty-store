<?php

namespace App\Actions\Auth;

use Illuminate\Auth\Events\PasswordReset as PasswordResetEvent;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Password reset for admins and customers alike — one implementation, given the broker
 * ("admins" or "users", config/auth.php → passwords).
 *
 * - sendLink(): emails a reset link. The answer to the visitor is the same whether or not the
 *   email exists (accounts cannot be discovered); one email per address per 5 minutes.
 * - reset(): the broker checks that the token was issued for the account of the email in the
 *   form and has not expired (60 minutes); the new password is saved, the token removed (the
 *   link works once) and the "remember me" token rotated.
 */
final class PasswordReset
{
    /** The two password brokers (config/auth.php → passwords). */
    public const BROKERS = ['admins', 'users'];

    private function broker(string $broker): \Illuminate\Contracts\Auth\PasswordBroker
    {
        if (! in_array($broker, self::BROKERS, true)) {
            throw new \InvalidArgumentException("Unknown password broker [{$broker}].");
        }

        return Password::broker($broker);
    }

    /** Validation rules for the "choose a new password" form. */
    public static function rules(): array
    {
        return [
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ];
    }

    /** @param  'admins'|'users'  $broker */
    public function sendLink(string $broker, string $email): void
    {
        $this->broker($broker)->sendResetLink(['email' => $email]);
    }

    /** @return string The broker status (Password::PASSWORD_RESET on success). */
    /** @param  'admins'|'users'  $broker */
    public function reset(string $broker, array $credentials): string
    {
        $passwords = $this->broker($broker);

        return $passwords->reset($credentials, function (CanResetPassword $account, string $password) use ($passwords) {
            $account->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $passwords->deleteToken($account);   // the link is spent
            event(new PasswordResetEvent($account));
        });
    }
}
