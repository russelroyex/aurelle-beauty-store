# Aurelle — beauty store, with its admin

A complete online store for skincare, makeup, haircare and fragrance, built on Laravel: a
storefront matching the Aurelle HTML design pixel for pixel, in English and Arabic (real
right-to-left), and a Shopify-style admin that runs products, orders, returns, refunds,
payments, shipping and email without plugins.

- Laravel 12 · PHP 8.2+ · MySQL 8 or MariaDB 10.6+ (checked on MariaDB 10.11)
- Every dependency pinned: `composer.lock` and `package-lock.json` at the root, exact versions
  and `engines` in `package.json`, Node from `.nvmrc`; list in **docs/DEPENDENCIES.md**
- Blade and a small vanilla theme script (storefront), Alpine.js and Tailwind CSS 4 (admin), Vite 7
- Fonts self-hosted (Poppins, Montserrat, IBM Plex Sans Arabic) — nothing loaded from Google
- 439 automated tests

**Who it is for:** beauty brands and retailers selling skincare, makeup, haircare and fragrance,
in English and Arabic, with card, PayPal, Tabby and cash-on-delivery payments.

## Live demo

**https://aurelle.x1980.com** · admin at **https://aurelle.x1980.com/admin** · landing page at
`/landing/`. The demo is read-only and rebuilt every hour.

| Account | Email | Password | Where |
| --- | --- | --- | --- |
| Admin (Owner role, read-only on the demo) | `demo@aurelle.com` | `Try-Aurelle-2026!` | `/admin` — also shown on the sign-in page |
| Customer (orders, Glow points, reviews) | `customer@example.com` | `Demo-Shopper-2026!` | `/login` |

The demo has sample products, brands, combo sets, reviews and a year of orders.

**On your own install** the seeders and `database/seed.sql` create:

| Account | Email | Password | Created by |
| --- | --- | --- | --- |
| Owner (admin) | `ADMIN_EMAIL` from `.env` | `ADMIN_PASSWORD`, or a random one printed once | `php artisan db:seed` (`database/seeders/AdminSeeder.php`) |
| Owner (admin) | `admin@example.com` | `Demo-Admin-2026!` | `database/seed.sql` (bcrypt hash in the file) |
| Customer | `customer@example.com` | `Demo-Shopper-2026!` | `database/seeders/DemoCustomerSeeder.php` and `database/seed.sql` |
| Demo admin | `DEMO_EMAIL` | `DEMO_PASSWORD` | `php artisan store:demo-admin`, only with `DEMO_MODE=true` |

Change or remove these before going live: `php artisan store:launch-check` fails while the
demo password or demo mode is left on.

---

## What is in it

### Storefront (the Aurelle design)
- Homepage of twelve sections — hero slider, categories, flash sale with countdown, best-seller
  tabs, offers with copy-to-clipboard codes, new arrivals, combo packages, shop by concern,
  the luxe collection, brands, the journal, newsletter with welcome code — each switched
  on/off and reordered in Online Store → Customize (`config/store.php:25`)
- Header with mega menus (pictures from Content → Banners), instant search, language picker
  (globe) and currency picker (top bar)
- Shop with category, brand, skin type, concern, price, rating and stock filters; grid/list
  view; "Load more" (`app/Services/Catalog/ProductFacets.php:90`)
- Product page: gallery with zoom, shades and sizes, "Suitable for" skin types, Description /
  Key ingredients / Benefits / How to use / Specifications / Delivery & returns, frequently
  bought together, reviews with photos, "Notify me" when sold out
- Bag page with gift wrapping, codes, Glow points and free-delivery progress; one-page
  checkout in four parts (contact, address with a State list for every country, delivery,
  payment)
- Account: overview, orders with tracking, addresses, wishlist, reviews, Glow points, saved
  cards, profile with birthday
- Combo packages, brand directory and brand pages, journal and articles, About, Contact,
  FAQ, Privacy, Terms, Shipping & returns, order tracking, 404 — all edited in the admin
- Every text editable in both languages (Online Store → Theme content → Texts,
  `app/Services/Theme/ThemeTexts.php:73`)

### Payments and delivery
- Stripe (cards, Apple Pay, Google Pay, saved cards), PayPal, Tabby, cash on delivery —
  keys in Settings → Payments (`app/Services/Payments/PayPalGateway.php:133`,
  `app/Services/Payments/TabbyGateway.php:26`)
