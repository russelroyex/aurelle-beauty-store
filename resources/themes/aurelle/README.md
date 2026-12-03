# Aurelle theme

The storefront of the Aurelle design (`STORE_THEME=aurelle`), version 1.0.0. Views in
`views/` override the base storefront views of the same name; the admin is the platform's own.

## Files

| Folder | What |
| --- | --- |
| `views/storefront/` | Every page; class names are the design's (`home-hero__div-12`) |
| `views/components/store/` | Product card, account frame, sign-in frame, icons |
| `css/design.css` | The design's `assets/css/custom.css`, unchanged (a test checks it) |
| `css/layout.css` | The layout values the design's script set inline, as CSS |
| `css/extras.css`, `css/pages.css` | What the shop adds (empty states, bag page, rich text, …) |
| `css/rtl.css` | Arabic: mirrored arrows and drawers, no letter-spacing, number order |
| `css/theme.css` | Imports the above and the self-hosted fonts |
| `js/` | Vanilla scripts, no Alpine: header, bag, sliders, product, listing, checkout, effects |
| `landing/` | The landing page, served at `/landing/` with its own fonts in `landing/vendor` |
| `icons.php` | The design's line icons |

Texts: `lang/en/aurelle.php` and `lang/ar/aurelle.php`, overridable in Online Store → Theme
content → Texts. Data helpers: `app/Support/Themes/Aurelle*.php`. Demo shop:
`database/seed-data/aurelle-*.json`.

## What each page reads from the admin

| Page | From |
| --- | --- |
| Announcement bar | Online Store → Customize → Announcement (one message per `\|`) |
| Header menu, mega menus | Content → Menus `header`, `mega-2` … `mega-7`; mega pictures: Content → Banners, placement Mega (sort order = the menu item's place) |
| Search suggestions | Content → Menus `search-trending` |
| Home: hero | Content → Banners, Hero (text = `subtitle \| badge top \| badge \| from price`) |
| Home: flash-sale tile, combo tile, offers 3–5, luxe | Content → Banners, Promo with sort order 1–6 (offers: text = `description \| big \| small \| small \| code`) |
| Home: flash-sale end, its pictures, luxe pictures, welcome code | Online Store → Theme content |
| Home: categories, best sellers, new arrivals | Categories (top level), the most-sold products, the newest products |
| Home: combos, concerns, brands, journal | Products → Combo packages, Products → Concerns, Products → Brands, Content → Journal |
| Home: newsletter | Theme content (picture, code), Marketing → Discounts (the code) |
| Shop, collections, search | Products and their beauty details; Theme content → listing picture |
| Product page | Product: description, key ingredients, benefits, how to use, specifications, delivery & returns (or Settings → Product page), skin types, reassurances (or Customize) |
| Bag, checkout | Settings → Shipping, Payments, Tax; Customers → Glow rewards |
| Account | Settings → Customer accounts (saved cards, birthday gift) |
| About, Contact, FAQ, policies | Content → Pages (headline `first \| emphasised`, introduction, text, pictures); Contact reads Settings → Store details |
| Order tracking, sign-in, 404 | Theme content → their pictures |
| Footer | Content → Menus `footer-shop`, `footer-care`, `footer-brand`, `footer-trust`; Settings → Store details (address, socials) |
