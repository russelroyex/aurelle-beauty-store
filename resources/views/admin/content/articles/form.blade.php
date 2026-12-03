@extends('admin.layouts.app')

@section('title', $article->exists ? $article->title : __('admin.articles.add'))

@section('content')
    @php
        $tz = config('store.display_timezone');
        $selected = collect(old('product_ids', $article->exists ? $article->products->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    @endphp
    <x-admin.page-header :title="$article->exists ? $article->title : __('admin.articles.add')" :back="route('admin.articles.index')">
        @if ($article->exists && $article->status === 'published')
            <x-slot:actions><x-admin.button variant="secondary" :href="store_route('journal.show', ['slug' => $article->slug])" target="_blank" icon="external-link">{{ __('admin.common.view') }}</x-admin.button></x-slot:actions>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" class="mt-6">
        @csrf
        @if ($article->exists) @method('PUT') @endif

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
            <div class="space-y-5">
                <x-admin.card>
                    <div class="space-y-4">
                        <x-admin.translatable-input name="title" :label="__('admin.articles.article_title')" :values="(array) $article->getTranslations('title')" required maxlength="160" />
                        <x-admin.translatable-input name="excerpt" :label="__('admin.articles.excerpt')" :values="(array) $article->getTranslations('excerpt')" multiline :rows="2" maxlength="300" />
                        <x-admin.translatable-input name="body" :label="__('admin.articles.body')" :values="(array) $article->getTranslations('body')" rich :rows="12" />
                        <x-admin.translatable-input name="takeaways" :label="__('admin.articles.takeaways')" :values="(array) $article->getTranslations('takeaways')" rich :rows="4" :help="__('admin.articles.takeaways_help')" />
                    </div>
                </x-admin.card>

                <x-admin.card>
                    <h2 class="text-sm font-semibold text-ink-strong">{{ __('admin.articles.shop_title') }}</h2>
                    <p class="mt-1 text-[13px] text-muted">{{ __('admin.articles.shop_help') }}</p>
                    <div class="mt-3 max-h-64 space-y-1 overflow-y-auto rounded-lg border border-line p-3">
                        @foreach ($products as $product)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="product_ids[]" value="{{ $product->id }}" @checked($selected->contains($product->id)) class="size-4 accent-brand-600"> {{ $product->name }}</label>
                        @endforeach
                    </div>
                    <x-admin.field-error name="product_ids" />
                </x-admin.card>

                <x-admin.card>
                    <h2 class="text-sm font-semibold text-ink-strong">{{ __('admin.seo.title') }}</h2>
                    <div class="mt-3 space-y-4">
                        <x-admin.translatable-input name="seo_title" :label="__('admin.seo.page_title')" :values="(array) $article->getTranslations('seo_title')" maxlength="70" />
                        <x-admin.translatable-input name="seo_description" :label="__('admin.seo.description')" :values="(array) $article->getTranslations('seo_description')" multiline :rows="2" maxlength="160" />
                        <x-admin.input name="slug" :label="__('admin.common.slug')" :value="old('slug', $article->slug)" prefix="/journal/" dir="ltr" />
                    </div>
                </x-admin.card>
            </div>

            <div class="space-y-5">
                <x-admin.card>
                    <div class="space-y-4">
                        <x-admin.select name="status" :label="__('admin.common.status')" :value="old('status', $article->status)" :options="['draft' => __('admin.articles.draft'), 'published' => __('admin.articles.published')]" />
                        <x-admin.input name="published_at" type="datetime-local" :label="__('admin.articles.published_at')" :value="old('published_at', $article->published_at?->timezone($tz)->format('Y-m-d\TH:i'))" :help="__('admin.articles.published_at_help')" />
                        <x-admin.toggle name="is_pick" :label="__('admin.articles.pick')" :description="__('admin.articles.pick_help')" :checked="old('is_pick', $article->is_pick)" />
                    </div>
                </x-admin.card>
                <x-admin.card>
                    <h2 class="mb-3 text-sm font-semibold text-ink-strong">{{ __('admin.articles.cover') }}</h2>
                    @include('admin.partials.image-field', ['name' => 'image_id', 'mediaId' => $article->image_id])
                </x-admin.card>
                <x-admin.card>
                    <div class="space-y-4">
                        <x-admin.select name="article_category_id" :label="__('admin.articles.category')" :value="old('article_category_id', $article->article_category_id)" :options="['' => '—'] + $categories" />
                        <x-admin.input name="reading_minutes" type="number" min="1" max="120" :label="__('admin.articles.minutes')" :value="old('reading_minutes', $article->reading_minutes)" :help="__('admin.articles.minutes_help')" suffix="min" />
                        <x-admin.input name="author" :label="__('admin.articles.author')" :value="old('author', $article->author)" maxlength="120" />
                    </div>
                </x-admin.card>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <x-admin.button>{{ __('admin.common.save') }}</x-admin.button>
            @if ($article->exists)
                <button type="submit" form="delete-article" class="ms-auto text-[13px] text-danger-600 underline">{{ __('admin.common.delete') }}</button>
            @endif
        </div>
    </form>
    @if ($article->exists)
        <form method="POST" action="{{ route('admin.articles.destroy', $article) }}" id="delete-article" x-data @submit="if (! confirm(@js(__('admin.articles.delete_confirm')))) $event.preventDefault()">@csrf @method('DELETE')</form>
    @endif
@endsection
