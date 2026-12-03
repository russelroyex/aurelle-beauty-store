<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Auth\SocialSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/** "Sign in with Google / Apple" buttons on the sign-in and create-account pages. */
class SocialLoginController extends Controller
{
    public function redirect(string $provider, SocialSignIn $social, Request $request): RedirectResponse
    {
        abort_unless($social->enabled($provider), 404);
        if (Auth::guard('web')->check()) {
            return redirect(store_route('account.dashboard'));
        }
        $nonce = Str::random(40);
        // The nonce is also kept in the session, so a sign-in started on another device can't be finished here.
        $request->session()->put('social_nonce', $nonce);

        return redirect()->away($social->authorizeUrl($provider, $nonce));
    }

    public function google(Request $request, SocialSignIn $social): RedirectResponse
    {
        return $this->finish('google', $request, $social, (string) $request->query('state'), (string) $request->query('code'));
    }

    /** Apple posts back from its own site (form_post), so this route has no CSRF token: see routes/web.php. */
    public function apple(Request $request, SocialSignIn $social): RedirectResponse
    {
        $name = trim(implode(' ', (array) (json_decode((string) $request->input('user'), true)['name'] ?? [])));

        return $this->finish('apple', $request, $social, (string) $request->input('state'), (string) $request->input('code'), $name ?: null);
    }

    private function finish(string $provider, Request $request, SocialSignIn $social, string $state, string $code, ?string $name = null): RedirectResponse
    {
        abort_unless($social->enabled($provider), 404);

        try {
            $data = $social->state($provider, $state);
            app()->setLocale(in_array($data['l'] ?? 'en', array_keys((array) config('store.all_locales')), true) ? $data['l'] : 'en');
            // Google comes back with the session (same-site GET); Apple's POST arrives without it.
            if ($request->hasSession() && $request->session()->has('social_nonce') && ! hash_equals((string) $request->session()->pull('social_nonce'), (string) $data['n'])) {
                throw new \RuntimeException('This sign-in was started elsewhere.');
            }
            if ($code === '' || $request->has('error')) {
                return redirect(store_route('login'));
            }
            $user = $social->user($provider, $social->identity($provider, $code, (string) $data['n']), $name);
        } catch (Throwable $e) {
            report($e);

            return redirect(store_route('login'))->with('error', __('store.auth.social_failed', ['provider' => ucfirst($provider)]));
        }

        Auth::guard('web')->login($user, remember: true);
        $request->session()->regenerate();

        return redirect(store_route('account.dashboard'));
    }
}
