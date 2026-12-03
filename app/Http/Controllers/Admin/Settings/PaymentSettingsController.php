<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Admin\AdminController;
use App\Http\Requests\Admin\Settings\PaymentSettingsRequest;
use App\Services\Payments\StripeGateway;
use App\Services\Settings\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentSettingsController extends AdminController
{
    public function edit(SettingsService $settings, StripeGateway $stripe): View
    {
        return view('admin.settings.payments', [
            'values' => $settings->group('payments'),
            'stripeConfigured' => $stripe->isConfigured(),
            'stripeTestMode' => $stripe->isTestMode(),
            'webhookConfigured' => filled(config('services.stripe.webhook_secret')),
            'webhookUrl' => route('webhooks.stripe'),
            'tabby' => app(\App\Services\Payments\TabbyGateway::class),
            'tabbyWebhookUrl' => route('webhooks.tabby'),
            'paypal' => app(\App\Services\Payments\PayPalGateway::class),
            'paypalWebhookUrl' => route('webhooks.paypal'),
        ]);
    }

    /** Ask Tabby to send payment updates to this store's webhook. */
    public function registerTabbyWebhook(\App\Services\Payments\TabbyGateway $tabby): RedirectResponse
    {
        if (! $tabby->isConfigured() || blank(config('services.tabby.webhook_secret'))) {
            return back()->with('error', __('admin.settings.payments.tabby_webhook_needs_keys'));
        }
        try {
            $tabby->registerWebhook(route('webhooks.tabby'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        app(SettingsService::class)->setMany('payments', ['tabby_webhook_at' => now()->toIso8601String()]);

        return back()->with('success', __('admin.settings.payments.tabby_webhook_done'));
    }

    /** Ask PayPal to send payment updates to this store's webhook, and keep the id it gives. */
    public function registerPayPalWebhook(\App\Services\Payments\PayPalGateway $paypal, \App\Services\Settings\Credentials $credentials): RedirectResponse
    {
        if (! $paypal->isConfigured()) {
            return back()->with('error', __('admin.settings.payments.paypal_needs_keys'));
        }

        try {
            $id = $paypal->registerWebhook(route('webhooks.paypal'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $credentials->save('paypal', ['webhook_id' => $id]);

        return back()->with('success', __('admin.settings.payments.paypal_webhook_done'));
    }

    public function update(PaymentSettingsRequest $request, SettingsService $settings): RedirectResponse
    {
        $settings->setMany('payments', $request->validated() + ['reviewed_at' => now()->toIso8601String()]);

        return back()->with('success', __('admin.settings.saved'));
    }
}
