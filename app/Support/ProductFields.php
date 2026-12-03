<?php

namespace App\Support;

/**
 * Which product fields the active theme uses (config store.themes.<theme>.product_fields).
 * A field a theme does not list is shown, so other themes keep the full editor — except the
 * opt-in groups (OPT_IN), which only a theme that lists them shows.
 */
class ProductFields
{
    /** Field groups only some designs have: "beauty" = size, type, skin types, concerns, ingredients… */
    public const OPT_IN = ['beauty'];

    public static function shows(string $field): bool
    {
        $fields = (array) config('store.themes.'.config('store.theme').'.product_fields', []);

        return (bool) ($fields[$field] ?? ! in_array($field, self::OPT_IN, true));
    }
}
