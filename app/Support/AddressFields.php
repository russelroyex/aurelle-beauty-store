<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Country, emirate and state/region for any address form (checkout, address book).
 * A form that sends no country is a UAE address (themes that only ask for the emirate).
 * UAE addresses need an emirate; elsewhere the state is chosen from the country's list
 * (App\Support\States) — or typed, for the few countries without one.
 */
class AddressFields
{
    public static function prepare(Request $request): void
    {
        $country = strtoupper(trim((string) $request->input('country', ''))) ?: 'AE';
        $request->merge([
            'country' => $country,
            'emirate' => $country === 'AE' ? $request->input('emirate') : null,
            'region' => $country === 'AE' ? null : (trim((string) $request->input('region')) ?: null),
        ]);
    }

    /** $request: the form being checked (its country decides whether the emirate is needed). */
    public static function rules(Request $request): array
    {
        return [
            'country' => ['required', 'string', 'size:2', Rule::in(Countries::allowedCodes())],
            'emirate' => ['nullable', Rule::requiredIf(fn () => $request->input('country') === 'AE'), Rule::in(config('store.emirates'))],
            'region' => ['nullable', 'string', 'max:100',
                Rule::requiredIf(fn () => $request->input('country') !== 'AE' && States::of($request->input('country')) !== []),
                function ($attribute, $value, $fail) use ($request) {
                    $list = $request->input('country') === 'AE' ? [] : States::of($request->input('country'));
                    if ($value !== null && $list !== [] && ! in_array($value, $list, true)) {
                        $fail(__('validation.in', ['attribute' => __('store.checkout.region')]));
                    }
                }],
            'postcode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 \-]+$/'],
        ];
    }

    public static function attributes(): array
    {
        return ['country' => __('store.checkout.country'), 'emirate' => __('store.checkout.emirate'), 'region' => __('store.checkout.region'), 'postcode' => __('store.checkout.postcode')];
    }
}
