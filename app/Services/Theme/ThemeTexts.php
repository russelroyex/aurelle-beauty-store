<?php

namespace App\Services\Theme;

use App\Services\Settings\SettingsService;
use Illuminate\Support\Arr;
use Throwable;

/**
 * The active theme's wording (lang/<locale>/<theme>.php) made editable in the admin
 * (Online Store → Theme content → Texts). Only changed texts are saved (settings group
 * "theme_texts", one entry per theme); an empty field falls back to the file.
 */
class ThemeTexts
{
    public function __construct(private SettingsService $settings) {}

    public function theme(): ?string
    {
        $theme = (string) config('store.theme');

        return $theme !== '' && is_file(lang_path('en/'.$theme.'.php')) ? $theme : null;
    }

    /** The theme's texts from its language file, flattened: "home.best_title" => "Best Sellers". */
    public function defaults(string $locale): array
    {
        $theme = $this->theme();
        $file = $theme ? lang_path($locale.'/'.$theme.'.php') : null;

        return $file && is_file($file) ? Arr::dot(require $file) : [];
    }

    /** Saved overrides: "home.best_title" => ["en" => "…", "ar" => "…"]. */
    public function overrides(): array
    {
        $theme = $this->theme();
        if (! $theme) {
            return [];
        }
        try {
            return (array) ($this->settings->get('theme_texts.'.$theme) ?? []);
        } catch (Throwable) {
            return [];   // e.g. before the settings table exists
        }
    }

    /** Keep only real changes (a value equal to the file's, or empty, is not an override). */
    public function save(array $input): void
    {
        $theme = $this->theme();
        if (! $theme) {
            return;
        }
        $locales = array_keys((array) config('store.all_locales'));
        $defaults = collect($locales)->mapWithKeys(fn ($l) => [$l => $this->defaults($l)]);
        $keep = [];
        foreach ($input as $key => $values) {
            if (! array_key_exists($key, $defaults['en'] ?? [])) {
                continue;   // not one of the theme's texts
            }
            foreach ((array) $values as $locale => $value) {
                $value = trim((string) $value);
                if ($value !== '' && in_array($locale, $locales, true) && $value !== (string) ($defaults[$locale][$key] ?? '')) {
                    $keep[$key][$locale] = mb_substr($value, 0, 2000);
                }
            }
        }
        $this->settings->setMany('theme_texts', [$theme => $keep]);
    }

    /** Put the saved texts in front of the language file (called once per request). */
    public function apply(): void
    {
        $theme = $this->theme();
        $overrides = $theme ? $this->overrides() : [];
        if (! $overrides) {
            return;
        }
        $translator = app('translator');
        foreach (array_keys((array) config('store.all_locales')) as $locale) {
            $lines = [];
            $file = null;
            foreach ($overrides as $key => $values) {
                if (! isset($values[$locale]) || $values[$locale] === '') {
                    continue;
                }
                // An item of a list ("pages.subjects.2"): the whole list is replaced, so a view
                // that reads the list gets the changed item too.
                if (preg_match('/^(.+)\.(\d+)$/', $key, $m)) {
                    $file ??= $this->nested($locale);
                    $list = $lines[$theme.'.'.$m[1]] ?? (array) Arr::get($file, $m[1], []);
                    $list[(int) $m[2]] = $values[$locale];
                    $lines[$theme.'.'.$m[1]] = $list;

                    continue;
                }
                $lines[$theme.'.'.$key] = $values[$locale];
            }
            if ($lines) {
                $translator->load('*', $theme, $locale);   // the file first, then the changes on top
                $translator->addLines($lines, $locale);
            }
        }
    }

    /** The theme's language file as written (not flattened). */
    private function nested(string $locale): array
    {
        $file = lang_path($locale.'/'.$this->theme().'.php');

        return is_file($file) ? (array) require $file : [];
    }
}
