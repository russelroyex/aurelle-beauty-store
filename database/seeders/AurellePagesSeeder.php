<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Services\Settings\SettingsService;
use Illuminate\Database\Seeder;

/**
 * Aurelle's content pages (database/seed-data/aurelle-pages.json) — About, Contact, FAQ, Privacy,
 * Terms and Shipping & Returns — in English and Arabic. A page that already exists is left as the
 * admin made it (Content → Pages).
 *
 * The text is ordinary rich text the theme reads back: sections (headings) with paragraphs and
 * "Title | detail" list lines; a heading "Words | in italics" splits like the design's titles.
 * See resources/themes/aurelle/README.md.
 */
class AurellePagesSeeder extends Seeder
{
    public const PAGES = 'aurelle-pages';

    public function run(SettingsService $settings): void
    {
        $amounts = $this->amounts($settings);
        foreach (SeedData::load(self::PAGES) as $slug => $page) {
            if (Page::query()->where('slug', $slug)->exists()) {
                continue;
            }
            $fields = ['title' => [], 'eyebrow' => [], 'heading' => [], 'intro' => [], 'body' => []];
            foreach (['en', 'ar'] as $locale) {
                foreach (array_keys($fields) as $field) {
                    $fields[$field][$locale] = strtr((string) $page[$locale][$field], $amounts[$locale]);
                }
            }
            Page::query()->create($fields + ['slug' => $slug, 'show_contact_form' => (bool) $page['contact_form'], 'is_active' => true]);
        }
    }

    /** The store's own figures in each language: free delivery from, Standard and Express, points, email. */
    private function amounts(SettingsService $settings): array
    {
        $row = collect((array) $settings->get('shipping.country_rates', []))->firstWhere('country', '*') ?? [];
        $values = [
            '{free}' => $settings->get('shipping.free_threshold') ?: AurelleSeeder::fromUsd('75'),
            '{flat}' => $row['standard'] ?? $settings->get('shipping.flat_rate', '0'),
            '{express}' => $row['express'] ?? AurelleSeeder::fromUsd('15'),
            '{step}' => $settings->get('rewards.step_value') ?: '10.00',
        ];
        $out = [];
        foreach (['en', 'ar'] as $locale) {
            $out[$locale] = array_map(fn ($v) => AurelleSeeder::amount((string) $v)[$locale], $values) + ['{email}' => (string) ($settings->get('general.store_email') ?: 'care@aurelle.com')];
        }

        return $out;
    }
}