- Flat rates by country with free delivery over an amount and Express; live Aramex and UPS
  quotes once switched on (`app/Services/Shipping/ShippingService.php:24`,
  `app/Services/Shipping/UpsCarrier.php:53`); Aramex and UPS labels from the order page
- USD base with AED switched on; any currency added or removed in Settings → Currencies;
  changing the base converts every price to the cent (`app/Services/Currency/BaseCurrencySwitch.php:57`)

### Admin (Shopify style)
- Products with shades/sizes, beauty details (type, size, skin types, concerns, key
  ingredients, benefits, how to use), labels, media; categories; brands with pictures;
  concerns; combo packages; inventory; CSV import/export
- Orders: partial fulfilment, Aramex and UPS shipments, refunds, returns, draft orders,
  payment links, invoices
- Customers with their Glow points (Customers → Glow rewards: earning, tiers, bonuses,
  `app/Services/Rewards/RewardsService.php:149`), reviews, discounts, deals, newsletter,
  abandoned-bag emails, analytics with a live traffic map
- Content: pages, menus, banners, the journal; Online Store: homepage sections, theme
  pictures, sale end date, every text
- Settings: store details, logos, languages, currencies, countries, tax (prices include VAT
  by default), delivery, payments, customer accounts, email templates, mail server,
  reCAPTCHA, backups and clean-up, and **Demo data** (remove or import the demo shop)
- Roles (Owner, Manager, Orders, Content) and an activity log

### Running it
- `store:launch-check` — pre-launch checklist; fails on a real shop left in demo mode or with
  the demo password (`app/Console/Commands/LaunchCheck.php:26`)
- `store:import-aurelle-images` — downloads the design photos (`app/Themes/Aurelle/DemoImages.php:56`)
- `store:demo-data remove|import` — the same as Settings → Demo data (`app/Themes/Aurelle/DemoData.php:36`)
- `store:demo-history` — a year of sample orders, only into a store without orders
- `store:admin` (the Owner account) · `store:demo-admin` (the public demo login)
- `DEMO_MODE=true` for a public, read-only demo

## How the main parts fit

| What | Where |
| --- | --- |
| Order pages open only by their private token | `app/Support/OrderAccess.php:17`, `:23` |
| Saved cards removed only after Stripe confirms the owner | `app/Services/Payments/StripeCards.php:64`, `app/Http/Controllers/Storefront/Account/ExtrasController.php:56` |
| Glow points spent at checkout | `app/Actions/Checkout/PlaceOrder.php:97`, `app/Services/Rewards/RewardsService.php:122` |
| Combo price applied while a whole set is in the bag | `app/Services/Promotions/ComboDeals.php:14` |
| Country → State list → City | `app/Support/AddressFields.php:27`, `app/Support/States.php:15` |
| Homepage data | `app/Support/Themes/AurelleHome.php:47` |
| Theme settings (sale end, pictures) | `app/Support/Themes/AurelleOptions.php:14` |
| Admin-edited texts with links stay escaped | `app/Support/Themes/Aurelle.php:72` |
| Security headers and CSP | `app/Http/Middleware/SecurityHeaders.php:11` |
| Demo data runs, removal groups | `app/Services/Demo/DemoDataRun.php:22`, `app/Services/Demo/DemoDataRemoval.php:22` |
| Storefront routes added for this store | `routes/storefront-extras.php:11` |
| Admin routes added for this store | `routes/admin-commerce.php:6` |
| Right-to-left rules | `resources/themes/aurelle/css/rtl.css:45` |

The design's stylesheet is `resources/themes/aurelle/css/design.css`, unchanged (a test checks
it byte for byte). Everything the shop adds is in `layout.css`, `extras.css`, `pages.css` and
`rtl.css`, each rule with the reason it is there.

## For reviewers: the five headline features in code

