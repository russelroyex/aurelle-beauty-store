@extends('admin.layouts.app')

@section('fullWidth', true)

@section('title', __('admin.articles.title'))

@section('content')
    <x-admin.page-header :title="__('admin.articles.title')" :subtitle="__('admin.articles.subtitle')">
        <x-slot:actions>
            <x-admin.button variant="secondary" :href="route('admin.article-categories.index')">{{ __('admin.articles.categories') }}</x-admin.button>
            <x-admin.button :href="route('admin.articles.create')" icon="plus">{{ __('admin.articles.add') }}</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padding="false" class="mt-6">
        <div class="flex flex-wrap gap-1 border-b border-line p-2 text-[13px] font-medium">
            @foreach ([null => __('admin.common.all'), 'published' => __('admin.articles.published'), 'scheduled' => __('admin.articles.scheduled'), 'draft' => __('admin.articles.drafts')] as $key => $label)
                <a href="{{ route('admin.articles.index', array_filter(['status' => $key])) }}" @class(['rounded-lg px-3 py-1.5', 'bg-sidebar text-ink-strong' => $tab === $key, 'text-muted hover:bg-subdued' => $tab !== $key])>{{ $label }}</a>
            @endforeach
        </div>
        @if ($articles->isEmpty())
            <x-admin.empty-state icon="file-text" :title="__('admin.articles.empty_title')" :text="__('admin.articles.empty_text')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead class="bg-subdued text-xs text-muted"><tr>
                        <th class="w-16 px-4 py-2"></th>
                        <th class="px-4 py-2 text-start font-medium">{{ __('admin.articles.article_title') }}</th>
                        <th class="px-4 py-2 text-start font-medium">{{ __('admin.articles.category') }}</th>
                        <th class="px-4 py-2 text-start font-medium">{{ __('admin.common.status') }}</th>
                        <th class="px-4 py-2 text-start font-medium">{{ __('admin.articles.published_at') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($articles as $article)
                            <tr class="hover:bg-subdued">
                                <td class="px-4 py-2"><span class="block size-10 overflow-hidden rounded-lg border border-line bg-canvas">@if ($article->image)<img src="{{ $article->image->url('thumb') }}" alt="" class="size-full object-cover">@endif</span></td>
                                <td class="px-4 py-2"><a href="{{ route('admin.articles.edit', $article) }}" class="font-medium text-ink-strong hover:underline">{{ $article->title }}</a>
                                    @if ($article->is_pick)<x-admin.badge tone="info" class="ms-2">{{ __('admin.articles.pick') }}</x-admin.badge>@endif</td>
                                <td class="px-4 py-2">{{ $article->category?->name ?? '—' }}</td>
                                <td class="px-4 py-2">
                                    @if ($article->status === 'draft')<x-admin.badge>{{ __('admin.articles.draft') }}</x-admin.badge>
                                    @elseif ($article->isScheduled())<x-admin.badge tone="info">{{ __('admin.articles.scheduled') }}</x-admin.badge>
                                    @else<x-admin.badge tone="success">{{ __('admin.articles.published') }}</x-admin.badge>@endif
                                </td>
                                <td class="px-4 py-2 text-muted">{{ $article->published_at?->timezone(config('store.display_timezone'))->translatedFormat('j M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3">{{ $articles->links() }}</div>
        @endif
    </x-admin.card>
@endsection
