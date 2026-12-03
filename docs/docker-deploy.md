# Deploying Aurelle with Docker

Five containers, defined in `docker-compose.yml`:

| Service | What it does |
| --- | --- |
| `app` | PHP 8.3-FPM with the shop (image `aurelle-app`, built from `docker/Dockerfile`) |
| `web` | nginx serving the public files and passing PHP to `app` (image `aurelle-web`) |
| `scheduler` | Same image as `app`, running `php artisan schedule:work` (Notify me, abandoned-bag emails, clean-ups) |
| `queue` | Same image, running `php artisan queue:work` (emails and other background jobs) |
| `db` | MySQL 8.0, data kept in the `db-data` volume |

Uploaded pictures and logs live in the `storage` volume, shared by `app`, `scheduler`, `queue`
and `web`. The images contain no secrets: `.env` is excluded by `.dockerignore` and passed in at
run time.

You need Docker Engine 24+ with the Compose plugin (`docker compose version`).

---

## 1. Try it on your computer

```bash
cp .env.example .env
```

In `.env`, set at least:

```dotenv
DB_PASSWORD=choose-a-password          # used to create the MySQL user
ADMIN_EMAIL=you@example.com            # your Owner account
ADMIN_PASSWORD=Choose-A-Strong-1       # 8+ characters: a letter, a number and a symbol
```

`DB_PASSWORD` is **required**: `docker compose` stops with "required variable DB_PASSWORD is
missing" until it is set. `ADMIN_PASSWORD` must have at least 8 characters with a letter, a
number and a symbol (checked when the account is created); left empty, seeding prints a random
one once.

Then:

```bash
docker compose build
docker compose run --rm app php artisan key:generate --show
```

Copy the key it prints (`base64:…`) into `.env` as `APP_KEY=base64:…`, then:

```bash
docker compose up -d
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan store:import-aurelle-images
```

Shop: **http://localhost:8080** · Admin: **http://localhost:8080/admin** (sign in with
`ADMIN_EMAIL` / `ADMIN_PASSWORD`). Change the port with `APP_PORT=` in `.env`.

Migrations run automatically each time `app` starts (`AUTO_MIGRATE=false` in `.env` to run
them yourself with `docker compose exec app php artisan migrate --force`).

---

## 2. A production server with a domain and HTTPS

### 2.1 The server

Any Linux VPS with 2 GB RAM or more. Install Docker:

```bash
curl -fsSL https://get.docker.com | sh
```

Upload the project (for example to `/opt/aurelle`) and follow step 1, with these `.env`
values:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://shop.example.com
APP_PORT=8080                      # nginx in the container; the proxy below talks to it
SESSION_SECURE_COOKIE=true
DB_PASSWORD=a-long-random-password
DB_ROOT_PASSWORD=another-long-random-password
```

### 2.2 HTTPS in front of the containers

Point your domain's DNS at the server, then put a reverse proxy with a certificate in front of
port 8080. With Caddy (certificates are automatic):

```bash
sudo apt install -y caddy
sudo tee /etc/caddy/Caddyfile >/dev/null <<'CADDY'
shop.example.com {
    reverse_proxy 127.0.0.1:8080
}
CADDY
sudo systemctl reload caddy
```

Or with nginx on the host and Certbot:

```nginx
server {
    server_name shop.example.com;
    client_max_body_size 25M;
    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

```bash
sudo certbot --nginx -d shop.example.com
```

Keep port 8080 closed to the outside (firewall: allow 22, 80, 443 only), so the shop is only
reached through HTTPS.

### 2.3 Check it

```bash
docker compose ps                                   # all four "running" (db "healthy")
docker compose exec app php artisan store:launch-check
```

---

## 3. First sign-in and making it yours

- Admin: `https://shop.example.com/admin`, with `ADMIN_EMAIL` / `ADMIN_PASSWORD`.
  Lost access: `docker compose exec app php artisan store:admin`.
- Store name, logos, contact details: Settings → Store details.
- Every storefront text (English and Arabic), theme pictures: Online Store → Theme content.
- Homepage sections, announcement bar: Online Store → Customize.
- Menus, pages, banners: Content. Payments (Stripe, Tabby, cash on delivery): Settings → Payments.

---

## 4. Demo data from the SQL files instead of the seeder

```bash
docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < database/schema.sql
docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < database/seed.sql
docker compose exec app php artisan store:import-aurelle-images
docker compose exec app php artisan store:admin
```

The SQL demo admin is `admin@example.com` / `Demo-Admin-2026!`; `store:admin` sets your own.

---

## 5. A public demo

In `.env`: `DEMO_MODE=true`, `DEMO_EMAIL`, `DEMO_PASSWORD`, `DEMO_ROLE=owner` (or `manager`).
Then:

```bash
docker compose up -d
docker compose exec app php artisan store:demo-admin
```

The admin sign-in page shows the demo login; nothing can be saved while demo mode is on.

---

## 6. Updating

Upload the new files over the old ones (keep `.env`), then:

```bash
docker compose build
docker compose up -d          # migrations run as app starts
```

---

## 7. Backups

```bash
# Database
docker compose exec -T db sh -c 'mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > backup-$(date +%F).sql
# Uploaded pictures and logs (the "storage" volume)
docker run --rm -v aurelle_storage:/data -v "$PWD":/backup alpine tar czf /backup/storage-$(date +%F).tgz -C /data .
```

Restore the database with the same `mysql` command as in section 4, using the backup file.
(The volume name is `<folder>_storage`; `docker volume ls` shows it.)

---

## 8. If something is wrong

| Symptom | Fix |
| --- | --- |
| `required variable DB_PASSWORD is missing` | Set `DB_PASSWORD` in `.env` |
| 500 error, "No application encryption key" | Put the `key:generate --show` key in `.env` as `APP_KEY`, then `docker compose up -d` |
| `.env` change ignored | `docker compose up -d` (recreates the containers, which re-cache the settings) |
| Product pictures empty | `docker compose exec app php artisan store:import-aurelle-images` (needs internet) |
| Logs | `docker compose logs -f app` and `docker compose exec app tail -n 50 storage/logs/laravel.log` |
