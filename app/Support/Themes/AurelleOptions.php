<?php

namespace App\Support\Themes;

use App\Models\Discount;

/**
 * Aurelle's own settings, edited in Online Store → Theme content (settings group "aurelle").
 * Each field: type (select | media | datetime) and, for selects, the choices; labels and help
 * are in lang/<locale>/admin.php → theme_content.aurelle.
 */
class AurelleOptions
{
    public static function fields(): array
    {
        $codes = fn () => ['' => '—'] + Discount::query()->where('is_active', true)->orderBy('code')->pluck('code', 'code')->all();

        return [
            'homepage' => [
                // Empty: the countdown runs to the end of the current week, every week.
                'flash_sale_ends' => ['type' => 'datetime'],
                'welcome_code' => ['type' => 'select', 'choices' => $codes],
            ],
            'pictures' => [
                'flash_sale_image_id' => ['type' => 'media'],
                'luxe_image_2_id' => ['type' => 'media'],
                'luxe_image_3_id' => ['type' => 'media'],
                'newsletter_image_id' => ['type' => 'media'],
                'listing_image_id' => ['type' => 'media'],
                'auth_image_id' => ['type' => 'media'],
                'track_image_id' => ['type' => 'media'],
                'not_found_image_id' => ['type' => 'media'],
            ],
        ];
    }

    /** A saved value, or the field's default. */
    public static function get(string $key): mixed
    {
        foreach (self::fields() as $group) {
            if (isset($group[$key])) {
                $value = settings()->get('aurelle.'.$key);

                return $value === null || $value === '' ? ($group[$key]['default'] ?? null) : $value;
            }
        }

        return settings()->get('aurelle.'.$key);
    }

    /** A picture option as a CSS background value, or null when none is chosen. */
    public static function picture(string $key, string $size = 'large'): ?string
    {
        $id = self::get($key);
        $media = $id ? \App\Models\Media::query()->find($id) : null;

        return $media ? 'url('.$media->url($size).')' : null;
    }
}
