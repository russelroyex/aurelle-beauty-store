{{-- Settings → Shipping: UPS live rates (inside the main form) — see the UPS account form below it. --}}
@php
    $upsTested = filled($values['ups_tested_at'] ?? null);
    $services = (array) ($values['ups_services'] ?? ['08', '65']);
@endphp
<x-admin.form-section :title="__('admin.settings.shipping.ups_title')" :description="__('admin.settings.shipping.ups_text')">
    <div class="flex flex-wrap items-center gap-2 text-[13px]">
        @if (! $ups->isConfigured())
            <x-admin.badge dot="empty">{{ __('admin.credentials.status.not_connected') }}</x-admin.badge>
        @elseif (! $upsTested)
            <x-admin.badge tone="warning" dot="half">{{ __('admin.credentials.status.not_tested') }}</x-admin.badge>
        @else
            <x-admin.badge tone="success" dot="full">{{ __('admin.credentials.status.tested', ['date' => \Illuminate\Support\Carbon::parse($values['ups_tested_at'])->timezone(config('store.display_timezone'))->format('j M Y, H:i')]) }}</x-admin.badge>
        @endif
    </div>
    <x-admin.toggle name="ups_enabled" :label="__('admin.settings.shipping.ups_enabled')" :description="__('admin.settings.shipping.ups_enabled_help')" :checked="$values['ups_enabled'] ?? false" />
    <div>
        <p class="mb-2 text-[13px] font-medium">{{ __('admin.settings.shipping.ups_services') }}</p>
        <div class="flex flex-wrap gap-x-5 gap-y-2 text-[13px]">
            @foreach (\App\Services\Shipping\UpsCarrier::SERVICES as $code => $name)
                <label class="flex items-center gap-2"><input type="checkbox" name="ups_services[]" value="{{ $code }}" class="admin-checkbox" @checked(in_array($code, $services, true))>UPS {{ $name }}</label>
            @endforeach
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        <x-admin.input name="ups_markup" type="number" step="0.1" min="0" :label="__('admin.settings.shipping.ups_markup')" :value="$values['ups_markup'] ?? '0'" prefix="%" dir="ltr" />
        <x-admin.input name="ups_default_kg" type="number" step="0.1" min="0.1" :label="__('admin.settings.shipping.ups_default_kg')" :value="$values['ups_default_kg'] ?? '0.4'" prefix="kg" dir="ltr" :help="__('admin.settings.shipping.ups_default_kg_help')" />
    </div>
    <div class="grid gap-4 sm:grid-cols-4">
        <x-admin.input name="ups_from_line" :label="__('admin.settings.shipping.ups_from_line')" :value="$values['ups_from_line'] ?? ''" maxlength="35" />
        <x-admin.input name="ups_from_city" :label="__('admin.settings.shipping.ups_from_city')" :value="$values['ups_from_city'] ?? 'Dubai'" maxlength="30" />
        <x-admin.input name="ups_from_postcode" :label="__('admin.settings.shipping.ups_from_postcode')" :value="$values['ups_from_postcode'] ?? ''" maxlength="12" dir="ltr" />
        <x-admin.select name="ups_from_country" :label="__('admin.settings.shipping.ups_from_country')" :value="$values['ups_from_country'] ?? 'AE'" :options="$countries" />
    </div>
</x-admin.form-section>
