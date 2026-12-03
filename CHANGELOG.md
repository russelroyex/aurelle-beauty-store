# Changelog

## 1.0.0 — 13 November 2026

The first release of Aurelle, a beauty store built on the Vibe96 store platform (1.4.0): the
same Shopify-style admin, with the Aurelle design as its storefront.

### Storefront
- Every page of the Aurelle design, pixel for pixel at desktop and phone widths: home, shop
  and category pages, search, product, quick view, bag, one-page checkout, order confirmation
  and tracking, account (overview, orders, addresses, wishlist, reviews, Glow points, payment
  methods, profile), combo packages, brand directory and brand pages, journal and articles,
  About, Contact, FAQ, Privacy, Terms, Shipping & returns, sign-in pages and the 404 page.
- English and Arabic with a real right-to-left layout: mirrored arrows and drawers, Arabic
  font (IBM Plex Sans Arabic), letter-spacing off for joined letters, prices and codes kept in
  reading order. Every text is editable in both languages in Online Store → Theme content.
- Homepage of twelve sections, each switched on/off and reordered in Online Store → Customize;
  the flash-sale countdown runs to a date set in Theme content.
- Shop filters: category, brand, skin type, concern, price slider, rating, in stock; grid and
  list views; "Load more".
- Header: mega menus with pictures (Content → Banners), instant search, language picker in the
  globe, currency picker in the top bar.
- Checkout: Country, then a State list for every country, then City; flat Standard and Express
  rates, live Aramex and UPS quotes when switched on; card, PayPal, Tabby or cash on delivery;
  Glow points; saved addresses.
- Fonts are self-hosted; the storefront loads nothing from Google and runs under the strict
  Content Security Policy (no inline handlers, nonce'd scripts only).
- Link previews: every page has a share picture (the hero slide, the product's photo, or
  `public/themes/aurelle/share.jpg`), and the Aurelle icon in the browser tab and on phones.

### New in the admin
- Products → **Concerns** (with icon and picture) and **Combo packages** (fixed-price sets).
- Content → **Journal**: articles, topics, "Editor's pick", products shown with a story.
- Customers → **Glow rewards**: points per dollar, release days, steps, tiers, sign-up /
  review / birthday bonuses; points shown and adjusted on each customer.
- Settings → **Customer accounts**: sign-in options, birthday gift, saved cards.
- Settings → Payments → **PayPal** (with webhook registration); Settings → Shipping → **UPS**
  (rates, labels, markup, services) beside Aramex, and live carriers chosen per country.
- Brands take a hero picture; products take beauty details (type, size, skin types,
  concerns, key ingredients, benefits, how to use) and a Delivery & returns text.

### Store setup
- USD base currency with AED switched on at the peg (3.6725); other currencies added in
  Settings → Currencies. Every country can check out.
- Demo shop: 30 products in English and Arabic, 6 concerns, 7 combo packages, 5 journal
  articles, 8 brands, codes GLOW10 and SCENT20, a K-Beauty "buy 2, get 1" deal.
- `store:import-aurelle-images` downloads the design photos; Settings → Demo data imports and
  removes the demo shop (photos named `aurelle-…`).

### Fixes to the platform
- Changing the base currency rounded every price to a whole unit; prices now convert to the
  cent, and the command's example shows the right amount.
- Text split into lines without Unicode awareness cut Arabic words containing "م" in half
  (trust badges, plain-text pages).
- The shared example exchange rates are put against the new base when the base moves, and
  start switched off.
- Admin price quotes for a draft order no longer ask for the state first.
- Demo data removal keeps brand and concern pictures while their products are kept.
- Theme pages a theme does not have (journal, combos, brand directory, account extras) answer
  404 instead of failing.
- The combo list in the admin no longer fails when a combo's products have pictures.
- `store:launch-check` now fails a shop left in demo mode or still using the demo admin
  password from `database/seed.sql`, and recognises the theme's own demo products and codes.

### Checks
- `CodeRulesTest` (300-line classes, theme name only in theme folders, design.css untouched,
  CSP and language rules in views, both languages complete), `SchemaFileTest`, an admin
  route walker, the storefront write-route limit matrix and IDOR tests for orders, addresses
  and saved cards.
