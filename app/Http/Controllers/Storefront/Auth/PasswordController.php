<?php

namespace App\Http\Controllers\Storefront\Auth;

use App\Http\Controllers\PasswordResetController;
use Illuminate\Http\RedirectResponse;

/** Customer password reset (guests only, rate limited — routes/storefront.php). */
class PasswordController extends PasswordResetController
{
    protected function broker(): string
    {
        return 'users';
    }

    protected function view(string $page): string
    {
        return 'storefront.auth.'.$page;
    }

    protected function message(string $key): string
    {
        return __('store.auth.'.$key);
    }

    protected function afterReset(): RedirectResponse
    {
        return redirect(store_route('login'))->with('status', __('store.auth.password_updated'));
    }
}
