<?php

namespace App\Http\Controllers;

use App\Actions\Auth\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * "Forgot password" and "choose a new password" for admins and customers: written once here.
 * Each side (Admin\Auth, Storefront\Auth) only names its broker, its views and where to go
 * after a reset; the work is App\Actions\Auth\PasswordReset.
 */
abstract class PasswordResetController extends Controller
{
    /** "admins" or "users" (config/auth.php → passwords). */
    abstract protected function broker(): string;

    abstract protected function view(string $page): string;

    abstract protected function message(string $key): string;

    abstract protected function afterReset(): RedirectResponse;

    public function request(): View
    {
        return view($this->view('forgot-password'));
    }

    public function email(Request $request, PasswordReset $passwords): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        $passwords->sendLink($this->broker(), (string) $request->input('email'));

        return back()->with('status', $this->message('reset_link_sent'));
    }

    public function reset(Request $request, string $token): View
    {
        return view($this->view('reset-password'), ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request, PasswordReset $passwords): RedirectResponse
    {
        $request->validate(PasswordReset::rules());
        $status = $passwords->reset($this->broker(), $request->only('email', 'password', 'password_confirmation', 'token'));

        return $status === Password::PASSWORD_RESET
            ? $this->afterReset()
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
