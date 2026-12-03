<?php

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Foundation\Http\FormRequest;

class ShippingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $rows = collect((array) $this->input('country_rates', []))->filter(fn ($r) => is_array($r) && filled($r['country'] ?? null))
            ->map(fn ($r) => ['country' => strtoupper(trim((string) $r['country']))] + $r + ['carriers' => []])->values()->all();
        $this->merge([
            'flat_enabled' => $this->boolean('flat_enabled'),
            'free_enabled' => $this->boolean('free_enabled'),
            'ups_enabled' => $this->boolean('ups_enabled'),
            'country_rates' => $rows,
        ]);
    }

    public function rules(): array
    {
        $money = ['numeric', 'min:0', 'max:9999999.99', 'decimal:0,2'];

        return [
            'flat_enabled' => ['boolean'],
            'flat_name.en' => ['required', 'string', 'max:60'],
            'flat_name.ar' => ['nullable', 'string', 'max:60'],
            'flat_description.en' => ['nullable', 'string', 'max:120'],
            'flat_description.ar' => ['nullable', 'string', 'max:120'],
            'flat_rate' => ['required', ...$money],
            'free_enabled' => ['boolean'],
            'free_threshold' => ['required_if:free_enabled,true', 'nullable', ...$money],
            'express_name.en' => ['nullable', 'string', 'max:60'],
            'express_name.ar' => ['nullable', 'string', 'max:60'],
            // Flat rates by country: one row per country, "*" for the rest of the world.
            'country_rates' => ['array', 'max:250'],
            'country_rates.*.country' => ['required', 'distinct', function ($attribute, $value, $fail) {
                if ($value !== '*' && ! array_key_exists($value, \App\Support\Countries::all())) {
                    $fail(__('admin.settings.shipping.rates_country_invalid'));
                }
            }],
            'country_rates.*.standard' => ['required', ...$money],
            'country_rates.*.free_over' => ['nullable', ...$money],
            'country_rates.*.express' => ['nullable', ...$money],
            'country_rates.*.standard_note.*' => ['nullable', 'string', 'max:80'],
            'country_rates.*.express_note.*' => ['nullable', 'string', 'max:80'],
            'country_rates.*.carriers' => ['array'],
            'country_rates.*.carriers.*' => ['in:aramex,ups'],
            // UPS live rates.
            'ups_enabled' => ['boolean'],
            'ups_services' => ['nullable', 'array'],
            'ups_services.*' => [\Illuminate\Validation\Rule::in(array_keys(\App\Services\Shipping\UpsCarrier::SERVICES))],
            'ups_markup' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'ups_default_kg' => ['nullable', 'numeric', 'min:0.1', 'max:70'],
            'ups_from_line' => ['nullable', 'string', 'max:35'],
            'ups_from_city' => ['nullable', 'string', 'max:30'],
            'ups_from_postcode' => ['nullable', 'string', 'max:12'],
            'ups_from_country' => ['nullable', 'string', 'size:2'],
        ];
    }

    public function after(): array
    {
        return [function (\Illuminate\Validation\Validator $validator) {
            if ($this->boolean('ups_enabled') && blank(settings()->get('shipping.ups_tested_at'))) {
                $validator->errors()->add('ups_enabled', __('admin.credentials.test_first'));
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'flat_name.en' => __('admin.settings.shipping.flat_name').' (English)',
            'flat_rate' => __('admin.settings.shipping.flat_rate'),
            'free_threshold' => __('admin.settings.shipping.free_threshold'),
        ];
    }
}
