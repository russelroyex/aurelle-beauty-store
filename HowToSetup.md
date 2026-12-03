# How to set Aurelle up

Three routes: **XAMPP on your own computer**, **A — a VPS or shared host**, and **B — Docker**. Either gives you a working shop
with demo data in about fifteen minutes.

**You need:** PHP 8.2+ (mbstring, pdo_mysql, gd or imagick, zip, intl, curl, fileinfo,
openssl, tokenizer, xml) · MySQL 8 or MariaDB 10.6+ · Composer 2 · Node 20.19+ or 22 LTS.

**Versions are pinned.** `composer.lock` and `package-lock.json` are part of the project and
list the exact version of every package (Laravel 12.69.2 — the stable Laravel 12 line — Livewire
4.4.5, Jodit 4.17.2, Vite 7.3.7, …); `composer install` and `npm ci` install exactly those.
Tested on MySQL 8.0 and MariaDB 10.11.

### Quick start (one command)

After filling in `.env` (step 4 below), `composer run setup` runs steps 2–5 in order: installs
the PHP packages, creates `.env` if missing, generates `APP_KEY`, migrates, and builds the
front-end. Then run `php artisan db:seed --force` and steps 6–7.

### Required `.env` settings

| Setting | What to put | Notes |
| --- | --- | --- |
| `APP_KEY` | generated | `php artisan key:generate` writes it |
| `APP_URL` | `https://yourdomain.com` | the shop's address, with https |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | never `true` on a public site |
| `DB_DATABASE`, `DB_USERNAME` | your database and user | an empty utf8mb4 database |
| `DB_PASSWORD` | a strong password | 16+ random characters recommended; Docker refuses to start without it |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | your Owner login | 8+ characters with a letter, a number and a symbol. **Empty: seeding prints a random one once** |
| `STORE_THEME`, `STORE_LOCALES`, `STORE_CURRENCY` | `aurelle`, `en,ar`, `USD` | already set in `.env.example` |

---

## XAMPP on your own computer (Windows)

For trying it out or working on it locally. Needs XAMPP with PHP 8.2+, Composer and Node 22.

1. Unzip the project to `C:\xampp\htdocs\fashionlook`.
2. In XAMPP, start **Apache** and **MySQL**. Open phpMyAdmin and create a database `aurelle`
   (utf8mb4_unicode_ci).
3. In a terminal (PowerShell) in that folder:

```
copy .env.example .env
composer install
npm ci
npm run build
php artisan key:generate
php artisan migrate --seed --force
php artisan storage:link
php artisan store:import-aurelle-images
php artisan serve
```

