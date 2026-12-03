{{-- One picture from the media library (upload or choose), as on the banner screen.
     $name: the field (e.g. image_id) · $mediaId: the current picture's id or null. --}}
@php
    $picked = old($name, $mediaId ?? null) ? \App\Models\Media::find(old($name, $mediaId ?? null))?->toPickerArray() : null;
    $mediaConfig = [
        'media' => $picked ? [$picked] : [], 'multiple' => false,
        'uploadUrl' => route('admin.media.store'), 'libraryUrl' => route('admin.media.index', ['format' => 'json']),
        'messages' => ['type' => __('admin.media.errors.type'), 'size' => __('admin.media.errors.size'), 'failed' => __('admin.media.upload_failed')],
    ];
@endphp
<div x-data="mediaField(@js($mediaConfig))" class="space-y-4">
    <input type="hidden" name="{{ $name }}" :value="media[0]?.id ?? ''">
    <div class="flex flex-wrap items-center gap-4">
        <div class="flex h-28 w-44 items-center justify-center overflow-hidden rounded-lg border border-dashed border-line-strong bg-canvas">
            <template x-if="media[0]"><img :src="media[0].url" alt="" class="size-full object-cover"></template>
            <template x-if="! media[0]"><x-icon name="image" class="size-6 text-muted" /></template>
        </div>
        <div class="flex flex-wrap gap-2">
            <label class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg border border-line-strong bg-surface px-3.5 text-sm font-medium shadow-xs hover:bg-canvas">
                <x-icon name="image" class="size-4" /> {{ __('admin.media.upload') }}
                <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" @change="pickFiles($event)">
            </label>
            <x-admin.button type="button" variant="secondary" x-on:click="openLibrary()">{{ __('admin.media.choose_existing') }}</x-admin.button>
            <x-admin.button type="button" variant="ghost" x-show="media[0]" x-on:click="media = []">{{ __('admin.common.remove') }}</x-admin.button>
        </div>
    </div>
    @include('admin.catalog.partials.upload-list')
    @include('admin.catalog.partials.media-library-dialog')
</div>
