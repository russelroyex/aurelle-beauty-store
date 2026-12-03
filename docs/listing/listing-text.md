# Aurelle — listing text

**Title:** Aurelle — Beauty & Cosmetics eCommerce for Laravel 12 (English + Arabic RTL, Shopify-style Admin)

**Short description:** A complete skincare, makeup and fragrance store: a pixel-perfect storefront
in English and Arabic, a Shopify-style admin, Stripe, PayPal, Tabby and cash on delivery,
flat rates plus live Aramex and UPS quotes, Glow loyalty points, combo packages and a journal.

## Features

**Storefront**
- Pixel-perfect build of the Aurelle design at every width, desktop and phone
- English and Arabic with a real right-to-left layout and Arabic font
- USD and AED out of the box; add any currency, with a picker in the top bar
- Homepage of 12 sections, each switched on/off and reordered from the admin
- Mega menus with pictures, instant search, quick view
- Shop filters: category, brand, skin type, concern, price, rating, stock; grid and list views
- Product page with shades and sizes, "Suitable for" skin types, key ingredients, benefits,
  how to use, specifications, delivery & returns, frequently bought together, reviews with photos
- Bag page with gift wrapping, codes, Glow points and free-delivery progress
- One-page checkout: Country → State list → City, delivery choices, four ways to pay
- Customer account: orders and tracking, addresses, wishlist, reviews, Glow points, saved cards
- Combo packages, brand directory, journal, About, Contact, FAQ, policies, order tracking, 404
- Landing page included

**Payments and delivery**
- Stripe (cards, Apple Pay, Google Pay, saved cards), PayPal, Tabby, cash on delivery
- Flat rates by country, free over an amount, Express; live Aramex and UPS quotes and labels

**Admin (Shopify style)**
- Products with variants and beauty details, concerns, combo packages, brands, inventory, CSV
- Orders with partial fulfilment, refunds, returns, draft orders, payment links, invoices
- Glow rewards: points, tiers, bonuses; customers with their points
- Pages, menus, banners, journal; every storefront text editable in both languages
- Discounts, deals, newsletter, abandoned-bag emails, analytics with live traffic map
- Roles (Owner, Manager, Orders, Content), activity log, backups and clean-up
- Demo data: remove the demo shop after a backup, or import it again — one click

**Under the hood**
- Laravel 12, PHP 8.2+, MySQL 8 / MariaDB, Vite 7, Tailwind 4 (admin)
- Strict Content Security Policy, self-hosted fonts, rate limits on every storefront write
- Docker, VPS, cPanel and XAMPP guides; schema.sql and seed.sql included
- 439 automated tests

## What's new in 1.0.0
- First release: the Aurelle beauty design on the Vibe96 store platform
- New: concerns, combo packages, journal, Glow rewards, PayPal, UPS, saved cards
- New: Arabic right-to-left storefront, State lists for every country
- New: listing filters by skin type and concern; brand pages with pictures
- Fixed: changing the base currency now converts prices to the cent
- Fixed: Arabic words containing "م" could be cut in plain-text sections
