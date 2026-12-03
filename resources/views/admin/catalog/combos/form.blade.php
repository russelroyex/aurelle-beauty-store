@extends('admin.layouts.app')

@section('title', $combo->exists ? $combo->name : __('admin.combos.add'))

@section('content')
    @php
        $tz = config('store.display_timezone');
        $local = fn ($date) => $date?->timezone($tz)->format('Y-m-d\TH:i');
        $rows = collect(old('items', $combo->items->map(fn ($i) => ['product_id' => $i->product_id, 'quantity' => $i->quantity])->all()))->values()->all();
        $currency = config('store.base_currency');
    @endphp
    <x-admin.page-header :title="$combo->exists ? $combo->name : __('admin.combos.add')" :back="route('admin.combos.index')" />

    <form method="POST" action="{{ $combo->exists ? route('admin.combos.update', $combo) : route('admin.combos.store') }}" class="mt-6"
          x-data="{ rows: @js($rows), products: @js($products), price: @js(old('price', $combo->exists ? $combo->price->toDecimal() : '')),
                    find(id) { return this.products.find((p) => p.id === +id) },
                    separate() { return this.rows.reduce((t, r) => t + ((this.find(r.product_id)?.price ?? 0) * (+r.quantity || 0)), 0) / 100 },
                    money(v) { return @js($currency) + ' ' + (+v).toFixed(2) } }">
        @csrf
        @if ($combo->exists) @method('PUT') @endif

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
            <div class="space-y-5">
                <x-admin.card>
                    <div class="space-y-4">
                        <x-admin.translatable-input name="name" :label="__('admin.combos.name')" :values="(array) $combo->getTranslations('name')" required maxlength="120" />
                        <x-admin.translatable-input name="tagline" :label="__('admin.combos.tagline')" :values="(array) $combo->getTranslations('tagline')" maxlength="80" :help="__('admin.combos.tagline_help')" />
                        <x-admin.translatable-input name="description" :label="__('admin.combos.description')" :values="(array) $combo->getTranslations('description')" multiline :rows="2" maxlength="400" />
                        <x-admin.input name="slug" :label="__('admin.common.slug')" :value="old('slug', $combo->slug)" dir="ltr" />
                    </div>
                </x-admin.card>

                <x-admin.card :padding="false">
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <h2 class="text-sm font-semibold text-ink-strong">{{ __('admin.combos.in_combo') }}</h2>
                        <x-admin.button type="button" variant="secondary" icon="plus" x-on:click="rows.push({ product_id: '', quantity: 1 })">{{ __('admin.combos.add_product') }}</x-admin.button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-[13px]">
                            <thead class="bg-subdued text-xs text-muted"><tr>
                                <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.product') }}</th>
                                <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.qty') }}</th>
                                <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.price') }}</th>
                                <th class="px-4 py-2 text-start font-medium">{{ __('admin.combos.stock') }}</th>
                                <th class="px-4 py-2"></th>
                            </tr></thead>
                            <tbody class="divide-y divide-line">
                                <template x-for="(row, i) in rows" :key="i">
                                    <tr>
                                        <td class="px-4 py-2">
                                            <div class="flex items-center gap-3">
                                                <span class="block size-9 shrink-0 overflow-hidden rounded-lg border border-line bg-canvas"><img x-show="find(row.product_id)?.image" :src="find(row.product_id)?.image" alt="" class="size-full object-cover"></span>
                                                <select class="admin-field" :name="`items[${i}][product_id]`" x-model="row.product_id" required>
                                                    <option value="">—</option>
                                                    <template x-for="p in products" :key="p.id"><option :value="p.id" x-text="p.name" :selected="+p.id === +row.product_id"></option></template>
                                                </select>
                                            </div>
                                        </td>
                                        <td class="px-4 py-2"><input type="number" min="1" max="20" class="admin-field w-20" :name="`items[${i}][quantity]`" x-model="row.quantity" required></td>
                                        <td class="px-4 py-2" x-text="find(row.product_id) ? money(find(row.product_id).price / 100) : '—'"></td>
                                        <td class="px-4 py-2" x-text="find(row.product_id) ? find(row.product_id).stock : '—'"></td>
                                        <td class="px-4 py-2 text-end"><button type="button" class="text-muted hover:text-danger-600" x-on:click="rows.splice(i, 1)" aria-label="{{ __('admin.common.remove') }}"><x-icon name="x" class="size-4" /></button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <x-admin.field-error name="items" class="px-4 pb-3" />
                </x-admin.card>

                <x-admin.card>
                    <h2 class="text-sm font-semibold text-ink-strong">{{ __('admin.combos.pricing') }}</h2>
                    <div class="mt-3 grid gap-4 sm:grid-cols-3">
                        <div><p class="mb-1 text-[13px] font-medium">{{ __('admin.combos.separately') }}</p><p class="admin-field flex items-center bg-canvas" x-text="money(separate())"></p><p class="mt-1 text-xs text-muted">{{ __('admin.combos.separately_help') }}</p></div>
                        <x-admin.input name="price" type="number" step="0.01" min="0.01" :label="__('admin.combos.price')" :prefix="$currency" x-model="price" required dir="ltr" />
                        <div><p class="mb-1 text-[13px] font-medium">{{ __('admin.combos.customer_saves') }}</p>
                            <p class="admin-field flex items-center bg-canvas" x-text="separate() > (+price || 0) ? money(separate() - (+price || 0)) + ' · ' + Math.round((separate() - (+price || 0)) / separate() * 100) + '%' : '—'"></p>
                            <p class="mt-1 text-xs text-muted">{{ __('admin.combos.saves_help') }}</p></div>
                    </div>
                </x-admin.card>
            </div>

            <div class="space-y-5">
                <x-admin.card>
                    <div class="space-y-4">
                        <x-admin.toggle name="is_active" :label="__('admin.combos.active')" :checked="old('is_active', $combo->exists ? $combo->is_active : true)" />
                        <x-admin.input name="starts_at" type="datetime-local" :label="__('admin.discounts.fields.starts_at')" :value="old('starts_at', $local($combo->starts_at))" />
                        <x-admin.input name="ends_at" type="datetime-local" :label="__('admin.discounts.fields.ends_at')" :value="old('ends_at', $local($combo->ends_at))" />
                        <x-admin.input name="sort_order" type="number" min="0" max="999" :label="__('admin.common.sort_order')" :value="old('sort_order', $combo->sort_order)" />
                    </div>
                </x-admin.card>
                <x-admin.card>
                    <h2 class="text-sm font-semibold text-ink-strong">{{ __('admin.combos.picture') }}</h2>
                    <p class="mt-1 mb-3 text-[13px] text-muted">{{ __('admin.combos.picture_help') }}</p>
                    @include('admin.partials.image-field', ['name' => 'image_id', 'mediaId' => $combo->image_id])
                </x-admin.card>
                <x-admin.card>
                    <x-admin.select name="category_id" :label="__('admin.combos.tab')" :value="old('category_id', $combo->category_id)" :options="['' => '—'] + $categories" :help="__('admin.combos.tab_help')" />
                </x-admin.card>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <x-admin.button>{{ __('admin.common.save') }}</x-admin.button>
            @if ($combo->exists)
                <button type="submit" form="delete-combo" class="ms-auto text-[13px] text-danger-600 underline">{{ __('admin.common.delete') }}</button>
            @endif
        </div>
    </form>

    @if ($combo->exists)
        <form method="POST" action="{{ route('admin.combos.destroy', $combo) }}" id="delete-combo" x-data @submit="if (! confirm(@js(__('admin.combos.delete_confirm')))) $event.preventDefault()">@csrf @method('DELETE')</form>
    @endif
@endsection
