@extends('admin.layouts.app')

@section('title', $concern->exists ? $concern->name : __('admin.concerns.add'))

@section('content')
    <x-admin.page-header :title="$concern->exists ? $concern->name : __('admin.concerns.add')" :back="route('admin.concerns.index')" />

    <form method="POST" action="{{ $concern->exists ? route('admin.concerns.update', $concern) : route('admin.concerns.store') }}" class="mt-6 space-y-6">
        @csrf
        @if ($concern->exists) @method('PUT') @endif

        <x-admin.form-section :title="__('admin.concerns.details')" :description="__('admin.concerns.details_help')">
            <x-admin.translatable-input name="name" :label="__('admin.concerns.name')" :values="(array) $concern->getTranslations('name')" required maxlength="80" />
            <x-admin.input name="slug" :label="__('admin.common.slug')" :value="old('slug', $concern->slug)" :help="__('admin.concerns.slug_help')" dir="ltr" />
            <x-admin.translatable-input name="description" :label="__('admin.concerns.description')" :values="(array) $concern->getTranslations('description')" multiline :rows="2" maxlength="300" />
            <x-admin.translatable-input name="ingredients" :label="__('admin.concerns.ingredients')" :values="(array) $concern->getTranslations('ingredients')" maxlength="200" :help="__('admin.concerns.ingredients_help')" />
            <x-admin.select name="icon" :label="__('admin.concerns.icon')" :value="old('icon', $concern->icon)" :options="['' => '—'] + collect(\App\Models\Concern::ICONS)->mapWithKeys(fn ($i) => [$i => __('admin.concerns.icons.'.$i)])->all()" />
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.concerns.picture')" :description="__('admin.concerns.picture_help')">
            @include('admin.partials.image-field', ['name' => 'image_id', 'mediaId' => $concern->image_id])
        </x-admin.form-section>

        <x-admin.form-section :title="__('admin.common.visibility')">
            <x-admin.toggle name="is_active" :label="__('admin.concerns.active')" :checked="old('is_active', $concern->is_active)" />
            <x-admin.input name="sort_order" type="number" :label="__('admin.common.sort_order')" :value="old('sort_order', $concern->sort_order)" min="0" max="999" dir="ltr" />
        </x-admin.form-section>

        <div class="flex flex-wrap items-center gap-3">
            <x-admin.button>{{ __('admin.common.save') }}</x-admin.button>
            @if ($concern->exists)
                <button type="submit" form="delete-concern" class="ms-auto text-[13px] text-danger-600 underline">{{ __('admin.common.delete') }}</button>
            @endif
        </div>
    </form>

    @if ($concern->exists)
        <form method="POST" action="{{ route('admin.concerns.destroy', $concern) }}" id="delete-concern" x-data
              @submit="if (! confirm(@js(__('admin.concerns.delete_confirm')))) $event.preventDefault()">
            @csrf @method('DELETE')
        </form>
    @endif
@endsection
