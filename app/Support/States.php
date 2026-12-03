<?php

namespace App\Support;

/**
 * States, provinces and regions for every country (resources/data/states.json, from the
 * MIT-licensed country-region-data package). Address forms show them as a dropdown after the
 * country; the UAE uses the emirate list (config/store.php → emirates) instead.
 */
class States
{
    private static ?array $all = null;

    /** @return list<string> the region names of a country, in order (empty when it has none) */
    public static function of(?string $country): array
    {
        $country = strtoupper((string) $country);

        return array_column(self::all()[$country] ?? [], 0);
    }

    /** @return array<string, list<string>> country code => region names, for the given countries */
    public static function forCountries(array $codes): array
    {
        return collect($codes)->mapWithKeys(fn ($c) => [strtoupper($c) => self::of($c)])->filter()->all();
    }

    public static function has(?string $country, ?string $region): bool
    {
        return in_array((string) $region, self::of($country), true);
    }

    /** The short code UPS and others want ("California" → "CA"), or null. */
    public static function code(string $country, string $region): ?string
    {
        foreach (self::all()[strtoupper($country)] ?? [] as [$name, $code]) {
            if (strcasecmp($name, $region) === 0 || strcasecmp($code, $region) === 0) {
                return $code ?: null;
            }
        }

        return null;
    }

    private static function all(): array
    {
        return self::$all ??= (array) json_decode((string) file_get_contents(resource_path('data/states.json')), true);
    }
}
