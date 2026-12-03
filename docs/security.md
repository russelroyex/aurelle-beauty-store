# Access control

## The admin

Every admin route sits behind `auth:admin` and `AuthorizeAdminArea`, which checks the signed-in
admin has permission for that area. The check fails closed: a route that is not mapped to an
area in `config/admin-permissions.php` is refused (403), so a new screen cannot ship without a permission.
`tests/Feature/Security/AccessControlTest` proves that every admin route is mapped, and that
each role (Owner, Manager, Orders, Content) opens exactly its areas — settings and admin
accounts are the Owner's alone. `RouteProtectionTest` walks the whole route table on every
test run and fails the build if any admin route that writes is reachable without signing in.

Roles and permissions are managed in Settings → Users and permissions. An admin without the
"orders" permission cannot open or change orders, not merely cannot see the menu item.

Three admin routes are deliberately open, and none of them writes shop data:

| Route | Why |
| --- | --- |
| `POST /admin/login` | Signing in |
| `POST /admin/forgot-password`, `POST /admin/reset-password` | Password recovery, rate limited |
| `POST /admin/locale` | The language switch on the login screen. Writes to the session; it only touches the admin's own record when one is already signed in |

## The storefront

Some storefront routes write without a sign-in, because the shop supports guest checkout —
this is deliberate, and each is protected in its own way:

