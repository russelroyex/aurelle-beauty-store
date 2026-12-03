<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A plain HTML page with its own files, served at /landing/.
 *
 * Put the page in resources/landing/ (or a theme's own resources/themes/<theme>/landing/):
 * index.html plus any folders it uses (css/, js/,
 * images/ …). Paths inside the HTML stay relative, exactly as in your download:
 * "assets/style.css" is served from /landing/assets/style.css.
 *
 * /landing and /landing.html redirect to /landing/, so relative paths always resolve.
 * The page is outside the shop: no password gate, and the shop's strict script policy
 * is not applied, so the page's own inline scripts, fonts and CDNs keep working.
 */
class LandingController extends Controller
{
    public function __invoke(Request $request, ?string $path = null): Response
    {
        $root = realpath(self::root());
        abort_unless($root !== false, 404);

        $path = trim((string) $path, '/');

        // "/landing" (no slash): send to "/landing/" so the page's relative links work.
        if ($path === '' && ! str_ends_with($request->getPathInfo(), '/')) {
            return redirect()->to(url('landing').'/'.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        // Nothing hidden (.env, .git …) and nothing outside the folder.
        abort_if(collect(explode('/', $path))->contains(fn ($part) => str_starts_with($part, '.')), 404);
        $file = realpath($root.DIRECTORY_SEPARATOR.$path);
        abort_unless($file !== false && str_starts_with($file, $root), 404);

        if (is_dir($file)) {
            // A sub-folder: same rule as the top, then its index.html.
            if ($path !== '' && ! str_ends_with($request->getPathInfo(), '/')) {
                return redirect()->to(url('landing/'.$path).'/', 301);
            }
            $file .= DIRECTORY_SEPARATOR.'index.html';
            abort_unless(is_file($file), 404);
        }

        // Pages are small: sent whole. Other files (images, fonts, video) are streamed.
        // Two addresses a static page cannot know are filled in here: the shop's home and the
        // admin sign-in (ADMIN_PATH can change it), written as {{shop_url}} and {{admin_url}}.
        if ($this->isHtml($file)) {
            $html = strtr((string) file_get_contents($file), [
                '{{shop_url}}' => e(url('/')),
                '{{admin_url}}' => e(\Illuminate\Support\Facades\Route::has('admin.login') ? route('admin.login') : url('/')),
            ]);

            return response($html, 200, $this->headers($file));
        }

        return response()->file($file, $this->headers($file));
    }

    /** The active theme's own landing page (resources/themes/<theme>/landing), else resources/landing. */
    public static function root(): string
    {
        $theme = (string) config('store.theme');
        $own = resource_path('themes/'.$theme.'/landing');

        return $theme !== '' && is_file($own.DIRECTORY_SEPARATOR.'index.html') ? $own : resource_path('landing');
    }

    /** @return array<string, string> */
    private function headers(string $file): array
    {
        $html = $this->isHtml($file);

        $headers = [
            'Content-Type' => $this->type($file),
            'Cache-Control' => $html ? 'no-cache' : 'public, max-age=86400',
        ];

        if ($html) {
            // Keeps the shop's strict policy (nonce-only scripts) off this page; only framing is limited.
            // Framing: this site plus ALLOW_FRAMING_FROM (App\Support\FrameAncestors).
            $headers['Content-Security-Policy'] = \App\Support\FrameAncestors::directive()."; base-uri 'self'; object-src 'none'";
            if (! config('store.landing_indexable')) {
                $headers['X-Robots-Tag'] = 'noindex';
            }
        }

        return $headers;
    }

    private function isHtml(string $file): bool
    {
        return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['html', 'htm'], true);
    }

    private function type(string $file): string
    {
        $types = [
            'html' => 'text/html; charset=UTF-8', 'htm' => 'text/html; charset=UTF-8', 'css' => 'text/css; charset=UTF-8',
            'js' => 'text/javascript; charset=UTF-8', 'mjs' => 'text/javascript; charset=UTF-8', 'json' => 'application/json',
            'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
            'webp' => 'image/webp', 'avif' => 'image/avif', 'ico' => 'image/x-icon', 'mp4' => 'video/mp4', 'webm' => 'video/webm',
            'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf', 'txt' => 'text/plain; charset=UTF-8',
            'pdf' => 'application/pdf', 'xml' => 'application/xml',
        ];

        return $types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? (mime_content_type($file) ?: 'application/octet-stream');
    }
}
