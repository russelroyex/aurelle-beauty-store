{{-- Online Store → Theme content: the active theme's settings and all of its wording. --}}
@extends('admin.layouts.app')

@section('title', __('admin.theme_content.title'))

@section('content')
    <x-admin.page-header :title="__('admin.theme_content.title')" :subtitle="__('admin.theme_content.subtitle', ['theme' => $themeName])" :back="route('admin.online-store.themes')" />

    <form method="POST" action="{{ route('admin.online-store.theme-content.save') }}" class="space-y-6" x-data="{ dirty: false, q: '' }" @input="dirty = true" @change="dirty = true">
        @csrf @method('PUT')

        @foreach ($fields as $group => $groupFields)
            <x-admin.form-section :title="__('admin.theme_content.'.$theme.'.'.$group.'_title')" :description="__('admin.theme_content.'.$theme.'.'.$group.'_text')">
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($groupFields as $key => $field)
                        @php $label = __('admin.theme_content.'.$theme.'.'.$key); $help = \Illuminate\Support\Facades\Lang::has('admin.theme_content.'.$theme.'.'.$key.'_help') ? __('admin.theme_content.'.$theme.'.'.$key.'_help') : null; @endphp
                        @if ($field['type'] === 'select')
                            <x-admin.select name="options[{{ $key }}]" :label="$label" :options="value($field['choices'])" :value="$values[$key] ?? ($field['default'] ?? '')" :help="$help" />
                        @elseif ($field['type'] === 'datetime')
                            <x-admin.input type="datetime-local" name="options[{{ $key }}]" :label="$label" :value="$values[$key] ?? ''" :help="$help" dir="ltr" />
                        @elseif ($field['type'] === 'media')
                            @php
                                $picked = ($id = $values[$key] ?? null) && isset($media[$id]) ? [$media[$id]->toPickerArray()] : [];
                                $mediaConfig = ['media' => $picked, 'multiple' => false, 'uploadUrl' => route('admin.media.store'), 'libraryUrl' => route('admin.media.index', ['format' => 'json']),
                                    'messages' => ['type' => __('admin.media.errors.type'), 'size' => __('admin.media.errors.size'), 'failed' => __('admin.media.upload_failed')]];
                            @endphp
                            <div x-data="mediaField(@js($mediaConfig))" class="space-y-2">
                                <p class="text-sm font-medium">{{ $label }}</p>
                                @if ($help)<p class="text-xs text-muted">{{ $help }}</p>@endif
                                <input type="hidden" name="options[{{ $key }}]" :value="media[0]?.id ?? ''">
                                <div class="flex flex-wrap items-center gap-3">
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
                        @endif
                    @endforeach
                </div>
            </x-admin.form-section>
        @endforeach

        @if ($hasTexts)
            <x-admin.form-section :title="__('admin.theme_content.texts_title')" :description="__('admin.theme_content.texts_text')">
                <label class="block max-w-md space-y-1.5"><span class="text-sm font-medium">{{ __('admin.theme_content.find') }}</span>
                    <input type="search" x-model="q" data-find-text class="h-10 w-full rounded-lg border border-line-strong bg-surface px-3 text-sm" placeholder="{{ __('admin.theme_content.find_placeholder') }}" autocomplete="off" @input.stop @change.stop></label>
                <div class="space-y-3">
                    @foreach ($groups as $group => $keys)
                        <details class="rounded-lg border border-line bg-surface" x-bind:open="q !== ''">
                            <summary class="cursor-pointer select-none px-4 py-3 text-sm font-semibold">{{ \Illuminate\Support\Str::headline($group) }} <span class="font-normal text-muted">({{ count($keys) }})</span></summary>
                            <div class="divide-y divide-line border-t border-line">
                                @foreach ($keys as $key)
                                    @php
                                        $haystack = mb_strtolower($key.' '.collect($locales)->map(fn ($l) => ($defaults[$l][$key] ?? '').' '.($overrides[$key][$l] ?? ''))->implode(' '));
                                        $long = mb_strlen((string) ($defaults['en'][$key] ?? '')) > 80;
                                    @endphp
                                    <div class="grid gap-3 px-4 py-3 sm:grid-cols-[220px_1fr]" x-show="q === '' || @js($haystack).includes(q.toLowerCase())">
                                        <div class="text-xs text-muted"><code dir="ltr">{{ $key }}</code>@if (str_contains((string) ($defaults['en'][$key] ?? ''), '|') && str_contains((string) ($defaults['en'][$key] ?? ''), '{'))<p class="mt-1">{{ __('admin.theme_content.plural_help') }}</p>@endif @if (preg_match('/:[a-z_]+/', (string) ($defaults['en'][$key] ?? '')))<p class="mt-1">{{ __('admin.theme_content.placeholder_help') }}</p>@endif</div>
                                        <div class="grid gap-3 sm:grid-cols-{{ count($locales) }}">
                                            @foreach ($locales as $locale)
                                                @php $name = 'texts['.$key.']['.$locale.']'; $current = $overrides[$key][$locale] ?? ''; $default = (string) ($defaults[$locale][$key] ?? ''); @endphp
                                                <label class="block space-y-1">
                                                    <span class="text-[11px] font-semibold uppercase text-muted">{{ strtoupper($locale) }}</span>
                                                    @if ($long)
                                                        <textarea name="{{ $name }}" rows="2" class="w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm" dir="{{ config("store.all_locales.$locale.dir", 'ltr') }}" placeholder="{{ $default }}">{{ $current }}</textarea>
                                                    @else
                                                        <input name="{{ $name }}" value="{{ $current }}" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-sm" dir="{{ config("store.all_locales.$locale.dir", 'ltr') }}" placeholder="{{ $default }}">
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>
            </x-admin.form-section>
        @endif

        @include('admin.settings._save-bar')
    </form>
@endsection
