{{-- Settings → Shipping → Flat rates by country: one row per country ("*" = rest of the world).
     Empty table: the single Standard rate and free-delivery threshold above apply everywhere. --}}
@php
    $rows = old('country_rates', $values['country_rates'] ?? []);
    $rows = collect($rows)->map(fn ($r) => [
        'country' => $r['country'] ?? '', 'standard' => $r['standard'] ?? '', 'free_over' => $r['free_over'] ?? '', 'express' => $r['express'] ?? '',
        'standard_note' => ['en' => $r['standard_note']['en'] ?? '', 'ar' => $r['standard_note']['ar'] ?? ''],
        'express_note' => ['en' => $r['express_note']['en'] ?? '', 'ar' => $r['express_note']['ar'] ?? ''],
        'carriers' => array_values((array) ($r['carriers'] ?? [])),
    ])->values()->all();
    $blank = ['country' => '', 'standard' => '', 'free_over' => '', 'express' => '', 'standard_note' => ['en' => '', 'ar' => ''], 'express_note' => ['en' => '', 'ar' => ''], 'carriers' => []];
    $options = ['*' => __('admin.settings.shipping.rest_of_world')] + $countries;
@endphp
<x-admin.form-section :title="__('admin.settings.shipping.rates_title')" :description="__('admin.settings.shipping.rates_text')">
    <div x-data="{ rows: @js($rows), blank: @js($blank) }" class="space-y-3">
        <template x-if="rows.length === 0">
            <p class="text-[13px] text-muted">{{ __('admin.settings.shipping.rates_empty') }}</p>
        </template>
        <template x-for="(row, i) in rows" :key="i">
            <div class="rounded-lg border border-line p-3">
                <div class="grid gap-3 sm:grid-cols-[minmax(0,1.4fr)_repeat(3,minmax(0,1fr))_auto] sm:items-end">
                    <label class="block">
                        <span class="mb-1 block text-[13px] font-medium">{{ __('admin.settings.shipping.rates_country') }}</span>
                        <select class="admin-field" :name="`country_rates[${i}][country]`" x-model="row.country" required>
                            <option value="">—</option>
                            @foreach ($options as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-[13px] font-medium">{{ __('admin.settings.shipping.rates_standard') }}</span>
                        <input type="number" step="0.01" min="0" class="admin-field" dir="ltr" :name="`country_rates[${i}][standard]`" x-model="row.standard" required>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-[13px] font-medium">{{ __('admin.settings.shipping.rates_free_over') }}</span>
                        <input type="number" step="0.01" min="0" class="admin-field" dir="ltr" :name="`country_rates[${i}][free_over]`" x-model="row.free_over" placeholder="—">
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-[13px] font-medium">{{ __('admin.settings.shipping.rates_express') }}</span>
                        <input type="number" step="0.01" min="0" class="admin-field" dir="ltr" :name="`country_rates[${i}][express]`" x-model="row.express" placeholder="—">
                    </label>
                    <button type="button" class="h-9 px-2 text-[13px] text-danger-600 underline" x-on:click="rows.splice(i, 1)">{{ __('admin.common.remove') }}</button>
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach (['standard_note', 'express_note'] as $note)
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['en', 'ar'] as $lang)
                                <input type="text" maxlength="80" class="admin-field text-[13px]" @if ($lang === 'ar') dir="rtl" @endif
                                       :name="`country_rates[${i}][{{ $note }}][{{ $lang }}]`" x-model="row.{{ $note }}.{{ $lang }}"
                                       placeholder="{{ __('admin.settings.shipping.rates_'.$note) }} ({{ strtoupper($lang) }})">
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-4 text-[13px]">
                    <span class="text-muted">{{ __('admin.settings.shipping.rates_carriers') }}</span>
                    @foreach (['aramex' => 'Aramex', 'ups' => 'UPS'] as $code => $name)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" class="admin-checkbox" value="{{ $code }}" :name="`country_rates[${i}][carriers][]`" x-model="row.carriers">{{ $name }}
                        </label>
                    @endforeach
                </div>
            </div>
        </template>
        <x-admin.button type="button" variant="secondary" icon="plus" x-on:click="rows.push(JSON.parse(JSON.stringify(blank)))">{{ __('admin.settings.shipping.rates_add') }}</x-admin.button>
        @error('country_rates.*')<p class="text-xs text-danger-600">{{ $message }}</p>@enderror
    </div>
    <x-admin.translatable-input name="express_name" :label="__('admin.settings.shipping.express_name')" :values="(array) ($values['express_name'] ?? [])" maxlength="60" :help="__('admin.settings.shipping.express_name_help')" />
</x-admin.form-section>
