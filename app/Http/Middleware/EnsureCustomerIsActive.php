<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A customer the admin deactivates is signed out on their next request (as admins are, in
 * AuthorizeAdminArea); a deactivated account cannot sign in again (LoginRequest requires
 * is_active).
 */
class EnsureCustomerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = $request->user('web');
        if ($customer && ! $customer->is_active) {
            auth('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect(store_route('login'))->withErrors(['email' => __('auth.failed')]);
        }

        return $next($request);
    }
}
