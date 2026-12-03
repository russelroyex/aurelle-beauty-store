<?php

namespace Database\Seeders;

/**
 * Demo data kept as JSON in database/seed-data/ (products, pages, menus), apart from the code
 * that writes it to the database.
 */
final class SeedData
{
    public static function path(string $name): string
    {
        return dirname(__DIR__).'/seed-data/'.$name.'.json';
    }

    /** @return array<array-key, mixed> */
    public static function load(string $name): array
    {
        return json_decode((string) file_get_contents(self::path($name)), true, flags: JSON_THROW_ON_ERROR);
    }
}
