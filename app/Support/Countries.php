<?php

namespace App\Support;

/**
 * Countries for addresses and checkout (config/countries.php: ISO code → English/Arabic name).
 *
 * Which ones customers may choose: Settings → Checkout → Countries (setting checkout.countries).
 * Not set yet: the UAE only. Set to none: every country.
 */
class Countries
{
    public const DEFAULT = ['AE'];

    /** Every country: code => name in the language asked for, sorted by that name. */
    public static function all(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $names = collect((array) config('countries'))->map(fn ($n) => $n[$locale] ?? $n['en'])->all();
        uasort($names, fn ($a, $b) => strcoll($a, $b));

        return $names;
    }

    /** The codes customers may choose. */
    public static function allowedCodes(): array
    {
        $saved = settings()->get('checkout.countries');
        $codes = $saved === null ? self::DEFAULT : array_values(array_intersect((array) $saved, array_keys((array) config('countries'))));

        return $codes ?: array_keys((array) config('countries'));
    }

    /** The countries customers may choose: code => name. */
    public static function allowed(?string $locale = null): array
    {
        return array_intersect_key(self::all($locale), array_flip(self::allowedCodes()));
    }

    public static function name(?string $code, ?string $locale = null): string
    {
        $row = config('countries.'.strtoupper((string) $code));

        return $row ? ($row[$locale ?? app()->getLocale()] ?? $row['en']) : (string) $code;
    }

    /**
     * "Region, Country" for an address: the emirate (UAE) or the typed state/region, then the
     * country when it is not the store's only one.
     */
    public static function place(?string $country, ?string $emirate, ?string $region, ?string $locale = null): string
    {
        $country = strtoupper((string) ($country ?: 'AE'));
        $area = $country === 'AE' && $emirate ? __('store.emirates.'.$emirate, [], $locale) : trim((string) $region);
        $showCountry = $country !== 'AE' || count(self::allowedCodes()) > 1;

        return collect([$area, $showCountry ? self::name($country, $locale) : null])->filter()->implode(', ');
    }
}
