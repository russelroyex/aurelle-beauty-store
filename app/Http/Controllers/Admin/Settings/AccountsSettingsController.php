<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Admin\AdminController;
use App\Services\Auth\SocialSignIn;
use App\Services\Settings\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Settings → Customer accounts: "Sign in with Google / Apple" (keys in the forms below, saved
 * encrypted by CredentialsController) and the contact buttons the storefront shows (live chat,
 * video consultation, more social links). Settings groups "accounts" and "contact".
 */
class AccountsSettingsController extends AdminController
{
    public function edit(SettingsService $settings, SocialSignIn $social): View
    {
        return view('admin.settings.accounts', [
            'accounts' => $settings->group('accounts'),
            'contact' => $settings->group('contact'),
            'googleCallback' => $social->callbackUrl('google'),
            'appleCallback' => $social->callbackUrl('apple'),
        ]);
    }

    public function update(Request $request, SettingsService $settings): RedirectResponse
    {
        $data = $request->validate([
            'live_chat_url' => ['nullable', 'url:https', 'max:255'],
            'video_url' => ['nullable', 'url:https', 'max:255'],
            'reply_note.*' => ['nullable', 'string', 'max:60'],
            'youtube_url' => ['nullable', 'url:https', 'max:255'],
            'pinterest_url' => ['nullable', 'url:https', 'max:255'],
        ]);

        foreach (['google', 'apple'] as $provider) {
            if ($request->boolean($provider.'_enabled') && blank(config("services.{$provider}.client_id"))) {
                return back()->withErrors([$provider.'_enabled' => __('admin.accounts.needs_keys', ['provider' => ucfirst($provider)])])->withInput();
            }
        }

        $settings->setMany('accounts', ['google_enabled' => $request->boolean('google_enabled'), 'apple_enabled' => $request->boolean('apple_enabled')]);
        $settings->setMany('contact', [
            'live_chat_url' => $data['live_chat_url'] ?? null, 'video_url' => $data['video_url'] ?? null,
            'reply_note' => array_filter($data['reply_note'] ?? []),
            'youtube_url' => $data['youtube_url'] ?? null, 'pinterest_url' => $data['pinterest_url'] ?? null,
        ]);

        return back()->with('success', __('admin.settings.saved'));
    }
}
