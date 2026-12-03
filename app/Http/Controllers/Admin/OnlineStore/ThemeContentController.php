<?php

namespace App\Http\Controllers\Admin\OnlineStore;

use App\Http\Controllers\Admin\AdminController;
use App\Models\AuditLog;
use App\Models\Media;
use App\Services\Settings\SettingsService;
use App\Services\Theme\ThemeTexts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Online Store → Theme content: the active theme's own settings (pictures, choices it declares
 * in config store.themes.<theme>.options) and every text of its wording, in each language.
 */
class ThemeContentController extends AdminController
{
    public function edit(ThemeTexts $texts): View
    {
        $theme = (string) config('store.theme');
        $fields = $this->fields();
        $locales = array_keys((array) config('store.all_locales'));
        $defaults = collect($locales)->mapWithKeys(fn ($l) => [$l => $texts->defaults($l)])->all();
        // Texts grouped by the first part of their key ("home", "listing"…), in file order.
        $groups = collect($defaults['en'] ?? [])->keys()->groupBy(fn ($key) => explode('.', $key)[0])->all();

        return view('admin.online-store.theme-content', [
            'theme' => $theme,
            'themeName' => config("store.themes.{$theme}.name", $theme),
            'fields' => $fields,
            'values' => collect($fields)->flatMap(fn ($g) => $g)->mapWithKeys(fn ($f, $key) => [$key => settings()->get($theme.'.'.$key)])->all(),
            'media' => Media::query()->whereIn('id', collect($fields)->flatMap(fn ($g) => $g)->filter(fn ($f) => $f['type'] === 'media')
                ->keys()->map(fn ($k) => settings()->get($theme.'.'.$k))->filter()->all())->get()->keyBy('id'),
            'locales' => $locales,
            'defaults' => $defaults,
            'groups' => $groups,
            'overrides' => $texts->overrides(),
            'hasTexts' => $texts->theme() !== null,
        ]);
    }

    public function update(Request $request, ThemeTexts $texts, SettingsService $settings): RedirectResponse
    {
        $theme = (string) config('store.theme');
        $fields = collect($this->fields())->flatMap(fn ($g) => $g);
        $rules = $fields->mapWithKeys(fn ($f, $key) => ['options.'.$key => match ($f['type']) {
            'media' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'select' => ['nullable', 'string', Rule::in(array_keys(value($f['choices'])))],
            'datetime' => ['nullable', 'date'],
            default => ['nullable', 'string', 'max:255'],
        }])->all();
        $data = $request->validate($rules + ['texts' => ['array']]);

        if ($fields->isNotEmpty()) {
            $settings->setMany($theme, collect($fields)->mapWithKeys(fn ($f, $key) => [$key => Arr::get($data, 'options.'.$key) ?: null])->all());
        }
        if ($texts->theme()) {
            $texts->save((array) $request->input('texts', []));
        }
        AuditLog::record('updated', 'theme_content', null, $theme);

        return back()->with('success', __('admin.settings.saved'));
    }

    /** The theme's own fields (config store.themes.<theme>.options → a class with fields()). */
    private function fields(): array
    {
        $class = config('store.themes.'.config('store.theme').'.options');

        return $class && class_exists($class) ? $class::fields() : [];
    }
}
