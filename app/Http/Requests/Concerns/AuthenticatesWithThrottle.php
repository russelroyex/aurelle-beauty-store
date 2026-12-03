<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Email/password login with brute-force protection (5 attempts per email + IP).
 * Used by both the storefront and the admin login requests.
 */
trait AuthenticatesWithThrottle
{
    abstract protected function guardName(): string;

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->only('email', 'password');

        if (! Auth::guard($this->guardName())->attempt($credentials + $this->extraCredentials(), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), $this->limit('lockout_seconds', 900));
            RateLimiter::hit($this->emailThrottleKey(), 3600);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->emailThrottleKey());
    }

    /** Extra columns that must match, e.g. ['is_active' => true]. */
    protected function extraCredentials(): array
    {
        return [];
    }

    /**
     * Brute-force protection, two locks:
     * - 3 wrong passwords for an email from one address → locked for 15 minutes;
     * - 10 wrong passwords for an email from any addresses within an hour → locked too, so
     *   rotating IP addresses does not help.
     */
    /** The limits (config/auth.php → login): 3 tries, 15 minutes, 10 per email per hour. */
    private function limit(string $key, int $default): int
    {
        return (int) config('auth.login.'.$key, $default);
    }

    /** The email, keyed with the app key (HMAC), so stored throttle keys reveal nothing. */
    private function emailFingerprint(): string
    {
        return hash_hmac('sha256', Str::lower((string) $this->string('email')), (string) config('app.key'));
    }

    protected function ensureIsNotRateLimited(): void
    {
        $byAddress = RateLimiter::tooManyAttempts($this->throttleKey(), $this->limit('max_attempts', 3));
        $byEmail = RateLimiter::tooManyAttempts($this->emailThrottleKey(), $this->limit('max_attempts_per_email', 10));
        if (! $byAddress && ! $byEmail) {
            return;
        }

        event(new Lockout($this));

        $seconds = max(RateLimiter::availableIn($this->throttleKey()), $byEmail ? RateLimiter::availableIn($this->emailThrottleKey()) : 0);

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /** The same email from any address (see ensureIsNotRateLimited). */
    public function emailThrottleKey(): string
    {
        return 'login-email:'.$this->guardName().':'.$this->emailFingerprint();
    }

    public function throttleKey(): string
    {
        // A hash, not a transliteration: two different addresses can never collide onto
        // one another's rate limit, whatever alphabet they are written in.
        return $this->emailFingerprint().'|'.$this->ip();
    }
}