| Feature | Code | Route |
| --- | --- | --- |
| Checkout with Stripe, PayPal, Tabby and cash on delivery | `app/Services/Payments/StripeGateway.php:58`, `PayPalGateway.php:91`, `TabbyGateway.php:101`, `CashOnDeliveryGateway.php:37`, chosen by `PaymentManager.php:21`; order placed by `app/Actions/Checkout/PlaceOrder.php` | `POST /checkout` (`routes/storefront.php:57`), webhooks `routes/web.php:46-48` (**docs/webhooks.md**) |
| Aramex and UPS rates and labels | rates: `app/Services/Shipping/AramexCarrier.php:61`, `UpsCarrier.php:53`; labels: `AramexCarrier.php:134` and `:211`, `UpsCarrier.php:113`; all rates gathered by `ShippingService.php:24` | admin `POST /admin/orders/{order}/shipment`, `GET /admin/fulfillments/{fulfillment}/label` (`routes/admin.php:95-96`) |
| Loyalty points earned and redeemed | `app/Services/Rewards/RewardsService.php:149` (earn), `:122` (how many can be spent), `:138` (spend); used in `PlaceOrder.php:97` | `POST /cart/points` (`routes/storefront-extras.php:25`), `GET /account/points` |
| Combo set pricing | `app/Services/Promotions/ComboDeals.php:28`, `app/Models/Combo.php` | `GET /combos`, `POST /combos/{combo}/add` (`routes/storefront-extras.php:19-20`) |
| English / Arabic with right-to-left | routes registered per language `routes/web.php:28`; `app/Http/Middleware/SetStorefrontLocale.php:19`; `dir="rtl"` in `resources/themes/aurelle/views/storefront/layouts/app.blade.php:25`; mirroring in `resources/themes/aurelle/css/rtl.css` | `/ar/…` for every page |

Tests that walk through them: `tests/Feature/Aurelle/AurelleBuyingTest.php` (cash order,
combo price, Glow points spent and earned), `tests/Feature/Checkout/`, and the payment and
shipping tests under `tests/Feature/`.

## For reviewers: who may do what

- **Admin:** every admin route is inside `auth:admin` + `AuthorizeAdminArea`, which maps each
  route to an area and checks the admin's role (Owner, Manager, Orders, Content):
  `routes/admin.php:62`. `AccessControlTest::test_every_admin_route_is_signed_in_and_mapped_to_an_area`
  and `test_each_role_reaches_exactly_its_areas` walk every route.
- **Customers:** account routes sit in `Route::middleware('auth')` (`routes/storefront.php:88`,
  `routes/storefront-extras.php:35`) and read only through the signed-in customer:
  `$request->user('web')->orders()` (`app/Http/Controllers/Storefront/OrderController.php:53`),
  `->addresses()` (`app/Http/Controllers/Storefront/Account/AddressController.php:17`),
  `ProductReview::where('user_id', $request->user()->id)` (`ExtrasController.php:33`).
  `test_a_customer_cannot_reach_another_customers_address` checks it.
- **Guest shopping:** the bag, checkout, newsletter, "Notify me", reviews and order tracking
  work without an account, as in any shop. These writes are CSRF-protected and each has its
  own rate limit; `test_every_storefront_write_route_is_limited_or_needs_a_customer` fails if
  one is added without either. Guest order pages open only by a private token
  (`app/Support/OrderAccess.php:17`).
- **Database:** Eloquent and the query builder only, with bindings. `database/schema.sql` gives
  every table a primary key, and the foreign keys and indexes; the table names behind
  "customers", "loyalty transactions", "reviews" and "combo sets" are in **docs/erd.md**.

## Documentation

- **HowToSetup.md**: XAMPP, VPS (Nginx, queue worker, cron), Docker, first admin, branding
- **docs/deployment.md**: Ubuntu + Nginx + MySQL + HTTPS step by step
- **docs/docker-deploy.md**: Docker in production
- **docs/api-reference.md**: every storefront and admin route, who may call it, its rate limit
- **docs/webhooks.md**: Stripe, PayPal and Tabby webhooks
- **docs/erd.md**: database diagram and table names
- **docs/security.md**, **docs/DEPENDENCIES.md**, **docs/launch-checklist.md**
- **CLAUDE.md**: a guide for developers and AI coding tools

## Screenshots

| | |
| --- | --- |
| ![Home](docs/screenshots/store-1-home.jpg) | ![Shop](docs/screenshots/store-2-shop.jpg) |
| ![Product](docs/screenshots/store-3-product.jpg) | ![Checkout](docs/screenshots/store-4-checkout.jpg) |
| ![Admin dashboard](docs/screenshots/admin-1-dashboard.jpg) | ![Admin orders](docs/screenshots/admin-2-orders.jpg) |

## Installing

See **HowToSetup.md**: XAMPP, a Linux server (VPS or cPanel) or Docker, the database, the
cron job, the visitor-location file, starting without demo data, and where everything is
edited. Docker in production: **docs/docker-deploy.md**. Security: **docs/security.md**.

## Tests

    php artisan test

They use an in-memory SQLite database and need no setup.

## Licence

See **LICENSE-NOTE.md**. Sold as source; one licence covers one production store.
