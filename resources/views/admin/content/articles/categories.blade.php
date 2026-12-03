@extends('admin.layouts.app')

@section('title', __('admin.articles.categories'))

@section('content')
    <x-admin.page-header :title="__('admin.articles.categories')" :subtitle="__('admin.articles.categories_help')" :back="route('admin.articles.index')" />

    <x-admin.card class="mt-6" :padding="false">
        <ul class="divide-y divide-line">
            @foreach ($categories as $category)
                <li class="px-4 py-3">
                    <form method="POST" action="{{ route('admin.article-categories.update', $category) }}" class="flex flex-wrap items-end gap-3">
                        @csrf @method('PUT')
                        <label class="block min-w-40 flex-1"><span class="mb-1 block text-xs text-muted">English</span><input name="name[en]" value="{{ $category->getTranslation('name', 'en', false) }}" required maxlength="60" class="admin-field"></label>
                        <label class="block min-w-40 flex-1"><span class="mb-1 block text-xs text-muted">العربية</span><input name="name[ar]" value="{{ $category->getTranslation('name', 'ar', false) }}" maxlength="60" dir="rtl" class="admin-field"></label>
                        <label class="block w-24"><span class="mb-1 block text-xs text-muted">{{ __('admin.common.sort_order') }}</span><input type="number" name="sort_order" value="{{ $category->sort_order }}" min="0" max="999" class="admin-field"></label>
                        <span class="pb-2 text-[13px] text-muted">{{ trans_choice('admin.articles.count', $category->articles_count, ['count' => $category->articles_count]) }}</span>
                        <x-admin.button variant="secondary">{{ __('admin.common.save') }}</x-admin.button>
                        <button type="submit" form="delete-cat-{{ $category->id }}" class="pb-2 text-[13px] text-danger-600 underline">{{ __('admin.common.delete') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.article-categories.destroy', $category) }}" id="delete-cat-{{ $category->id }}" x-data @submit="if (! confirm(@js(__('admin.articles.category_delete_confirm')))) $event.preventDefault()">@csrf @method('DELETE')</form>
                </li>
            @endforeach
            <li class="bg-subdued px-4 py-3">
                <form method="POST" action="{{ route('admin.article-categories.store') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <label class="block min-w-40 flex-1"><span class="mb-1 block text-xs text-muted">English</span><input name="name[en]" required maxlength="60" class="admin-field" placeholder="{{ __('admin.articles.new_category') }}"></label>
                    <label class="block min-w-40 flex-1"><span class="mb-1 block text-xs text-muted">العربية</span><input name="name[ar]" maxlength="60" dir="rtl" class="admin-field"></label>
                    <label class="block w-24"><span class="mb-1 block text-xs text-muted">{{ __('admin.common.sort_order') }}</span><input type="number" name="sort_order" value="0" min="0" max="999" class="admin-field"></label>
                    <x-admin.button icon="plus">{{ __('admin.common.add') }}</x-admin.button>
                </form>
            </li>
        </ul>
    </x-admin.card>
@endsection
