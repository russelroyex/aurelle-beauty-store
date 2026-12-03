@extends('admin.settings.layout')

@section('title', __('admin_demo.title'))

{{--
    Settings → Demo data (store owner only; not on a public demo).
    $counts:      DemoDataRemoval::counts()
    $status:      DemoDataRun::status() — the run in progress or the last one
    $canImport:   the theme has a demo shop to import
    $importItems: what it can import (catalogue, content, history)
    $hasProducts: the store has products (the demo products can only go into an empty catalogue)
--}}
@section('settings')
    <x-admin.page-header :title="__('admin_demo.title')" :back="route('admin.settings.index')" :subtitle="__('admin_demo.subtitle')" />

    @php
        $number = fn (string $key) => number_format($counts[$key] ?? 0);
        $groupCount = [
            'products' => __('admin_demo.counts.products', ['products' => $number('products'), 'categories' => $number('categories')]),
            'pictures' => $number('pictures'),
            'orders' => $number('orders'),
            'customers' => __('admin_demo.counts.customers', ['count' => $number('customers'), 'reviews' => $number('reviews')]),
            'marketing' => $number('marketing'),
            'journal' => $number('journal'),
            'statistics' => $number('statistics'),
            'content' => __('admin_demo.counts.content', ['pages' => $number('pages'), 'banners' => $number('banners'), 'menus' => $number('menus')]),
        ];
        $statusJson = json_encode($status);
    @endphp

    <div x-data="demoData" data-status="{{ $statusJson }}" data-step-url="{{ route('admin.settings.demo-data.step') }}" data-redirected="{{ __('admin_demo.redirected') }}">
        {{-- Where the current (or last) run has got to. --}}
        <div x-show="status.action" x-cloak class="mt-6 rounded-xl bg-surface p-4 shadow-card" role="status" aria-live="polite" data-demo-progress>
            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-[13px]">
                <span class="font-medium text-ink-strong"
                      x-text="status.error ? @js(__('admin_demo.failed', ['error' => ''])) + status.error
                            : (status.finished ? (status.action === 'remove' ? @js(__('admin_demo.done_remove')) : @js(__('admin_demo.done_import')))
                            : (status.action === 'remove' ? @js(__('admin_demo.running_remove')) : @js(__('admin_demo.running_import'))))"></span>
                <span class="text-muted" x-text="status.note"></span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-black/10">
                <div class="h-full rounded-full transition-[width] duration-300" :class="status.error ? 'bg-danger-600' : (status.finished ? 'bg-success-600' : 'bg-ink-strong')" :style="{ width: (status.finished && !status.error ? 100 : status.percent) + '%' }"></div>
            </div>
            <p x-show="status.backup" class="mt-2 text-xs text-muted" x-text="@js(__('admin_demo.backup_made', ['file' => ''])) + status.backup"></p>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-admin.button type="button" size="sm" variant="secondary" x-show="!status.finished && !busy" x-on:click="loop()">{{ __('admin_demo.resume') }}</x-admin.button>
                <x-admin.button size="sm" variant="secondary" :href="route('admin.settings.demo-data.edit')" x-show="status.finished && !busy">{{ __('admin_demo.reload') }}</x-admin.button>
            </div>
            <p x-show="!status.finished && !busy" class="mt-2 text-xs text-warning-700">{{ __('admin_demo.stopped') }}</p>
        </div>
        <x-admin.alert tone="danger" class="mt-6" x-show="error" x-cloak><span x-text="error"></span></x-admin.alert>

        {{-- Remove --}}
        <x-admin.form-section id="remove" :title="__('admin_demo.remove_title')" :description="__('admin_demo.remove_text')" class="mt-8">
            <form method="POST" action="{{ route('admin.settings.demo-data.remove') }}" x-on:submit.prevent="start($event)" class="space-y-4">
                @csrf
                <ul class="-mx-4 -mt-4 divide-y divide-line border-b border-line">
                    @foreach (\App\Services\Demo\DemoDataRemoval::available() as $group)
                        <li>
                            <label class="flex cursor-pointer items-start gap-3 px-4 py-3">
                                <input type="checkbox" name="groups[]" value="{{ $group }}" class="mt-0.5 size-4 shrink-0 rounded border-line-strong accent-brand-600"
                                       @checked(in_array($group, \App\Services\Demo\DemoDataRemoval::defaults(), true)) data-group="{{ $group }}">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[13px] font-medium text-ink-strong">{{ __('admin_demo.groups.'.$group) }}</span>
                                    <span class="block text-xs text-muted">{{ __('admin_demo.groups_help.'.$group) }}</span>
                                    @if ($group === 'content')
                                        <span class="mt-1 block text-xs text-warning-700">{{ __('admin_demo.content_note') }}</span>
                                    @endif
                                </span>
                                <span class="shrink-0 text-xs font-medium tabular-nums text-ink-soft" data-count="{{ $group }}">{{ $groupCount[$group] }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>

                <div class="flex gap-2 rounded-lg bg-subdued p-3 text-xs text-ink-soft">
                    <x-icon name="shield-check" class="size-4 shrink-0 text-success-700" />
                    <div class="space-y-1"><p>{{ __('admin_demo.kept') }}</p><p>{{ __('admin_demo.backup_note') }}</p></div>
                </div>

                <div>
                    <label for="demo-confirm" class="mb-1 block text-[13px] font-medium">{{ __('admin_demo.confirm_label') }}</label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input id="demo-confirm" name="confirm" type="text" dir="ltr" autocomplete="off" class="admin-field w-full sm:max-w-56" required>
                        <x-admin.button variant="danger" icon="trash-2" class="shrink-0" x-bind:disabled="running">{{ __('admin_demo.remove_go') }}</x-admin.button>
                    </div>
                    <p class="mt-1 text-xs text-muted">{{ __('admin_demo.remove_hint') }}</p>
                </div>
            </form>
        </x-admin.form-section>

        {{-- Import --}}
        @if ($canImport)
            <x-admin.form-section id="import" :title="__('admin_demo.import_title')" :description="__('admin_demo.import_text')" class="mt-8">
                <form method="POST" action="{{ route('admin.settings.demo-data.import') }}" x-on:submit.prevent="start($event)" class="space-y-4">
                    @csrf
                    <ul class="-mx-4 -mt-4 divide-y divide-line border-b border-line">
                        @foreach ($importItems as $item)
                            @php $blocked = $item === 'catalogue' && $hasProducts; @endphp
                            <li>
                                <label @class(['flex items-start gap-3 px-4 py-3', 'cursor-pointer' => ! $blocked, 'opacity-60' => $blocked])>
                                    <input type="checkbox" name="items[]" value="{{ $item }}" class="mt-0.5 size-4 shrink-0 rounded border-line-strong accent-brand-600"
                                           @checked($item !== 'history' && ! $blocked) @disabled($blocked) data-item="{{ $item }}">
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[13px] font-medium text-ink-strong">{{ __('admin_demo.items.'.$item) }}</span>
                                        <span class="block text-xs text-muted">{{ __('admin_demo.items_help.'.$item) }}</span>
                                        @if ($blocked)
                                            <span class="mt-1 block text-xs text-warning-700">{{ __('admin_demo.has_products') }}</span>
                                        @endif
                                    </span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-admin.button icon="download" x-bind:disabled="running">{{ __('admin_demo.import_go') }}</x-admin.button>
                        <p class="text-xs text-muted">{{ __('admin_demo.import_hint') }}</p>
                    </div>
                </form>
            </x-admin.form-section>
        @endif
    </div>
@endsection
