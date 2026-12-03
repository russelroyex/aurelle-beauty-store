@extends('admin.settings.layout')

@section('title', __('admin.settings.payments.title'))

@section('settings')
    <x-admin.page-header :title="__('admin.settings.payments.title')" :back="route('admin.settings.index')" />

    <form method="POST" action="{{ route('admin.settings.payments.update') }}" x-data="{ dirty: false }" @change="dirty = true" class="space-y-8">
        @csrf
        @method('PUT')

        <x-admin.form-section :title="__('admin.settings.payments.cod_title')" :description="__('admin.settings.payments.cod_text')">
            <x-admin.toggle name="cod_enabled" :label="__('admin.settings.payments.cod_enabled')" :checked="$values['cod_enabled'] ?? true" />
            <div class="max-w-xs">
                <x-admin.input name="cod_fee" type="number" step="0.01" min="0" :label="__('admin.settings.payments.cod_fee')" :value="$values['cod_fee'] ?? '0.00'" :prefix="config('store.base_currency')" dir="ltr" :help="__('admin.settings.payments.cod_fee_help')" />
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.settings.payments.stripe_title')" :description="__('admin.settings.payments.stripe_text')">
            @if (! $stripeConfigured)
                <x-admin.alert tone="warning" :title="__('admin.settings.payments.stripe_missing_title')">
                    {{ __('admin.credentials.stripe_add_below') }}
                </x-admin.alert>
            @else
                <x-admin.alert :tone="$stripeTestMode ? 'warning' : 'success'">
                    {{ $stripeTestMode ? __('admin.settings.payments.stripe_test_mode') : __('admin.settings.payments.stripe_live_mode') }}
                </x-admin.alert>
            @endif
            <x-admin.toggle name="stripe_enabled" :label="__('admin.settings.payments.stripe_enabled')" :description="__('admin.settings.payments.stripe_enabled_help')" :checked="$values['stripe_enabled'] ?? false" />

            <div class="space-y-1.5">
                <p class="text-sm font-medium">{{ __('admin.settings.payments.webhook_title') }}</p>
                <p class="text-[13px] text-muted">{{ __('admin.settings.payments.webhook_text') }}</p>
                <div class="flex items-center gap-2" x-data="{ copied: false }">
                    <code class="min-w-0 flex-1 truncate rounded-lg border border-line bg-canvas px-3 py-2 text-[13px]" dir="ltr">{{ $webhookUrl }}</code>
                    <x-admin.button type="button" variant="secondary" size="sm" data-copy="{{ $webhookUrl }}" x-on:click="navigator.clipboard.writeText($el.dataset.copy); copied = true; setTimeout(() => copied = false, 1500)">
                        <span x-show="! copied">{{ __('admin.media.copy_link') }}</span><span x-show="copied" x-cloak>{{ __('admin.media.copied') }}</span>
                    </x-admin.button>
                </div>
                <p class="text-[13px] {{ $webhookConfigured ? 'text-success-600' : 'text-muted' }}">
                    {{ $webhookConfigured ? __('admin.settings.payments.webhook_ok') : __('admin.settings.payments.webhook_missing') }}
                </p>
            </div>
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.settings.payments.tabby_title')" :description="__('admin.settings.payments.tabby_text', ['currency' => $tabby->currency()])">
            @if (! $tabby->isConfigured())
                <x-admin.alert tone="warning" :title="__('admin.settings.payments.tabby_missing_title')">{{ __('admin.credentials.tabby_add_below') }}</x-admin.alert>
            @elseif ($tabby->rate() === null)
                <x-admin.alert tone="warning">{{ __('admin.settings.payments.tabby_no_rate', ['currency' => $tabby->currency()]) }}</x-admin.alert>
            @else
                <x-admin.alert :tone="$tabby->isTestMode() ? 'warning' : 'success'">{{ $tabby->isTestMode() ? __('admin.settings.payments.stripe_test_mode') : __('admin.settings.payments.stripe_live_mode') }}</x-admin.alert>
            @endif
            <x-admin.toggle name="tabby_enabled" :label="__('admin.settings.payments.tabby_enabled')" :description="__('admin.settings.payments.tabby_enabled_help')" :checked="$values['tabby_enabled'] ?? false" />
            <div class="space-y-1.5">
                <p class="text-sm font-medium">{{ __('admin.settings.payments.webhook_title') }}</p>
                <code class="block truncate rounded-lg border border-line bg-canvas px-3 py-2 text-[13px]" dir="ltr">{{ $tabbyWebhookUrl }}</code>
                <p class="text-[13px] {{ ! empty($values['tabby_webhook_at']) ? 'text-success-600' : 'text-muted' }}">{{ ! empty($values['tabby_webhook_at']) ? __('admin.settings.payments.tabby_webhook_registered') : __('admin.settings.payments.tabby_webhook_text') }}</p>
            </div>
        </x-admin.form-section>


        <x-admin.form-section :title="__('admin.settings.payments.paypal_title')" :description="__('admin.settings.payments.paypal_text', ['currency' => $paypal->currency()])">
            @if (! $paypal->isConfigured())
                <x-admin.alert tone="warning" :title="__('admin.settings.payments.paypal_missing_title')">{{ __('admin.credentials.paypal_add_below') }}</x-admin.alert>
            @elseif ($paypal->rate() === null)
                <x-admin.alert tone="warning">{{ __('admin.settings.payments.tabby_no_rate', ['currency' => $paypal->currency()]) }}</x-admin.alert>
            @else
                <x-admin.alert :tone="$paypal->isTestMode() ? 'warning' : 'success'">{{ $paypal->isTestMode() ? __('admin.settings.payments.paypal_sandbox') : __('admin.settings.payments.stripe_live_mode') }}</x-admin.alert>
            @endif
            <x-admin.toggle name="paypal_enabled" :label="__('admin.settings.payments.paypal_enabled')" :description="__('admin.settings.payments.paypal_enabled_help')" :checked="$values['paypal_enabled'] ?? false" />
            <input type="hidden" name="paypal_mode" value="{{ $values['paypal_mode'] ?? 'sandbox' }}">
            <div class="space-y-1.5">
                <p class="text-sm font-medium">{{ __('admin.settings.payments.webhook_title') }}</p>
                <code class="block truncate rounded-lg border border-line bg-canvas px-3 py-2 text-[13px]" dir="ltr">{{ $paypalWebhookUrl }}</code>
                <p class="text-[13px] {{ filled(config('services.paypal.webhook_id')) ? 'text-success-600' : 'text-muted' }}">{{ filled(config('services.paypal.webhook_id')) ? __('admin.settings.payments.paypal_webhook_registered') : __('admin.settings.payments.paypal_webhook_text') }}</p>
            </div>
        </x-admin.form-section>

        @include('admin.settings._save-bar')
    </form>

    @if ($paypal->isConfigured())
        <form method="POST" action="{{ route('admin.settings.payments.paypal-webhook') }}" class="mt-4">@csrf<x-admin.button variant="secondary" icon="circle-check">{{ __('admin.settings.payments.paypal_webhook_button') }}</x-admin.button></form>
    @endif
    @if ($tabby->isConfigured())
        <form method="POST" action="{{ route('admin.settings.payments.tabby-webhook') }}" class="mt-4">@csrf<x-admin.button variant="secondary" icon="circle-check">{{ __('admin.settings.payments.tabby_webhook_button') }}</x-admin.button></form>
    @endif

    {{-- Stripe account (separate form: keys are saved on their own, encrypted) --}}
    <x-admin.form-section :title="__('admin.credentials.stripe_title')" :description="__('admin.credentials.stripe_text')" class="mt-8" id="stripe-account">
        <form method="POST" action="{{ route('admin.settings.credentials.update', 'stripe') }}" class="space-y-4">
            @csrf @method('PUT')
            @include('admin.settings.partials.credential-field', ['group' => 'stripe', 'field' => 'key', 'label' => __('admin.credentials.stripe_key'), 'placeholder' => 'pk_test_…'])
            @include('admin.settings.partials.credential-field', ['group' => 'stripe', 'field' => 'secret', 'label' => __('admin.credentials.stripe_secret'), 'placeholder' => 'sk_test_…'])
            @include('admin.settings.partials.credential-field', ['group' => 'stripe', 'field' => 'webhook_secret', 'label' => __('admin.credentials.stripe_webhook'), 'placeholder' => 'whsec_…'])
            <p class="text-xs text-muted">{{ __('admin.credentials.stripe_help') }}</p>
            <div class="flex flex-wrap items-center gap-2 border-t border-line pt-4">
                <x-admin.button>{{ __('admin.credentials.save') }}</x-admin.button>
            </div>
        </form>
        @if ($stripeConfigured)
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.settings.credentials.test', 'stripe') }}">@csrf<x-admin.button variant="secondary" icon="circle-check">{{ __('admin.credentials.test') }}</x-admin.button></form>
                <form method="POST" action="{{ route('admin.settings.credentials.forget', 'stripe') }}" x-data @submit="if (! confirm(@js(__('admin.credentials.remove_confirm')))) $event.preventDefault()">
                    @csrf @method('DELETE')<x-admin.button variant="ghost" class="text-danger-600">{{ __('admin.credentials.remove') }}</x-admin.button>
                </form>
            </div>
        @endif
    </x-admin.form-section>


    {{-- PayPal account (separate form: keys are saved on their own, encrypted) --}}
    <x-admin.form-section :title="__('admin.credentials.paypal_title')" :description="__('admin.credentials.paypal_text')" class="mt-8" id="paypal-account">
        <form method="POST" action="{{ route('admin.settings.credentials.update', 'paypal') }}" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label for="paypal-mode" class="mb-1 block text-[13px] font-medium">{{ __('admin.credentials.mode') }}</label>
                <select id="paypal-mode" name="mode" class="admin-field max-w-xs">
                    @foreach (['sandbox', 'live'] as $mode)<option value="{{ $mode }}" @selected(($values['paypal_mode'] ?? 'sandbox') === $mode)>{{ __('admin.credentials.paypal_modes.'.$mode) }}</option>@endforeach
                </select>
            </div>
            @include('admin.settings.partials.credential-field', ['group' => 'paypal', 'field' => 'client_id', 'label' => __('admin.credentials.paypal_client_id'), 'placeholder' => 'AUv8rr…'])
            @include('admin.settings.partials.credential-field', ['group' => 'paypal', 'field' => 'secret', 'label' => __('admin.credentials.paypal_secret'), 'placeholder' => 'EGnHDx…'])
            @include('admin.settings.partials.credential-field', ['group' => 'paypal', 'field' => 'webhook_id', 'label' => __('admin.credentials.paypal_webhook_id'), 'placeholder' => '7XW12…'])
            <p class="text-xs text-muted">{{ __('admin.credentials.paypal_help') }}</p>
            <div class="flex flex-wrap items-center gap-2 border-t border-line pt-4"><x-admin.button>{{ __('admin.credentials.save') }}</x-admin.button></div>
        </form>
        @if ($paypal->isConfigured())
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.settings.credentials.test', 'paypal') }}">@csrf<x-admin.button variant="secondary" icon="circle-check">{{ __('admin.credentials.test') }}</x-admin.button></form>
                <form method="POST" action="{{ route('admin.settings.credentials.forget', 'paypal') }}" x-data @submit="if (! confirm(@js(__('admin.credentials.remove_confirm')))) $event.preventDefault()">
                    @csrf @method('DELETE')<x-admin.button variant="ghost" class="text-danger-600">{{ __('admin.credentials.remove') }}</x-admin.button>
                </form>
            </div>
        @endif
    </x-admin.form-section>

    {{-- Tabby account (separate form: keys are saved on their own, encrypted) --}}
    <x-admin.form-section :title="__('admin.credentials.tabby_title')" :description="__('admin.credentials.tabby_text')" class="mt-8" id="tabby-account">
        <form method="POST" action="{{ route('admin.settings.credentials.update', 'tabby') }}" class="space-y-4">
            @csrf @method('PUT')
            @include('admin.settings.partials.credential-field', ['group' => 'tabby', 'field' => 'public_key', 'label' => __('admin.credentials.tabby_public_key'), 'placeholder' => 'pk_test_…'])
            @include('admin.settings.partials.credential-field', ['group' => 'tabby', 'field' => 'secret_key', 'label' => __('admin.credentials.tabby_secret_key'), 'placeholder' => 'sk_test_…'])
            @include('admin.settings.partials.credential-field', ['group' => 'tabby', 'field' => 'merchant_code', 'label' => __('admin.credentials.tabby_merchant_code'), 'placeholder' => 'yourstore_ae'])
            @include('admin.settings.partials.credential-field', ['group' => 'tabby', 'field' => 'webhook_secret', 'label' => __('admin.credentials.tabby_webhook_secret'), 'placeholder' => ''])
            <p class="text-xs text-muted">{{ __('admin.credentials.tabby_help') }}</p>
            <div class="flex flex-wrap items-center gap-2 border-t border-line pt-4"><x-admin.button>{{ __('admin.credentials.save') }}</x-admin.button></div>
        </form>
        @if ($tabby->isConfigured())
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.settings.credentials.test', 'tabby') }}">@csrf<x-admin.button variant="secondary" icon="circle-check">{{ __('admin.credentials.test') }}</x-admin.button></form>
                <form method="POST" action="{{ route('admin.settings.credentials.forget', 'tabby') }}" x-data @submit="if (! confirm(@js(__('admin.credentials.remove_confirm')))) $event.preventDefault()">
                    @csrf @method('DELETE')<x-admin.button variant="ghost" class="text-danger-600">{{ __('admin.credentials.remove') }}</x-admin.button>
                </form>
            </div>
        @endif
    </x-admin.form-section>
@endsection
