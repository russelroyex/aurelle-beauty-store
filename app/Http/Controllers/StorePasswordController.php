<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class StorePasswordController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! settings()->bool('preferences.password_enabled')) {
            return redirect(store_route('home'));
        }

        return view('storefront.password', ['message' => settings()->trans('preferences.password_message')]);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'max:100']]);

        if (! Hash::check($request->input('password'), (string) settings()->get('preferences.password_hash'))) {
            return back()->withErrors(['password' => __('store.password_page.wrong')]);
        }

        $request->session()->regenerate();
        $request->session()->put('store_unlocked', true);

        return redirect()->intended(store_route('home'));
    }
}
