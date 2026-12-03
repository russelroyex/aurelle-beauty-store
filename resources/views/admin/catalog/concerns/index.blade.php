@extends('admin.layouts.app')

@section('fullWidth', true)

@section('title', __('admin.concerns.title'))

@section('content')
    <x-admin.page-header :title="__('admin.concerns.title')" :subtitle="__('admin.concerns.subtitle')">
        <x-slot:actions>
            <x-admin.button :href="route('admin.concerns.create')" icon="plus">{{ __('admin.concerns.add') }}</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert tone="info" class="mt-6">{{ __('admin.concerns.help') }}</x-admin.alert>

    <x-admin.card :padding="false" class="mt-4">
        @if ($concerns->isEmpty())
            <x-admin.empty-state icon="sparkles" :title="__('admin.concerns.empty_title')" :text="__('admin.concerns.empty_text')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead class="bg-subdued text-xs text-muted">
                        <tr>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.concerns.name') }}</th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.concerns.ingredients') }}</th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.concerns.products') }}</th>
                            <th class="px-4 py-2 text-start font-medium">{{ __('admin.common.sort_order') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($concerns as $concern)
                            <tr class="hover:bg-subdued">
                                <td class="px-4 py-3"><a href="{{ route('admin.concerns.edit', $concern) }}" class="font-medium text-ink-strong hover:underline">{{ $concern->name }}</a>
                                    @unless ($concern->is_active)<x-admin.badge class="ms-2">{{ __('admin.common.hidden') }}</x-admin.badge>@endunless</td>
                                <td class="px-4 py-3 text-muted">{{ implode(' · ', $concern->ingredientList()) }}</td>
                                <td class="px-4 py-3">{{ $concern->products_count }}</td>
                                <td class="px-4 py-3">{{ $concern->sort_order }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
@endsection
