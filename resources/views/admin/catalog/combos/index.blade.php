@extends('admin.layouts.app')

@section('fullWidth', true)

@section('title', __('admin.combos.title'))

@section('content')
    <x-admin.page-header :title="__('admin.combos.title')" :subtitle="__('admin.combos.subtitle')">
        <x-slot:actions>
            <x-admin.button :href="route('admin.combos.create')" icon="plus">{{ __('admin.combos.add') }}</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert tone="info" class="mt-6">{{ __('admin.combos.help') }}</x-admin.alert>

    <x-admin.card :padding="false" class="mt-4">
        @if ($combos->isEmpty())
            <x-admin.empty-state icon="layers" :title="__('admin.combos.empty_title')" :text="__('admin.combos.empty_text')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead class="bg-subdued text-xs text-muted">
                        <tr>
                            <th class="w-14 px-4 py-2"></th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.name') }}</th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.products') }}</th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.price') }}</th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.separately') }}</th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.saving') }}</th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.common.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($combos as $combo)
                            @php $thumb = $combo->image?->url('thumb') ?? $combo->items->first()?->product?->media?->first()?->url('thumb'); @endphp
                            <tr class="hover:bg-subdued">
                                <td class="px-4 py-2"><span class="block size-10 overflow-hidden rounded-lg border border-line bg-canvas">@if ($thumb)<img src="{{ $thumb }}" alt="" class="size-full object-cover">@endif</span></td>
                                <td class="px-4 py-2"><a href="{{ route('admin.combos.edit', $combo) }}" class="font-medium text-ink-strong hover:underline">{{ $combo->name }}</a><span class="block text-xs text-muted">{{ $combo->tagline }}</span></td>
                                <td class="px-4 py-2">{{ trans_choice('admin.combos.product_count', $combo->items->count(), ['count' => $combo->items->count()]) }}</td>
                                <td class="px-4 py-2 font-semibold">{{ price_admin($combo->price) }}</td>
                                <td class="px-4 py-2 text-muted line-through">{{ price_admin($combo->separatePrice()) }}</td>
                                <td class="px-4 py-2">@if ($combo->savingPercent() > 0)<x-admin.badge tone="info">{{ __('admin.combos.save', ['percent' => $combo->savingPercent()]) }}</x-admin.badge>@endif</td>
                                <td class="px-4 py-2">
                                    @if (! $combo->is_active)<x-admin.badge>{{ __('admin.common.hidden') }}</x-admin.badge>
                                    @elseif ($combo->ends_at?->isPast())<x-admin.badge>{{ __('admin.combos.ended') }}</x-admin.badge>
                                    @elseif ($combo->starts_at?->isFuture())<x-admin.badge tone="info">{{ __('admin.combos.scheduled') }}</x-admin.badge>
                                    @else<x-admin.badge tone="success">{{ __('admin.combos.active') }}</x-admin.badge>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3">{{ $combos->links() }}</div>
        @endif
    </x-admin.card>
@endsection
