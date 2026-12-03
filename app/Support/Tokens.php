<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The one place secret tokens are made, so every kind uses a cryptographically random source:
 * cart cookies, product-import files, order links. Lengths are chosen here, not at call sites.
 */
final class Tokens
{
    /** Guest cart cookie: 40 random characters (letters and digits). */
    public static function cart(): string
    {
        return Str::random(40);
    }

    /** Product CSV import file name: a random UUID (v4). */
    public static function import(): string
    {
        return Str::uuid()->toString();
    }

    /**
     * The "view your order" link in an email preview. Previews are never saved, and this value
     * matches no order, so a preview link opens nothing.
     */
    public const PREVIEW_ORDER = 'preview-only-not-a-real-order-0000000000000000';
}
