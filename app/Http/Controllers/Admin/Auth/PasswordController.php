<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\PasswordResetController;
use Illuminate\Http\RedirectResponse;

/** Admin password reset (guests only, rate limited — routes/admin.php). */
class PasswordController extends PasswordResetController
{
    protected function broker(): string
    {
        return 'admins';
    }

    protected function view(string $page): string
    {
        return 'admin.auth.'.$page;
    }

    protected function message(string $key): string
    {
        return __('admin.auth.'.$key);
    }

    protected function afterReset(): RedirectResponse
    {
        return redirect()->route('admin.login')->with('status', __('admin.auth.password_updated'));
    }
}
