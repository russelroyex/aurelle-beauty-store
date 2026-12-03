<?php

namespace App\Support\Themes;

use App\Models\Banner;
use App\Models\MenuItem;
use App\Services\Cart\CartService;
use App\Services\Currency\CurrencyService;
use App\Services\Navigation\MenuRepository;
use App\Services\Rewards\RewardsService;
use App\Services\Wishlist\WishlistService;
use App\Support\Localization;

/**
 * What the Aurelle header, footer, phone menu and search show, from the admin:
 *   - announcement: Settings → Store details (several messages separated by |)
 *   - menus (Content → Menus): header; mega-1 … mega-9 (the panel under the n-th header item:
 *     top-level items = column titles, their children = links); search-trending; footer-shop,
 *     footer-care, footer-brand; footer-trust (the moving strip)
 *   - mega menu pictures: Content → Banners, placement "Mega menu", sort order = the header
 *     item's place (1 = first), two per item
 *   - contact and social links: Settings → Store details and Settings → Customer accounts
 * Worked out once per page view.
 */
class AurelleChrome
{
    public static function data(): array
    {
        if (request()->attributes->has('aurelle.chrome')) {
            return request()->attributes->get('aurelle.chrome');
        }
        $data = self::build();
        request()->attributes->set('aurelle.chrome', $data);

        return $data;
    }

    private static function build(): array
    {
        $menus = app(MenuRepository::class);
        $currencies = app(CurrencyService::class);
        $summary = app(CartService::class)->summary();
        $user = auth('web')->user();
        $rewards = app(RewardsService::class);

        return [
            'announcements' => self::announcements(),
            'currencies' => $currencies->active()->map(fn ($c) => ['k' => $c->code, 'label' => trim($c->code.' '.($c->symbol ?: ''))])->values()->all(),
            'currency' => $currencies->current()->code,
            'locales' => collect(app(Localization::class)->locales())->map(fn ($meta, $code) => ['code' => $code, 'label' => $meta['native'], 'url' => app(Localization::class)->switchUrl($code)])->values()->all(),
            'nav' => self::nav($menus),
            'trending' => self::items($menus, 'search-trending')->map(fn (MenuItem $i) => $i->label)->filter()->values()->all(),
            'cartCount' => $summary->count,
            'subStr' => price($summary->subtotal),
            'wishCount' => count(app(WishlistService::class)->ids()),
            'user' => $user ? [
                'name' => $user->name,
                'first' => \Illuminate\Support\Str::before(trim($user->name).' ', ' '),
                'initials' => mb_strtoupper(collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')),
                'points' => $rewards->enabled() ? $rewards->balance($user) : null,
                'tier' => $rewards->enabled() ? ($rewards->standing($user)['tier']['name'][app()->getLocale()] ?? $rewards->standing($user)['tier']['name']['en'] ?? null) : null,
            ] : null,
            'footCols' => collect(['footer-shop' => ['shop', '♡'], 'footer-care' => ['care', '☏'], 'footer-brand' => ['brand', '✦']])
                ->map(fn ($meta, $handle) => ['t' => __('aurelle.footer.col_'.$meta[0]), 'key' => $meta[0], 'l' => self::links($menus, $handle)])
                ->filter(fn ($col) => $col['l'] !== [])->values()->all(),
            'trust' => self::items($menus, 'footer-trust')->map(fn (MenuItem $i) => $i->label)->filter()->values()->all(),
            'socials' => self::socials(),
            'contact' => [
                'phone' => settings()->get('general.store_phone'),
                'email' => settings()->get('general.store_email'),
                'whatsapp' => settings()->get('general.whatsapp'),
                'chat' => settings()->get('contact.live_chat_url'),
                'video' => settings()->get('contact.video_url'),
                'tagline' => settings()->trans('general.tagline'),
            ],
        ];
    }

    /** @return list<string> */
    private static function announcements(): array
    {
        if (! settings()->bool('general.announcement_enabled', true)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode('|', (string) settings()->trans('general.announcement_text')))));
    }

    /** The header bar, each item with its mega panel (menu mega-<place>) and pictures. */
    private static function nav(MenuRepository $menus): array
    {
        $here = '/'.ltrim(request()->path(), '/');
        $tiles = Banner::query()->live()->where('placement', 'mega')->with('image')->orderBy('sort_order')->orderBy('id')->get()->groupBy('sort_order');

        return self::items($menus, 'header')->values()->map(function (MenuItem $item, int $i) use ($menus, $here, $tiles) {
            $href = $item->href();
            $path = parse_url($href, PHP_URL_PATH) ?: '/';
            $cols = self::items($menus, 'mega-'.($i + 1))->map(fn (MenuItem $col) => [
                'title' => $col->label,
                'links' => $col->children->map(fn (MenuItem $l) => ['label' => $l->label, 'url' => $l->href()])->values()->all(),
            ])->filter(fn ($c) => $c['links'] !== [])->values()->all();

            return [
                'label' => $item->label,
                'url' => $href,
                'blank' => (bool) $item->open_in_new_tab,
                'sale' => str_contains($path, '/sale') || str_contains($path, '/offers'),
                'new' => str_contains($path, 'new'),
                'active' => $path !== '/' && rtrim($here, '/') === rtrim($path, '/'),
                'mega' => $cols,
                'tiles' => ($tiles->get($i + 1) ?? collect())->take(2)->map(fn (Banner $b) => [
                    'title' => $b->title, 'url' => $b->url ? app(Localization::class)->url($b->url) : $href, 'bg' => AurelleCards::bg($b->image),
                ])->values()->all(),
            ];
        })->all();
    }

    /** @return \Illuminate\Support\Collection<int, MenuItem> */
    private static function items(MenuRepository $menus, string $handle): \Illuminate\Support\Collection
    {
        return $menus->get($handle)?->tree ?? collect();
    }

    private static function links(MenuRepository $menus, string $handle): array
    {
        return self::items($menus, $handle)->map(fn (MenuItem $i) => ['label' => $i->label, 'url' => $i->href(), 'blank' => (bool) $i->open_in_new_tab])->values()->all();
    }

    /** Social links that are set, with the self-hosted icons (public/themes/aurelle/social). */
    private static function socials(): array
    {
        return collect([
            'instagram' => ['Instagram', 'general.instagram_url'], 'tiktok' => ['TikTok', 'general.tiktok_url'], 'facebook' => ['Facebook', 'general.facebook_url'],
            'youtube' => ['YouTube', 'contact.youtube_url'], 'pinterest' => ['Pinterest', 'contact.pinterest_url'], 'x' => ['X', 'general.x_url'],
        ])->map(fn ($meta, $slug) => ['label' => $meta[0], 'url' => settings()->get($meta[1]), 'bg' => 'url('.asset('themes/aurelle/social/'.$slug.'.svg').')'])
            ->filter(fn ($s) => filled($s['url']))->values()->all();
    }
}