| Route | Protection |
| --- | --- |
| `POST /cart/items`, `PATCH`/`DELETE` on cart lines | CSRF token; the cart is bound to a signed cookie, so one visitor cannot touch another's |
| `POST /checkout` | CSRF, rate limited, and the order is created server-side from the cart — prices and totals are never read from the request |
| `POST /orders/{token}/pay`, `/return` | The token is a long random string on the order; rate limited |
| `POST /products/{slug}/reviews` | Requires a signed-in customer, and a verified purchase before it is published |
| `POST /pages/{slug}/contact`, `/custom-order`, `/newsletter` | CSRF, rate limited, reCAPTCHA v3 when keys are set |
| `POST /wishlist/{product}` | Session-bound; no customer data is written |
| `POST /stock-alerts` ("Notify me") | CSRF, rate limited; stores only the e-mail and the sold-out variant; unsubscribe link is a random token |
| `POST /track-order` | CSRF, rate limited; needs the order number and the e-mail used on it |
| `POST /checkout/email` | CSRF, rate limited; keeps the e-mail on the visitor's own cart for reminders |
| `POST /currency` | Rate limited; writes the display currency to the visitor's session only |
| `POST /webhooks/stripe` | Stripe signature verified with the webhook secret |
| `POST /webhooks/tabby` | Shared secret header checked; the payment is read back from Tabby before anything changes |
| `POST /webhooks/paypal` | Signature verified with PayPal (verify-webhook-signature) before anything changes; the capture's amount and currency must match the order |
| `GET /checkout/paypal/{token}` | Reached only through the order's private token (`OrderAccess`); the payment is captured and checked with PayPal, never trusted from the URL |
| `POST /combos/{combo}/add`, `/cart/points`, `/cart/gift`, `/cart/items/many` | CSRF, each with its own named limit; the bag is priced server-side (a combo's price applies only while its whole set is in the bag) |
| `DELETE /account/payment-methods/{card}` | Signed-in customer; the card is read from Stripe first and detached only if it belongs to that customer's Stripe id |
| `POST /login`, `/register`, `/forgot-password`, `/reset-password` | Guests only, rate limited; reset tokens are single-use and expire (Laravel password broker); new passwords in production need 8+ characters with letters, numbers and symbols and must not appear in known breaches |
| Account routes (`/account/...`) | Require a signed-in customer, and every record is scoped to that customer |

Order pages open only through `App\Support\OrderAccess` — `/orders/{token}` with the order's
48-character random token, rate limited; an order id never opens an order. Every storefront
link to an order is built by `OrderAccess::url()`. `AccessControlTest` checks that every
storefront route that writes has a named request limit or needs a signed-in customer, that
every limit has its own name, and that orders, addresses and saved cards are reached only by
their owner.

## Sign-in and passwords

- 3 wrong passwords for an email from one IP address lock that email for 15 minutes; 10 wrong
  passwords from any addresses within an hour lock it too (IP rotation does not help).
- Password-reset links are single-use (the token is removed when the password changes) and
  expire after 60 minutes; one reset email per address every 5 minutes.
- Changing the admin password needs the current one and is limited to 5 tries per 5 minutes.
- Deactivated admins and customers cannot sign in; a signed-in admin who is deactivated is
  signed out on their next click.
- Passwords are hashed with bcrypt. In production new passwords need 8+ characters with
  letters, numbers and symbols and must not appear in known breaches.

## Data access

- Queries go through Eloquent and the query builder, so values are always bound, never
  concatenated into SQL.
- Deletes are scoped to the owning record — an address is looked up through the signed-in
  customer's own addresses (`$user->addresses()->findOrFail($id)`), so another customer's id
  gives 404; an order line only through its order.
- Every foreign key has an index and an explicit ON DELETE rule (CASCADE or SET NULL).
- Admin credentials for Stripe, SMTP and reCAPTCHA are encrypted at rest with `APP_KEY` and
  are shown masked in the admin.
- Sessions are encrypted; `SESSION_SECURE_COOKIE=true` is expected in production.
- Admin and storefront responses carry a strict content-security policy with per-request
  nonces: no inline event handlers, no inline scripts without the nonce (checked by
  `CodeRulesTest` for every theme view). Theme texts an admin edits are escaped, also those
  with links in them (`Aurelle::withHtml`).

## Searching

Admin screens search case-insensitively, which needs `lower(column)` in the SQL. Every such
query goes through `App\Support\Search`, which is the only place in the codebase that writes
a column name into SQL:

- the **term the visitor typed is always a bound parameter**, never concatenated;
- the **column name is checked against a strict pattern** (`^[a-z_][a-z0-9_]*(->[a-z0-9_]+)*$`)
  and rejected otherwise, so it can only ever be a real column or JSON path.

Outside `App\Support\Search`, the few remaining raw fragments are fixed expressions with no
visitor input: aggregates (`count(*)`, `sum(quantity)`, `min(price)`), the funnel counters
(`count + 1`), a relevance sort whose search term is a bound parameter, and the base-currency
switch, whose column names come from a constant list and whose rate is a validated number.

## Editor content

Product, category, brand and page texts come from the admin's HTML editor. They are cleaned
when saved and again when shown by `App\Support\RichText`, an allow-list sanitiser built on
`DOMDocument`: only formatting tags survive (paragraphs, headings, bold, italic, lists, links,
quotes). Scripts, styles, iframes, images, event-handler attributes and `javascript:` links are
removed; external links get `rel="noopener"`.

## Deleting

- Cart rows are loaded by their cookie token **and** `user_id is null` before removal; a
  signed-in customer's bag is matched on `user_id`.
- Wishlist rows are removed by `user_id` + `product_id`, both from the signed-in customer.
- Unpaid orders are **cancelled, never deleted**, and only when they have no captured payment
  and no shipment against them.
- Customer addresses are looked up scoped to the signed-in customer, then checked again
  before any write.

## Tokens and passwords

- Guest order links carry a 48-character random token, and a token shorter than 40 characters
  is refused outright. If the order belongs to a customer account, a *different* signed-in
  customer is refused even with the token.
- Password reset uses Laravel's broker, which stores a hash of the token, not the token.
  Expired rows are cleared hourly by `auth:clear-resets` on the scheduler.
- Passwords must be at least 8 characters with a letter, a number and a symbol in production,
  and are checked against known-breached lists. The command-line admin tool uses the same
  policy as the web form.
- Sign-in attempts are rate limited per email and IP, with the email **hashed** into the
  throttle key so two addresses can never share a limit.

## Schema notes

Foreign keys carry explicit cascade rules rather than being left to the database default:

| Relationship | On delete |
| --- | --- |
| `categories.parent_id` → `categories.id` | set null — deleting a parent lifts its children to the top level rather than destroying them |
| `orders.user_id` → `users.id` | set null — an order survives the customer's account being closed, because the books must still balance |
| `cart_items.cart_id`, `order_items.order_id`, `return_items.return_request_id` | cascade — a line has no meaning without its parent |
| `products.brand_id` → `brands.id` | set null — a brand can be removed without taking its products with it; the products simply have no brand |

Every foreign key column is indexed. The ones that were missing their own index are added in
`2026_10_10_000100_add_indexes_to_foreign_keys.php`, which checks before adding so it is safe
to re-run.

## Raw SQL

All raw expressions are fixed SQL with no request data in them (`selectRaw('count(*) …')`,
`sum(quantity)`); the one that uses a value — changing the base currency — binds the rate as
a parameter, and its table and column names come from a fixed list and are quoted by the
query grammar. Search terms are always bound (`orderByRaw('… like ?', [$term])`).

## Demo data

The demo accounts in `database/seed.sql` and the seeders (`admin@example.com`,
`customer@example.com`) are for trying the shop; `php artisan store:launch-check` reports them
until they are removed or their passwords changed.

**Settings → Demo data** (removing or importing the demo shop) is guarded like this:

- **Owner only.** Its routes are `admin.settings.*`, which only the Owner role may open
  (`config/admin-permissions.php`); other roles get 403.
- **Backup first.** A removal always starts with a full database backup; if the backup fails,
  nothing is removed. Removing needs the word `REMOVE` typed, and at least one group ticked.
- **Never on a public demo.** With `DEMO_MODE=true` the page, its menu entry and its card are
  hidden, the DemoMode middleware refuses every write (403) before it reaches the page, the page
  itself gives 404, and `store:demo-data` refuses to run.
- **Never the owner's own data by name.** Pictures are removed only when named like the demo
  photos (`aurelle-…`) and nothing kept still shows
  them; uploads of the owner's own stay. Admin accounts, their saved list filters, settings and
  payment keys are never in a group.
- **Never made-up orders beside real ones.** Sample orders are refused while the store has any
  order, by the page and by `store:demo-history` itself.
- **One run at a time**, a step per request (no long request, no queue), with its own request
  limits (`demo-data-start`: 6 a minute; `demo-data-step`: 240 a minute). Every run is written to
  the activity log.

## Notes on automated audit findings

- Admin endpoints: every admin controller extends `Admin\AdminController`, which declares
  `auth:admin` and `AuthorizeAdminArea` on itself, on top of the route group — including the
  product import/export and email preview controllers.
- Customer records: addresses through `$user->addresses()`, account orders filtered by
  `user_id`, guest order and return pages by a 48-character random token — and when such an
  order belongs to an account, only that customer may open it while signed in.
- Refunds and fulfilments are always created through the order they belong to
  (`$order->payments()`, a locked `Order` row).
- There is no raw `CASE`/position SQL in the product importer; it saves through the same
  validated action as the admin product form.
- The cart's write routes run inside the `web` middleware group, so CSRF tokens are checked.

## Framing (iframes)

Public pages (shop, landing page) may be framed by this site and by the origins in
`ALLOW_FRAMING_FROM` (CSP `frame-ancestors`); invalid values are ignored. The admin panel is
never framable: `X-Frame-Options: DENY` and `frame-ancestors 'none'`, whatever the setting.
Tests: `tests/Feature/Security/FramingTest`.
