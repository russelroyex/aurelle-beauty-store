# Working on Aurelle

A guide for whoever picks this up next — a developer or an AI coding tool.

## What this is

A single-store ecommerce application. One admin panel, one storefront, one database. It is
not multi-tenant: one installation serves one shop.

Laravel 12 · PHP 8.2+ · MySQL 8 / MariaDB 10.6+ · Blade + a small theme script (storefront),
Alpine.js + Tailwind CSS 4 (admin) · Vite.

## How it is laid out

    app/
      Actions/          One job each, called by controllers (PlaceOrder, SaveProduct)
      Console/Commands/ store:* commands — launch-check, demo-reset, demo-data, demo-history, admin, demo-admin
      Enums/            OrderStatus, PaymentStatus, FulfillmentStatus, ProductStatus
      Http/
        Controllers/
          Admin/        The admin, grouped by area (Catalog, Sales, Settings, …)
          Storefront/   The shop
        Middleware/     Locale, admin authorisation, demo mode, security headers
        Requests/       Validation, one class per form
      Models/           Eloquent models; translatable fields use a `$translatable` array
      Services/         The thinking parts: Cart, Checkout, Orders, Payments, Returns,
                        Shipping, Settings, Notifications, Catalog, Seo
      Support/          Money, Localization, Countries, RichText — small value types and helpers
      Support/Themes/   The Aurelle theme's data helpers (homepage, listing, product, bag, options)
      Themes/Aurelle/   DemoData (Settings → Demo data → Import), DemoImages (the design photos) and
                        ImportImages (store:import-aurelle-images, registered from config)
    database/
      migrations/       The schema, in order
      seeders/          AurelleSeeder (the shop) → AurelleCatalogSeeder, AurelleHomeSeeder,
                        AurellePagesSeeder; their data is in seed-data/aurelle-*.json
      schema.sql        The same schema as plain SQL   } rebuilt by tools/build-sql.sh
      seed.sql          The demo data as plain SQL     }
    resources/
      views/admin/      The admin screens
      views/emails/     Email templates
      themes/aurelle/   The storefront design: views, css, js, landing page — self-contained;
                        its README.md lists what each page reads from the admin
    lang/en, lang/ar    Admin, store and theme texts (theme texts are editable in the admin)
    routes/
      web.php           Storefront routes, registered once per language (storefront.php,
                        storefront-extras.php for the journal, combos, brands, points, PayPal)
      admin.php         Everything behind /admin (admin-commerce.php: concerns, combos,
                        journal, Glow rewards)
      console.php       Scheduled work
    tests/Feature/      Almost everything; grouped by area

## Conventions that matter

**Money is never a float.** `App\Support\Money` holds minor units. `$money->minor` is an
integer; `price()` and `price_order()` format it. Adding two Money values in different
currencies throws.

**Translatable fields** are arrays keyed by locale: `['en' => 'Sofa', 'ar' => 'أريكة']`. Read
them with `$model->name` (current locale) or `getTranslation('name', 'ar', false)`.

**Settings** live in the database, through `settings()`. `settings()->get('general.logo')`,
`settings()->trans('general.store_name')` for translatable ones. Credentials (Stripe, SMTP)
are encrypted with `APP_KEY` — changing that key makes them unreadable.

**Languages.** Storefront routes are registered once per language: `products.show` in English,
`ar.products.show` in Arabic. Use `store_route()` in storefront views, never `route()`, or
links lose the language. Which languages exist is a setting, not config.

**Lazy loading is off.** Eloquent throws on an unloaded relation rather than quietly running
extra queries. Eager load, or call `loadMissing()` explicitly.

**Alpine and `x-show`.** Never put `x-show` on an element that has an inline `display` — the
directive overwrites it and the element comes back wrong. There is a test that fails the build
if you do (`BladeTemplatesTest`).

**The theme is replaceable.** `resources/themes/<name>/views` is searched before
`resources/views`, so a theme overrides any storefront view. `STORE_THEME` picks the theme.
Nothing in `app/` should know a theme's name.

## Rich text

Fields written in the admin's HTML editor (`<x-admin.translatable-input rich>`, Jodit 4 in
`resources/js/admin/rich-text.js`) are listed in the model's `$richText` and cleaned on save by
`Models\Concerns\HasRichText` → `App\Support\RichText::clean()` (allow-list: paragraphs,
headings, bold, italic, lists, links, quotes, tables, images from this site or https, videos,
YouTube/Vimeo players; scripts, event handlers and other styles are removed). Print them only with `{!! \App\Support\RichText::render($value) !!}`; use
`RichText::text()` for cards, meta tags and search.

## Where payments, shipping and the key features live

