<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only admin, for a public demo.
 *
 * Switched on with DEMO_MODE=true. Visitors can open every screen and see real data, but
 * nothing they do is saved: anything that writes is turned back with a message. Signing in
 * and out still work, or nobody could get in at all.
 *
 * Off by default, so a shop that buys this runs with a normal admin and never sees it.
 */
class DemoMode
{
    /** Writes that must keep working, or the demo is unusable. */
    private const ALLOWED = [
        'admin.login',            // signing in
        'admin.login.store',
        'admin.logout',
        'admin.locale.update',    // switching the admin's language
        'admin.online-store.preview.start',
        'admin.online-store.preview.stop',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('store.demo')) {
            return $next($request);
        }

        if ($request->isMethodSafe() || in_array($request->route()?->getName(), self::ALLOWED, true)) {
            return $next($request);
        }

        $message = __('admin.demo.blocked');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return back()->with('error', $message);
    }
}
