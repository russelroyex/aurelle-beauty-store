<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * "Sign in with Google" and "Sign in with Apple" (Settings → Customer accounts).
 *
 * The sign-in page sends the customer to Google or Apple with a state that carries a nonce,
 * the time and the language, encrypted with APP_KEY. When they come back, the code is
 * exchanged for an ID token directly with Google or Apple over TLS; the token's audience and
 * nonce are checked before anyone is signed in. An e-mail that already has an account is
 * linked to it (only a verified e-mail); otherwise a new account is created.
 */
class SocialSignIn
{
    public function enabled(string $provider): bool
    {
        return settings()->bool('accounts.'.$provider.'_enabled') && match ($provider) {
            'google' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            'apple' => filled(config('services.apple.client_id')) && filled(config('services.apple.team_id')) && filled(config('services.apple.key_id')) && filled(config('services.apple.private_key')),
            default => false,
        };
    }

    public function callbackUrl(string $provider): string
    {
        return $provider === 'apple' ? route('auth.apple.callback') : url('/auth/google/callback');
    }

    /** Where to send the customer to sign in. */
    public function authorizeUrl(string $provider, string $nonce): string
    {
        $state = Crypt::encryptString(json_encode(['n' => $nonce, 't' => time(), 'l' => app()->getLocale(), 'p' => $provider]));

        return $provider === 'google'
            ? 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
                'client_id' => config('services.google.client_id'), 'redirect_uri' => $this->callbackUrl('google'),
                'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $state, 'nonce' => $nonce, 'prompt' => 'select_account',
            ])
            : 'https://appleid.apple.com/auth/authorize?'.http_build_query([
                'client_id' => config('services.apple.client_id'), 'redirect_uri' => $this->callbackUrl('apple'),
                'response_type' => 'code', 'response_mode' => 'form_post', 'scope' => 'name email', 'state' => $state, 'nonce' => $nonce,
            ]);
    }

    /** The state sent back, decrypted and checked (10 minutes at most). @return array{n: string, l: string} */
    public function state(string $provider, ?string $state): array
    {
        try {
            $data = json_decode(Crypt::decryptString((string) $state), true);
        } catch (\Throwable) {
            throw new RuntimeException('Invalid sign-in state.');
        }
        if (! is_array($data) || ($data['p'] ?? null) !== $provider || time() - (int) ($data['t'] ?? 0) > 600) {
            throw new RuntimeException('The sign-in took too long or was not started here.');
        }

        return $data;
    }

    /**
     * Exchange the code and return the person's details.
     *
     * @return array{id: string, email: string, verified: bool, name: ?string}
     */
    public function identity(string $provider, string $code, string $nonce): array
    {
        $response = Http::asForm()->timeout(15)->post($provider === 'google' ? 'https://oauth2.googleapis.com/token' : 'https://appleid.apple.com/auth/token', [
            'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $this->callbackUrl($provider),
            'client_id' => config("services.{$provider}.client_id"),
            'client_secret' => $provider === 'google' ? config('services.google.client_secret') : $this->appleSecret(),
        ]);
        $token = (string) $response->json('id_token');
        if ($response->failed() || $token === '') {
            throw new RuntimeException(ucfirst($provider).' did not confirm the sign-in.');
        }

        // Received straight from the provider over TLS (OpenID Connect § 3.1.3.7): the claims are checked, not the signature.
        $claims = json_decode(base64_decode(strtr(explode('.', $token)[1] ?? '', '-_', '+/')), true) ?: [];
        $issuer = $provider === 'google' ? ['https://accounts.google.com', 'accounts.google.com'] : ['https://appleid.apple.com'];
        if (! in_array($claims['iss'] ?? '', $issuer, true) || ($claims['aud'] ?? '') !== config("services.{$provider}.client_id")
            || ! hash_equals($nonce, (string) ($claims['nonce'] ?? '')) || (int) ($claims['exp'] ?? 0) < time() || empty($claims['sub']) || empty($claims['email'])) {
            throw new RuntimeException('The sign-in could not be verified.');
        }

        return [
            'id' => (string) $claims['sub'],
            'email' => mb_strtolower((string) $claims['email']),
            'verified' => in_array($claims['email_verified'] ?? false, [true, 'true'], true),
            'name' => $claims['name'] ?? null,
        ];
    }

    /** The account for this person: by provider id, else by verified e-mail, else a new one. */
    public function user(string $provider, array $identity, ?string $name = null): User
    {
        $column = $provider.'_id';
        $user = User::query()->where($column, $identity['id'])->first();

        if (! $user && $identity['verified']) {
            $user = User::query()->where('email', $identity['email'])->first();
            $user?->forceFill([$column => $identity['id']])->save();
        }

        if (! $user) {
            if (User::withTrashed()->where('email', $identity['email'])->exists()) {
                throw new RuntimeException(__('store.auth.social_email_taken'));
            }
            $user = User::create([
                'name' => mb_substr(trim((string) ($name ?: $identity['name'] ?: Str::before($identity['email'], '@'))), 0, 100),
                'email' => $identity['email'], 'locale' => app()->getLocale(),
                'password' => \App\Support\PasswordGenerator::generate(),
            ]);
            $user->forceFill([$column => $identity['id'], 'email_verified_at' => $identity['verified'] ? now() : null])->save();
            event(new Registered($user));
        }

        if (! $user->is_active) {
            throw new RuntimeException(__('store.auth.inactive'));
        }

        return $user;
    }

    /** Apple's client secret: a short-lived ES256 token signed with the .p8 key. */
    private function appleSecret(): string
    {
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $head = $b64(json_encode(['alg' => 'ES256', 'kid' => config('services.apple.key_id')]));
        $body = $b64(json_encode(['iss' => config('services.apple.team_id'), 'iat' => time(), 'exp' => time() + 600, 'aud' => 'https://appleid.apple.com', 'sub' => config('services.apple.client_id')]));
        $key = openssl_pkey_get_private(str_replace('\n', "\n", (string) config('services.apple.private_key')));
        if (! $key || ! openssl_sign($head.'.'.$body, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('The Apple private key could not be read.');
        }

        return $head.'.'.$body.'.'.$b64(self::derToRaw($der));
    }

    /** OpenSSL gives an ASN.1 DER signature; JWT wants R and S side by side (64 bytes). */
    private static function derToRaw(string $der): string
    {
        $offset = 3 + (ord($der[1]) > 0x80 ? ord($der[1]) - 0x80 : 0);
        $rLen = ord($der[$offset]);
        $r = substr($der, $offset + 1, $rLen);
        $sLen = ord($der[$offset + 2 + $rLen]);
        $s = substr($der, $offset + 3 + $rLen, $sLen);

        return str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT).str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    }
}