In `.env` set `DB_DATABASE=aurelle`, `DB_USERNAME=root`, `DB_PASSWORD=` (XAMPP's default) and
`APP_URL=http://127.0.0.1:8000` before `migrate`. Open http://127.0.0.1:8000 and
http://127.0.0.1:8000/admin.

If the photos do not download on Windows, PHP cannot check secure connections: download
https://curl.se/ca/cacert.pem, set `curl.cainfo` and `openssl.cafile` to it in `php.ini`,
restart Apache and run `php artisan store:import-aurelle-images` again.

---

## A. VPS or shared hosting — seven steps

### 1. Upload the files

Unzip them on the server. **The web server's document root must point at the `public` folder**,
not the project root. On cPanel: set the domain's document root to `/home/USER/yoursite/public`.

**Web server.** Nginx: copy `deploy/nginx.conf` to `/etc/nginx/sites-available/`, change the
domain and the path, enable it and reload — full steps with HTTPS in **docs/deployment.md**
(Ubuntu, PHP 8.2+, Nginx, MySQL, Composer, Node 22, queue worker, cron). Apache or LiteSpeed:
the `.htaccess` in `public/` is all it needs.

### 2. Install PHP packages

    composer install --no-dev --optimize-autoloader

This installs the exact versions in `composer.lock`.

### 3. Install and build the front-end — do not skip this

    npm ci
    npm run build

Without `npm run build` there is no CSS or JavaScript and **the site will look broken**.

### 4. Create the environment file

    cp .env.example .env
    php artisan key:generate

Then edit `.env`:

    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://yourdomain.com

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1          # Docker users: use "db", the service name
    DB_PORT=3306
    DB_DATABASE=your_database
    DB_USERNAME=your_user
    DB_PASSWORD=your_password

    QUEUE_CONNECTION=sync
    SESSION_SECURE_COOKIE=true

    STORE_THEME=aurelle         # the Aurelle storefront
    STORE_LOCALES=en,ar         # English and Arabic
    STORE_CURRENCY=USD          # prices are kept in US dollars (AED is a second currency)

    ADMIN_NAME="Your Name"
    ADMIN_EMAIL=you@yourdomain.com
    ADMIN_PASSWORD=             # see step 5

**About `ADMIN_PASSWORD`:** set a strong one (8+ characters with a letter, a number and a
symbol) before seeding. If you leave it empty, seeding prints a random password **once** —
copy it immediately, it is not stored anywhere.

**About `DEMO_MODE`:** leave it `false` for a real shop. It exists for a public demo where
anyone may sign into the admin: every screen opens, nothing saves. To set one up, put these in
`.env` first — `DEMO_MODE=true`, `DEMO_EMAIL` (different from `ADMIN_EMAIL`), `DEMO_PASSWORD`
(8+ characters with a letter, a number and a symbol) and `DEMO_ROLE` (`manager`, or `owner` to
show every screen) — then run `php artisan store:demo-admin`, which creates that login and
shows it on the admin sign-in page. The command refuses to run unless `DEMO_MODE=true`.

### 5. Create the database

Make an empty database in utf8mb4, then **both** of these:

    php artisan migrate --force     # creates the tables
    php artisan db:seed --force     # fills the shop AND creates your admin account

**Seeding is not optional on a first install.** Without it you have no categories, no content
pages and no admin account to sign in with.

*Prefer plain SQL?* Some hosts only offer phpMyAdmin:

    mysql -u USER -p YOUR_DATABASE < database/schema.sql    # tables
    mysql -u USER -p YOUR_DATABASE < database/seed.sql      # the demo shop

Use `db:seed` for a fresh install (it reads `ADMIN_*` from your `.env`); use the SQL files to
reproduce the exact demo state, which brings the demo admin `admin@example.com` /
`Demo-Admin-2026!` — change that password the moment you sign in.

### 6. Storage, images and permissions

    php artisan storage:link                   # without this, uploaded images 404
    php artisan store:import-aurelle-images    # downloads the demo photos (products, banners, pages)
    php artisan store:geoip-update             # visitor countries and cities for Analytics → Traffic
    chmod -R 775 storage bootstrap/cache

On cPanel the owner is usually your own user: `chown -R $USER:$USER storage bootstrap/cache`.

### 7. Cache, cron, and the pre-launch check

    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

One cron line (abandoned-bag reminders, unpaid order clean-up, expired token clean-up,
automatic backups and clean-up, and a monthly refresh of the visitor-location file):

    * * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1

**Queue worker** (only if you set `QUEUE_CONNECTION=database`, recommended on a VPS so emails
don't slow down checkout). Run it as a service:

    sudo cp deploy/vibe-queue.service /etc/systemd/system/    # edit WorkingDirectory first
    sudo systemctl enable --now vibe-queue

With `QUEUE_CONNECTION=sync` (shared hosting) no worker is needed.

Then:

    php artisan store:launch-check

It reports anything not ready: debug mode, mail settings, missing HTTPS, demo data left behind.

---

## B. Docker

Needs Docker Engine 24+ with Compose. The images build the PHP packages and the front-end
themselves, so there is nothing to install or compile first. **`docker compose` refuses to
start until `DB_PASSWORD` is set in `.env`** — set it first. The full checklist (domain, HTTPS,
`DB_ROOT_PASSWORD`, `AUTO_MIGRATE`, port mapping, backups): **docs/docker-deploy.md**.

    cp .env.example .env               # set DB_PASSWORD, ADMIN_EMAIL, ADMIN_PASSWORD
    docker compose build
    docker compose run --rm app php artisan key:generate --show    # paste it into .env as APP_KEY
    docker compose up -d                                             # migrations run on start
    docker compose exec app php artisan db:seed --force
    docker compose exec app php artisan store:import-aurelle-images

Shop: **http://localhost:8080** · Admin: **http://localhost:8080/admin**

Five containers: the shop (PHP-FPM), nginx, MySQL, the queue worker (emails) and the scheduler. A production server
with a domain, HTTPS, updates and backups: **docs/docker-deploy.md**.

---

## Starting your own shop: Settings → Demo data

The store installs with the Aurelle demo shop (30 products, their photos and reviews, concerns,
combo packages, the journal, the home page banners, pages and menus). When you are ready to sell your own products:

1. Sign in as the **Owner** and open **Settings → Demo data**.
2. Under **Remove the demo data**, keep the ticked groups (products, pictures, orders,
   customers, marketing, statistics). Leave **Pages, banners and menus** unticked to keep the
   store's layout and change its texts and pictures later.
3. Type `REMOVE` and press **Back up and remove**. A full database backup is made first
   (Settings → Backup & clean-up); if it fails, nothing is removed. Keep the page open until it
   says it is done; if you close it, opening it again carries on.

Never touched: admin accounts, store name and logo, payment, email and delivery settings,
currencies, taxes, email and theme texts. Pictures you uploaded yourself stay; only the demo
photos go. A database backup does not hold picture files — the demo photos come back with
Import.

**Import the demo data** (same page) brings the demo shop back into a store with no products:
products with their photos, and pages, banners and menus the store no longer has. Photos are
downloaded from the internet the first time (then kept in `storage/app/private/aurelle-images`).
Tick **A year of sample orders and customers** for reports that look real — only into a store
that has no orders.

The same from the command line:

    php artisan store:demo-data remove                    # the ticked-by-default groups (asks first)
    php artisan store:demo-data remove --all --force      # everything, pages, banners and menus too
    php artisan store:demo-data remove --only=orders,customers --force
    php artisan store:demo-data import                    # products and content
    php artisan store:demo-data import --with-history     # and a year of sample orders

On a public demo (`DEMO_MODE=true`) the page is hidden and the command refuses; the demo resets
itself (`store:demo-reset`).

### Starting without any demo data

To go live with your own catalogue from the first minute, install as above and then clear the
demo shop straight away:

    php artisan migrate --force
    php artisan db:seed --force                          # settings, currencies, your Owner, the demo shop
    php artisan store:demo-data remove --all --force     # backs up, then removes every demo record

What stays: your Owner account, the store details, currencies (USD with AED), delivery,
payment, email and theme settings. The store opens empty — home, shop, bag and pages all work
with nothing in them. Add your categories, products, pages and menus in the admin, or bring
back any part of the demo later with Settings → Demo data → Import. (Do not import
`database/seed.sql` for this: it *is* the demo shop.)

## A year of demo history (optional)

For a demo or screenshots, `php artisan store:demo-history` adds a year of believable trading —
customers, orders with payments, shipments, refunds and returns, newsletter subscribers and the
analytics funnel — so the dashboard and reports look like a shop that has been open a year. It
only runs on a shop with no orders: made-up orders never go in beside real ones (`--force`
lifts that on a public demo only). `--days=180` makes a shorter history. Settings → Demo data
→ Import runs the same.

## First sign-in

`/admin`, with the `ADMIN_EMAIL` and `ADMIN_PASSWORD` from step 4 (or the demo pair
`admin@example.com` / `Demo-Admin-2026!` if you loaded `seed.sql`). Lost access or want another
Owner: `php artisan store:admin`. Change the password under Settings → Your account, then
remove the demo shop under **Settings → Demo data** when you are ready for your own products.

---

## Production notes

**Email.** `QUEUE_CONNECTION=sync` sends mail as part of the request and needs nothing else.
Only use `database` if you actually run a worker:

    php artisan queue:work

as a service — `deploy/vibe-queue.service` is a systemd example. With `database` and no
worker, **no email ever leaves**.

**Backups.** Settings → Backup & clean-up (Owner only) makes a full database backup on demand
or on a schedule (daily, weekly or monthly — needs the cron line), keeps the newest ones and
removes the rest. Backups are gzipped SQL written by PHP, so no `mysqldump` is needed; they are
stored in `storage/app/private/backups`, never in a public folder. Restore one with
`gunzip < backup-….sql.gz | mysql -u USER -p DATABASE`. Product images are not in the backup —
copy `storage/app/public` as well. Clean-up removes abandoned guest carts, expired sessions,
failed jobs, old statistics, unsent draft orders and unused image folders; it always makes a
backup first, and never touches orders, customers or products. From the command line:
`php artisan store:backup` and `php artisan store:cleanup`.

**Visitor traffic.** Analytics → Traffic shows visitors on a world map, top countries, a live
panel, and the bot hits it leaves out of the numbers. No IP address is stored (each visitor is
a one-way code). Countries and cities come from the free DB-IP City Lite file, downloaded by `php artisan store:geoip-update`
(over 100 MB, to `storage/app/private/geoip`) and refreshed monthly by the cron line. Without
it, traffic is still counted, just without a location.

**Mail server.** Settings → Mail server & security has a **Send a test email** box: it sends a
test to any address and, if it fails, says in plain words what went wrong and how to fix it.

**HTTPS.** Set `SESSION_SECURE_COOKIE=true` and serve over TLS. Some browser features
(clipboard, the share sheet, Apple Pay) are switched off without it.

---

## Making it yours

| What | Where |
| --- | --- |
| Store name, email, phone, address, tax number | Settings → Store details |
| Logos (dark for light backgrounds, white for dark) | Settings → Store details → Logo |
| Colours and fonts | Set by the design, not the admin: rose `#B5606F`, ink `#222634`, gold `#C6A477` in `resources/themes/aurelle/css/design.css`. Copy the theme folder (below), replace those values in the copy, then `npm run build` |
| Browser-tab icon and link-preview picture | `public/favicon.ico`, `public/themes/aurelle/favicon*.png`, `public/themes/aurelle/share.jpg` |
| Languages — English always on, Arabic optional | Settings → Store details → Languages |
| Homepage sections, announcement bar, reassurance cards | Online Store → Customize |
| Every storefront text (English and Arabic), theme pictures, welcome code | Online Store → Theme content |
| Header, mega menus, footer, trending searches | Content → Menus |
| Content pages (About, Contact, FAQ, policies) | Content → Pages |
| Hero slides, promo banners, mega-menu pictures | Content → Banners |
| Countries customers can order from | Settings → Checkout → Countries |
| Delivery rates by country, Aramex and UPS | Settings → Shipping and delivery |
| Skin concerns (shop by concern) | Products → Concerns |
| Combo packages | Products → Combo packages |
| Journal articles and topics | Content → Journal |
| Glow points: earning, tiers, bonuses | Customers → Glow rewards |
| Sign-in options, birthday gift, saved cards | Settings → Customer accounts |
| Flash-sale end date and the design's own pictures | Online Store → Theme content |
| Payments (Stripe, PayPal, Tabby, cash on delivery) | Settings → Payments |
| Email templates, with previews | Settings → Notifications |
| SMTP (with a test email) and reCAPTCHA | Settings → Mail server & security |
| Backups and clean-up (Owner only) | Settings → Backup & clean-up |
| Visitors, countries, who is on the shop now | Analytics → Traffic |

The design lives in `resources/themes/aurelle` (its README lists what each page reads from
the admin). Copy that folder, point `STORE_THEME` at the copy, and you can change the design
without touching the application.

---

## Updating from an earlier version

Upload the new files over the old ones (keep your `.env` and `storage/`), then:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
```

This is Aurelle 1.0.0, the first release; later versions say here what else to run.

`migrate` adds new tables and columns; nothing is lost. Version notes are in `CHANGELOG.md`.

### Page and product texts

- Product page: Products → a product → Short description, Description, Specifications (key
  specs ticked show beside the price), Labels.
- Text under every description: Online Store → Preferences. Reassurance cards: Online Store →
  Customize.
- Pages: Content → Pages — label, headline, introduction, text and pictures; how each page
  reads its text is in `resources/themes/aurelle/README.md`.
- Landing page: `resources/themes/aurelle/landing/` (served at `/landing/`).

## If something is wrong

| Symptom | Cause |
| --- | --- |
| Blank page or 500 | `storage` not writable, or `APP_KEY` not generated |
| No styles at all | `npm run build` not run, or `public/build` not uploaded |
| Images 404 | `php artisan storage:link` not run |
| Product pictures empty | `php artisan store:import-aurelle-images` not run, or the server has no internet access |
| Settings missing in the admin | You are signed in as a Manager (the demo login); run `php artisan store:admin` for the Owner |
| Nothing saves in the admin | `DEMO_MODE=true` — set it to `false` and run `php artisan config:cache` |
| No email arrives | `QUEUE_CONNECTION=database` with no worker — set it to `sync` |
| Empty shop, cannot sign in | `php artisan db:seed --force` not run |
| `.env` changes ignored | run `php artisan config:cache` again |
| Traffic map shows no countries | `php artisan store:geoip-update` not run, or the server has no internet access |
| Test email fails | read the reason under the box: it names the cause (wrong password, blocked port, …) and the fix |
| No automatic backups | the cron line is missing, or the schedule is Off under Settings → Backup & clean-up |
