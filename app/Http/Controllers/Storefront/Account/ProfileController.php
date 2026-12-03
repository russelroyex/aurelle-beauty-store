<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The customer's own name, mobile number and e-mail address. */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('storefront.account.profile', ['customer' => $request->user('web')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => $request->filled('phone') ? preg_replace('/[^\d+]/', '', (string) $request->input('phone')) : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)->withoutTrashed()],
            'phone' => ['nullable', 'string', 'regex:/^\+?\d{7,15}$/'],
            // For the birthday reward (Customers → Glow rewards); only when the form asks.
            'birthday' => ['sometimes', 'nullable', 'date', 'before:today', 'after:1900-01-01'],
        ], ['phone.regex' => __('store.checkout.phone_invalid')], [
            'name' => __('store.auth.full_name'),
            'email' => __('store.auth.email'),
            'phone' => __('store.auth.phone'),
            'birthday' => __('store.account.birthday'),
        ]);

        $user->fill($data)->save();

        return redirect(store_route('account.profile'))->with('profile_saved', true);
    }
}
