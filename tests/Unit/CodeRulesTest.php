<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * House rules, checked on every run so a slip fails the build rather than a review:
 * small classes, the theme kept out of the shared code, the design's stylesheet untouched,
 * storefront views that work with the CSP and the languages, and both languages complete.
 */
class CodeRulesTest extends TestCase
{
    private const MAX_LINES = 300;

    /** design.css is the design's own assets/css/custom.css, byte for byte. */
    private const DESIGN_CSS_SHA256 = '1fc1a19b203f912e172b346008f5eb9919289ee240936a044621a9415fcf3f35';

    private function root(string $path = ''): string
    {
        return dirname(__DIR__, 2).($path !== '' ? '/'.$path : '');
    }

    /** @return iterable<string, string> relative path => contents */
    private function files(string $dir, string $pattern): iterable
    {
        foreach ((new Finder)->files()->in($this->root($dir))->name($pattern) as $file) {
            yield $dir.'/'.$file->getRelativePathname() => $file->getContents();
        }
    }

    public function test_no_class_in_app_is_longer_than_300_lines(): void
    {
        $long = [];
        foreach ($this->files('app', '*.php') as $path => $code) {
            if (($lines = substr_count($code, "\n")) > self::MAX_LINES) {
                $long[] = "{$path} ({$lines} lines)";
            }
        }
        $this->assertSame([], $long, 'Split these into smaller classes');
    }

    public function test_only_the_theme_folders_know_a_themes_name(): void
    {
        $themes = array_map('basename', glob($this->root('resources/themes/*'), GLOB_ONLYDIR));
        $this->assertNotEmpty($themes);
        $leaks = [];
        foreach ($this->files('app', '*.php') as $path => $code) {
            if (str_starts_with($path, 'app/Themes/') || str_starts_with($path, 'app/Support/Themes/')) {
                continue;
            }
            foreach ($themes as $theme) {
                if (stripos($code, $theme) !== false) {
                    $leaks[] = "{$path} names {$theme}";
                }
            }
        }
        $this->assertSame([], $leaks);
    }

    public function test_the_old_theme_is_gone_everywhere(): void
    {
        $old = 'nexa'.'tech';   // (split, so this file does not find itself)
        $found = [];
        foreach (['app', 'resources', 'database', 'tests', 'lang', 'config', 'routes'] as $dir) {
            foreach ((new Finder)->files()->in($this->root($dir))->ignoreDotFiles(false)->notName('*.woff2') as $file) {
                if (stripos($file->getContents(), $old) !== false || stripos($file->getRelativePathname(), $old) !== false) {
                    $found[] = $dir.'/'.$file->getRelativePathname();
                }
            }
        }
        $this->assertSame([], $found);
    }

    public function test_the_designs_stylesheet_is_untouched(): void
    {
        $this->assertSame(self::DESIGN_CSS_SHA256, hash_file('sha256', $this->root('resources/themes/aurelle/css/design.css')),
            'design.css is the design as delivered; put changes in layout.css, extras.css, pages.css or rtl.css');
    }

    public function test_the_other_stylesheets_say_why_each_rule_is_there(): void
    {
        foreach (['extras.css', 'pages.css', 'rtl.css', 'layout.css'] as $file) {
            $css = (string) file_get_contents($this->root('resources/themes/aurelle/css/'.$file));
            $this->assertStringStartsWith('/*', ltrim($css), "{$file} opens by saying what it holds");
            // layout.css is generated from the design (its opening comment covers every rule);
            // the hand-written files explain their rules group by group.
            if ($file !== 'layout.css') {
                $this->assertGreaterThan(substr_count($css, '}') / 12, substr_count($css, '/*'), "{$file} explains its rules");
            }
        }
    }

    public function test_storefront_views_follow_the_csp_and_language_rules(): void
    {
        $problems = [];
        foreach ($this->files('resources/themes/aurelle/views', '*.blade.php') as $path => $view) {
            $code = preg_replace('/\{\{--.*?--\}\}/s', '', $view);
            if (preg_match('/\s(on[a-z]+)\s*=\s*["\']/i', $code, $m)) {
                $problems[] = "{$path}: inline {$m[1]}= handler (the CSP blocks it)";
            }
            if (preg_match('/<script(?![^>]*\bnonce=)(?![^>]*\bsrc=)(?![^>]*type="application\/(ld\+)?json")[^>]*>/', $code)) {
                $problems[] = "{$path}: inline <script> without the nonce";
            }
            // (route() is right only for the language-free routes: the admin's and the currency switch.)
            if (preg_match('/(?<![_a-z>])route\(\s*\'(?!admin\.|currency\.switch\')/', $code)) {
                $problems[] = "{$path}: route() loses the language — use store_route()";
            }
            if (preg_match('#["\']/admin\b#', $code)) {
                $problems[] = "{$path}: hard-coded /admin (the admin path is configurable)";
            }
            if (preg_match('/fonts\.(googleapis|gstatic)\.com/', $code)) {
                $problems[] = "{$path}: Google Fonts (blocked; fonts are self-hosted)";
            }
            if (preg_match('/x-show="[^"]*"[^>]*style="[^"]*display\s*:|style="[^"]*display\s*:[^"]*"[^>]*x-show=/', $code)) {
                $problems[] = "{$path}: x-show on an element with an inline display";
            }
        }
        $this->assertSame([], $problems);
    }

    public function test_line_splitting_regexes_are_unicode_aware(): void
    {
        // Without /u, \R also matches byte 0x85 — the second half of Arabic letters such as "م".
        $found = [];
        foreach ($this->files('app', '*.php') as $path => $code) {
            if (preg_match_all('#preg_[a-z_]+\(\s*([\'"])([/\#~]).*?\\\\R.*?\2([a-zA-Z]*)\1#', $code, $m, PREG_SET_ORDER)) {
                foreach ($m as $match) {
                    if (! str_contains($match[3], 'u')) {
                        $found[] = $path.': '.$match[0];
                    }
                }
            }
        }
        $this->assertSame([], $found);
    }

    public function test_english_and_arabic_theme_texts_match(): void
    {
        $en = $this->flatten(require $this->root('lang/en/aurelle.php'));
        $ar = $this->flatten(require $this->root('lang/ar/aurelle.php'));

        $this->assertSame([], array_keys(array_diff_key($en, $ar)), 'missing in Arabic');
        $this->assertSame([], array_keys(array_diff_key($ar, $en)), 'only in Arabic');
        foreach ($en as $key => $text) {
            preg_match_all('/:[a-zA-Z]+/', $text, $a);
            preg_match_all('/:[a-zA-Z]+/', $ar[$key], $b);
            $this->assertEqualsCanonicalizing(array_unique($a[0]), array_unique($b[0]), "placeholders differ in {$key}");
            $this->assertSame(substr_count($text, '|'), substr_count($ar[$key], '|'), "plural forms differ in {$key}");
        }
    }

    /** @return array<string, string> */
    private function flatten(array $texts, string $prefix = ''): array
    {
        $out = [];
        foreach ($texts as $key => $value) {
            is_array($value) ? $out += $this->flatten($value, $prefix.$key.'.') : $out[$prefix.$key] = (string) $value;
        }

        return $out;
    }
}
