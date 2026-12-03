<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    |
    | The first language is the default and has no URL prefix (/products/x).
    | Every other language is served under its code (/ar/products/x).
    |
    */

    // STORE_LOCALES picks which of these the store uses, e.g. "en" or "en,ar".
    /*
     * Every language the code can run in. Which of them a store actually uses is chosen in
     * Settings → Store details; STORE_LOCALES only sets what a brand-new store starts with.
     */
    /*
     * The designs this installation ships with. The active one is 'theme' below; this is
     * only what the admin shows on Online Store → Themes.
     */
    'themes' => [
        'aurelle' => [
            'name' => 'Aurelle',
            'preview' => 'themes/aurelle/preview.jpg',
            // The design shows 9 products, then "Load more" adds the next 9.
            'per_page' => 9,
            // Online Store → Theme content: the theme's own settings (App\Support\Themes\AurelleOptions).
            'options' => \App\Support\Themes\AurelleOptions::class,
            // Settings → Demo data: how this design's demo shop is imported again.
            'demo' => \App\Themes\Aurelle\DemoData::class,
            // php artisan db:seed: the demo shop; store:demo-reviews: sample reviews; store:demo-reset: photos.
            'seeder' => [\Database\Seeders\AurelleSeeder::class],
            'reviews' => \Database\Seeders\AurelleCatalogSeeder::class,
            'images_command' => 'store:import-aurelle-images',
            // Colours and fonts are the design's (design.css): Customize shows a note instead of pickers.
            'styles' => false,
            // Artisan commands this theme brings (registered by AppServiceProvider for the console).
            'commands' => [\App\Themes\Aurelle\ImportImages::class],
            // Product editor: which of the shared product fields this theme uses. The product page
            // shows Description, Key ingredients, Benefits, How to use and Specifications, and
            // "Suitable for" skin types.
            'product_fields' => ['dimensions' => false, 'delivery_returns' => true, 'trust_badges' => true, 'configuration' => false, 'specifications' => true, 'beauty' => true],
            // Online Store → Customize: the design's homepage, top to bottom (views/storefront/home/sections).
            'sections' => ['hero', 'categories', 'flash_sale', 'best_sellers', 'offers', 'new_arrivals', 'combos', 'concerns', 'luxe', 'brands', 'journal', 'newsletter'],
        ],
    ],

    'all_locales' => [
        'en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl'],
    ],

    'locales' => array_intersect_key([
        'en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl'],
    ], array_flip(array_map('trim', explode(',', env('STORE_LOCALES', 'en,ar'))))),

    /*
    |--------------------------------------------------------------------------
    | Storefront theme
    |--------------------------------------------------------------------------
    |
    | Each store's design lives in resources/themes/<name>/views. Any page a
    | theme doesn't provide falls back to resources/views (the base theme).
    |
    */

    // Folder name in resources/themes, so any capitals or spaces in .env are ignored:
    // STORE_THEME=Aurelle is the same as aurelle (Windows would find the folder either way).
    'theme' => strtolower(trim((string) env('STORE_THEME', ''))) ?: null,

    /*
     * Read-only admin for a public demo. With this on, admin screens open normally but
     * nothing can be changed. Leave it off for a real shop.
     */
    // The /landing marketing page. Off by default: a buyer's shop should not have the
    // product's own sales page in its search results. Turn it on if you are the one selling.
    'landing_indexable' => (bool) env('LANDING_INDEXABLE', false),

    'demo' => (bool) env('DEMO_MODE', false),

    // Shown on the admin sign-in page while demo mode is on, so visitors can get in.
    'demo_email' => env('DEMO_EMAIL', 'admin@example.com'),
    'demo_password' => env('DEMO_PASSWORD'),
    // Public demo only: the hourly reset also rebuilds a year of sample orders (store:demo-history),
    // so the dashboard and reports stay full.
    'demo_history' => (bool) env('DEMO_HISTORY', false),

    // Other sites allowed to show the public pages in an iframe (App\Support\FrameAncestors):
    // space- or comma-separated origins. Empty: only this site. The admin is never framable.
    'allow_framing_from' => env('ALLOW_FRAMING_FROM', ''),

    // Name of the guest cart cookie (App\Services\Cart\CartService).
    'cart_cookie' => env('CART_COOKIE', 'cart'),
    // The demo login's role: "manager" (no Settings) or "owner" (sees everything). Either way
    // nothing can be saved while DEMO_MODE is on.
    'demo_role' => in_array(strtolower((string) env('DEMO_ROLE', 'manager')), ['owner', 'manager'], true) ? strtolower((string) env('DEMO_ROLE', 'manager')) : 'manager',

    'default_locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Money
    |--------------------------------------------------------------------------
    |
    | All prices are stored in the base currency. Other currencies are
    | display/checkout conversions using exchange rates set in the admin.
    |
    */

    'base_currency' => env('STORE_CURRENCY', 'AED'),

    // Timezone used when showing dates to the store owner and customers.
    // Dates are always stored in UTC.
    'display_timezone' => env('STORE_TIMEZONE', 'Asia/Dubai'),

    /*
    |--------------------------------------------------------------------------
    | Admin panel
    |--------------------------------------------------------------------------
    */

    'admin_path' => env('ADMIN_PATH', 'admin'),

    'uploads' => [
        'disk' => env('STORE_UPLOAD_DISK', 'public'),
        'max_image_kb' => 2048,
    ],


    /*
    | Where the store delivers. Keys are stored on orders; names come from lang files.
    */
    'emirates' => ['abu_dhabi', 'dubai', 'sharjah', 'ajman', 'umm_al_quwain', 'ras_al_khaimah', 'fujairah'],

    /*
    | Orders paid by card that aren't paid within this many minutes are cancelled
    | and their stock released (php artisan orders:release-unpaid, every 10 minutes).
    */
    'unpaid_order_minutes' => (int) env('UNPAID_ORDER_MINUTES', 60),

    'order_number_prefix' => env('ORDER_NUMBER_PREFIX', 'AU-'),
];
