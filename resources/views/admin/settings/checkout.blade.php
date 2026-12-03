@extends('admin.settings.layout')

@section('title', __('admin.settings.checkout.title'))

@section('settings')
    <x-admin.page-header :title="__('admin.settings.checkout.title')" :back="route('admin.settings.index')" />

    <form method="POST" action="{{ route('admin.settings.checkout.update') }}" x-data="{ dirty: false }" @change="dirty = true" class="space-y-8">
        @csrf
        @method('PUT')

        <x-admin.form-section :title="__('admin.settings.checkout.accounts_title')" :description="__('admin.settings.checkout.accounts_text')">
            <x-admin.toggle name="guest_checkout" :label="__('admin.settings.checkout.guest_checkout')" :description="__('admin.settings.checkout.guest_checkout_help')" :checked="$values['guest_checkout'] ?? true" />
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.settings.checkout.form_title')" :description="__('admin.settings.checkout.form_text')">
            <x-admin.toggle name="require_phone" :label="__('admin.settings.checkout.require_phone')" :description="__('admin.settings.checkout.require_phone_help')" :checked="$values['require_phone'] ?? true" />
            <x-admin.toggle name="order_notes" :label="__('admin.settings.checkout.order_notes')" :description="__('admin.settings.checkout.order_notes_help')" :checked="$values['order_notes'] ?? true" />
            <x-admin.toggle name="marketing_opt_in" :label="__('admin.settings.checkout.marketing_opt_in')" :description="__('admin.settings.checkout.marketing_opt_in_help')" :checked="$values['marketing_opt_in'] ?? true" />
        </x-admin.form-section>

        {{-- Countries for addresses at checkout and in the address book. --}}
        @php $chosen = $values['countries'] ?? \App\Support\Countries::DEFAULT; @endphp
        <x-admin.form-section :title="__('admin.settings.checkout.countries_title')" :description="__('admin.settings.checkout.countries_text')">
            <div x-data="{ q: '', picked: @js(array_values((array) $chosen)) }" class="space-y-3">
                <input type="hidden" name="countries" value="">
                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" x-model="q" class="admin-field max-w-xs" placeholder="{{ __('admin.settings.checkout.countries_find') }}" aria-label="{{ __('admin.settings.checkout.countries_find') }}">
                    <span class="text-[13px] text-muted" x-text="picked.length ? @js(__('admin.settings.checkout.countries_count')).replace(':count', picked.length) : @js(__('admin.settings.checkout.countries_all'))"></span>
                    <button type="button" class="text-[13px] text-ink underline" x-on:click="picked = []">{{ __('admin.settings.checkout.countries_clear') }}</button>
                </div>
                <div class="grid max-h-72 gap-1 overflow-y-auto rounded-lg border border-line p-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach (\App\Support\Countries::all() as $code => $name)
                        <label class="flex items-center gap-2 rounded-md px-2 py-1 text-sm hover:bg-canvas" x-show="! q || @js(mb_strtolower($name.' '.$code)).includes(q.toLowerCase())">
                            <input type="checkbox" name="countries[]" value="{{ $code }}" x-model="picked" class="admin-checkbox"> {{ $name }}
                        </label>
                    @endforeach
                </div>
            </div>
        </x-admin.form-section>

        @include('admin.settings._save-bar')
    </form>
@endsection
