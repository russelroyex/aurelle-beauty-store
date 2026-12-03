{{-- Beauty details (themes whose product_fields include "beauty"): size, type, the skin types
     it suits, the concerns it answers, and the Key ingredients, Benefits and How to use tabs. --}}
@php
    $skinTypes = collect(old('skin_types', $product->skin_types ?? []));
    $concernIds = collect(old('concern_ids', $product->exists ? $product->concerns()->pluck('concerns.id')->all() : []))->map(fn ($id) => (int) $id);
    $concerns = \App\Models\Concern::query()->orderBy('sort_order')->get();
@endphp
<x-admin.card>
    <input type="hidden" name="beauty_form" value="1">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-ink-strong">{{ __('admin.products.beauty.title') }}</h2>
        <span class="text-[13px] text-muted">{{ __('admin.products.beauty.help') }}</span>
    </div>
    <div class="mt-4 space-y-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.translatable-input name="size" :label="__('admin.products.beauty.size')" :values="$product->getTranslations('size')" maxlength="40" />
            <x-admin.translatable-input name="product_type" :label="__('admin.products.beauty.type')" :values="$product->getTranslations('product_type')" maxlength="60" />
        </div>
        <fieldset>
            <legend class="mb-2 text-[13px] font-medium">{{ __('admin.products.beauty.skin_types') }}</legend>
            <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm">
                @foreach (\App\Models\Product::SKIN_TYPES as $type)
                    <label class="flex items-center gap-2"><input type="checkbox" name="skin_types[]" value="{{ $type }}" @checked($skinTypes->contains($type)) class="size-4 accent-brand-600">{{ __('store.skin_types.'.$type) }}</label>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-muted">{{ __('admin.products.beauty.skin_types_help') }}</p>
        </fieldset>
        <fieldset>
            <legend class="mb-2 text-[13px] font-medium">{{ __('admin.products.beauty.concerns') }}</legend>
            @if ($concerns->isEmpty())
                <p class="text-[13px] text-muted">{!! __('admin.products.beauty.no_concerns', ['link' => '<a class="text-brand-600 underline" href="'.e(route('admin.concerns.create')).'">'.e(__('admin.concerns.add')).'</a>']) !!}</p>
            @else
                <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm">
                    @foreach ($concerns as $concern)
                        <label class="flex items-center gap-2"><input type="checkbox" name="concern_ids[]" value="{{ $concern->id }}" @checked($concernIds->contains($concern->id)) class="size-4 accent-brand-600">{{ $concern->name }}</label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-muted">{{ __('admin.products.beauty.concerns_help') }}</p>
            @endif
        </fieldset>
        <x-admin.translatable-input name="key_ingredients" :label="__('admin.products.beauty.key_ingredients')" :values="$product->getTranslations('key_ingredients')" rich :rows="4" />
        <x-admin.translatable-input name="benefits" :label="__('admin.products.beauty.benefits')" :values="$product->getTranslations('benefits')" rich :rows="4" />
        <x-admin.translatable-input name="how_to_use" :label="__('admin.products.beauty.how_to_use')" :values="$product->getTranslations('how_to_use')" rich :rows="3" />
    </div>
</x-admin.card>