| What | Where |
| --- | --- |
| Payment gateways (Stripe, PayPal, Tabby, cash on delivery) | `app/Services/Payments/*Gateway.php`, chosen by `PaymentManager.php`; webhooks in `app/Http/Controllers/StripeWebhookController.php`, `PayPalController.php`, `TabbyController.php` |
| Shipping (flat rates, Aramex, UPS: rates and labels) | `app/Services/Shipping/` (`ShippingService.php` collects the rates; `AramexCarrier.php`, `UpsCarrier.php` quote and book); labels from `app/Http/Controllers/Admin/Sales/ShipmentController.php` |
| Placing an order | `app/Actions/Checkout/PlaceOrder.php` |
| Glow points (earn and redeem) | `app/Services/Rewards/RewardsService.php` |
| Combo packages | `app/Models/Combo.php`, `app/Services/Promotions/ComboDeals.php` |
| English / Arabic switching | `app/Http/Middleware/SetStorefrontLocale.php`, routes registered per language in `routes/web.php` |
| Admin (Blade, no Filament) | `app/Http/Controllers/Admin/`, `resources/views/admin/` |

## Building the front-end

    npm ci
    npm run build      # admin CSS/JS and the theme's files, into public/build
    npm run dev        # while working on them

## Running the tests

    php artisan test                          # all of them
    php artisan test --filter AurelleBuying   # one group

They use an in-memory SQLite database and need no setup. Some seed the full demo shop, which
is slower but realistic.

Guard tests worth knowing about:
- `BladeTemplatesTest` — the `x-show` rule above, and a few other template mistakes
- `LaunchTest` — the pre-launch checklist behaves
- `DemoModeTest` — a real shop still saves when demo mode is off
- `CodeRulesTest` — no class over 300 lines, theme names only in `app/Themes` and
  `app/Support/Themes`, design.css byte for byte, no inline handlers or un-nonced scripts in
  theme views, `store_route()` not `route()`, both languages complete
- `AccessControlTest` — admin route walker, storefront write-route limits, IDOR checks
- `SchemaFileTest` — schema.sql/seed.sql match the migrations

## Things that will bite you

- `Mailable` already defines `$locale`, `locale()` and `text()`. A new mailable must not
  reuse those names.
- `Money::minor` is a property, not a method.
- The admin path is configurable (`ADMIN_PATH`); never hardcode `/admin` in a link.
- A folder in `public/` named after a route makes the web server serve the folder instead —
  the landing page lives in `resources/themes/aurelle/landing/` and is served by a route.
- Every storefront text comes from `lang/*/aurelle.php` through `ThemeTexts`, so an admin
  can override it (Online Store → Theme content). Add new wording there, never in a view.
  A text with links or bold parts goes through `Aurelle::withHtml()`, never `{!! __() !!}`.
- The Aurelle CSS: `design.css` is the design's file, never edited. `layout.css` holds the
  design's inline layout values, `extras.css`/`pages.css` the shop's additions and `rtl.css`
  the Arabic mirroring — each rule with a comment saying why.
- Regexes that split text by line need the `u` flag (`/\R/u`): without it `\R` matches byte
  0x85, the second half of Arabic letters such as "م".
- Order links go only through `App\Support\OrderAccess::url()`.
- Products: which shared fields a theme uses is `store.themes.<theme>.product_fields`; hidden
  fields keep their saved values.
- The storefront header uses a backdrop blur, which makes it the containing block for anything
  `position: fixed` inside it. Panels that must cover the page are teleported to the body.

## Demo data (Settings → Demo data, `store:demo-data`)

- `App\Services\Demo\DemoDataRun` runs a removal or an import one step at a time; the page posts
  `/admin/settings/demo-data/step` until it is finished. Where it is up to is kept in
  `storage/app/private/demo-data.json`, so reloading carries on. The page never follows a
  redirect on `/step` (it is POST only); keep `redirect: 'manual'` in `resources/js/admin/demo-data.js`.
- What is removed: `DemoDataRemoval::GROUPS` (whole tables; foreign keys take the children).
  Groups whose tables this store does not have (the journal) are not offered. Statistics never
  include `admin_views` (the admins' saved filters).
- What Import does comes from the theme: `config('store.themes.aurelle.demo')` names a class
  implementing `App\Services\Demo\DemoSource` — here `App\Themes\Aurelle\DemoData`. It calls
  `AurelleSeeder::importCategories()` / `importContent()` and `AurelleCatalogSeeder`,
  which add only what is missing and never the store's details or currencies.
- Demo photos are named `aurelle-…` by `App\Themes\Aurelle\DemoImages` (also used by
  `store:import-aurelle-images`). Change a photo or its name there, and removal follows.
- Its request limits are named (`throttle:6,1,demo-data-start`): an unnamed limit shares one
  counter per visitor with every other unnamed limit.

## Adding something

A new admin screen: route in `routes/admin.php` inside the `auth:admin` group → controller in
`app/Http/Controllers/Admin/<Area>` → form request for validation → Blade view in
`resources/views/admin/<area>` → a feature test. Follow an existing area, `Catalog\BrandController`
is a short one to copy.
