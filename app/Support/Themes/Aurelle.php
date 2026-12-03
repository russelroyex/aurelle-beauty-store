<?php

namespace App\Support\Themes;

use App\Models\Media;
use App\Support\RichText;
use Illuminate\Support\Facades\Storage;

/**
 * Small helpers for the Aurelle views: the logo, pictures, content pages split into the design's
 * blocks, and the order timeline. Section data lives in AurelleHome, cards in AurelleCards and
 * the header and footer in AurelleChrome.
 */
class Aurelle
{
    /** The store logo (Settings → Store details), else the design's. */
    public static function logo(): string
    {
        $file = settings()->get('general.logo');

        return $file ? Storage::disk(config('store.uploads.disk'))->url($file) : asset('themes/aurelle/images/aurelle-logo.png');
    }

    /** A media library picture as a CSS background value. */
    public static function bg(?Media $media, string $size = 'large'): string
    {
        return AurelleCards::bg($media, $size);
    }

    /** "1,240" → "1.2k" style counts are not used by the design: plain thousands separators. */
    public static function count(int $n): string
    {
        return number_format($n);
    }

    /**
     * A content page's text split at its headings: [['title' => …, 'html' => …, 'lines' => [...]], …].
     * The text before the first heading comes back with an empty title.
     */
    public static function sections(?string $html): array
    {
        $html = RichText::render((string) $html);
        $parts = preg_split('#<(h[23])[^>]*>(.*?)</\1>#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $out = [];
        $intro = trim((string) array_shift($parts));
        if (strip_tags($intro) !== '') {
            $out[] = ['title' => '', 'html' => $intro, 'lines' => self::lines($intro)];
        }
        for ($i = 0; $i + 2 < count($parts); $i += 3) {
            $body = trim((string) $parts[$i + 2]);
            $out[] = ['title' => trim(html_entity_decode(strip_tags((string) $parts[$i + 1]), ENT_QUOTES | ENT_HTML5)), 'html' => $body, 'lines' => self::lines($body)];
        }

        return $out;
    }

    /** List items (or paragraphs) of a piece of HTML as plain lines. @return list<string> */
    public static function lines(string $html): array
    {
        preg_match_all('#<li[^>]*>(.*?)</li>#is', $html, $m);
        $items = $m[1] ?: (preg_match_all('#<p[^>]*>(.*?)</p>#is', $html, $p) ? $p[1] : []);

        return array_values(array_filter(array_map(fn ($s) => trim(html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5)), $items), fn ($s) => $s !== ''));
    }

    /**
     * A theme text with links or bold parts in it. The text itself is escaped (an admin can
     * change it in Theme content), then each :part is replaced by its HTML.
     *
     * @param  array<string, string>  $parts  placeholder => HTML (already escaped by the caller)
     */
    public static function withHtml(string $key, array $parts): \Illuminate\Support\HtmlString
    {
        $names = array_keys($parts);
        $text = e(__($key, array_combine($names, array_map(fn ($n) => ':'.$n, $names))));
        usort($names, fn ($a, $b) => strlen($b) <=> strlen($a));
        foreach ($names as $name) {
            $text = str_replace(':'.$name, $parts[$name], $text);
        }

        return new \Illuminate\Support\HtmlString($text);
    }

    /** "Title | detail" → ['Title', 'detail']. */
    public static function pair(string $line): array
    {
        $parts = array_map('trim', explode('|', $line, 3));

        return [$parts[0] ?? '', $parts[1] ?? '', $parts[2] ?? ''];
    }

    /** A page's pictures (Content → Pages → Pictures), as media in their order. */
    public static function pageImages(\App\Models\Page $page): array
    {
        $ids = array_values(array_filter((array) ($page->image_ids ?? [])));

        return $ids ? Media::query()->whereKey($ids)->get()->sortBy(fn ($m) => array_search($m->id, $ids))->values()->all() : [];
    }
}
