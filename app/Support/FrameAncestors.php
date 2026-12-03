<?php

namespace App\Support;

/**
 * Which other sites may show this site's public pages in an iframe
 * (ALLOW_FRAMING_FROM in .env → config/store.php → allow_framing_from).
 *
 * The value is a space- or comma-separated list of origins, e.g.
 * "https://vibe96.com https://www.vibe96.com". Each entry is trimmed, its trailing slashes
 * removed and lowercased; duplicates are dropped. Only well-formed http(s) origins are kept —
 * scheme://host[:port], optionally with a "*." subdomain wildcard — and anything else is
 * silently ignored, so a bad value can never inject into a header.
 *
 * Empty (the default): only the site itself may frame its pages, as before. The admin is never
 * framable whatever this says (AdminResponseHeaders + SecurityHeaders).
 */
final class FrameAncestors
{
    /** scheme://[*.]host[:port] — host labels of letters, digits and hyphens. */
    private const ORIGIN = '~^https?://(\*\.)?([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*(:[0-9]{1,5})?$~';

    /** @return list<string> The extra origins, validated. */
    public static function origins(): array
    {
        $raw = config('store.allow_framing_from', '');
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $origins = [];
        foreach (preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) as $entry) {
            $origin = strtolower(rtrim(trim($entry), '/'));
            if (preg_match(self::ORIGIN, $origin) === 1) {
                $origins[] = $origin;
            }
        }

        return array_values(array_unique($origins));
    }

    /** Whether any site besides this one may frame the public pages. */
    public static function hasExtra(): bool
    {
        return self::origins() !== [];
    }

    /** The frame-ancestors value: "'self'" plus the allowed origins. */
    public static function value(): string
    {
        return trim("'self' ".implode(' ', self::origins()));
    }

    /** The whole directive, for a Content-Security-Policy header. */
    public static function directive(): string
    {
        return 'frame-ancestors '.self::value();
    }
}
