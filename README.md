# DeviceCare

DeviceCare is a repair, refurbished-laptop retail, buyback and e-waste recycling platform for India. It runs four connected businesses on one Laravel monolith:

1. **Repair** — model-wise priced repairs with doorstep pickup, quote approval and warranty tracking.
2. **Shop** — refurbished and second-hand laptops with condition reports, GST invoicing and delivery.
3. **Buyback** — instant online estimate via a condition questionnaire, doorstep inspection and payout.
4. **E-waste** — rate-card-driven scrap pickups, instant payout and recycling / data-destruction certificates.

The backend ships three Filament panels (`/admin`, `/technician`, `/agent`) and a public Blade + Livewire 3 storefront.

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 12, PHP 8.3 |
| UI | Blade, Livewire 3, Alpine, Tailwind CSS 4 |
| Admin | Filament 4 (three panels, role-gated) |
| Auth | Phone + OTP (session), Sanctum for API tokens |
| Permissions | spatie/laravel-permission |
| Media / audit | spatie/medialibrary, spatie/activitylog |
| PDF | barryvdh/laravel-dompdf |
| Payments | Razorpay (fake gateway in local/test) |
| Shipping | Shiprocket (fake provider in local/test) |
| Tests | Pest 3 + PHPUnit 11 |
| Static analysis | Larastan / PHPStan level 5 |
| Style | Laravel Pint |

Money is stored **only** as integer paise. Formatting uses `App\Support\Money` (Indian lakh/crore grouping, no ext-intl dependency).

## Requirements

- PHP 8.3 with `pdo_mysql`, `mbstring`, `openssl`, `xml`, `curl`, `intl`, `dom`, `fileinfo`
- MySQL 8 / MariaDB 10.6+
- Node 20+ and npm
- Composer 2

## Install from scratch

These are the exact steps a fresh clone needs on a normal PHP 8.3 machine (no pre-built `vendor/`, `node_modules/` or `.env`):

```bash
# 1. Code
git clone https://github.com/younusmyoffice/devicecare.git devicecare && cd devicecare

# 2. Environment (required before Composer package discovery)
cp .env.example .env

# 3. PHP dependencies
composer install --no-interaction --prefer-dist
php artisan key:generate

# 4. Database (MySQL 8 / MariaDB 10.6+)
mysql -u root -e "CREATE DATABASE devicecare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
# point DB_DATABASE/DB_USERNAME/DB_PASSWORD in .env at it

# 5. Schema + reference data + demo data (demo data is skipped in production)
php artisan migrate --seed

# 6. Public storage + front-end build
php artisan storage:link
npm ci
npm run build

# 7. Verify
php artisan app:go-live-check --allow-demo   # staging/demo installs
php artisan test
```

Notes:
- `API_ENABLED=false` by default; set it to `true` only if an external client needs `/api/v1`.
- The seeder creates reference data (cities, catalogue, pages, settings) in every environment, and demo users/jobs only when `APP_ENV` is not `production`.
- The front end needs the Vite build in `public/build`; a missing build shows an unstyled site.
- On the Mac development machine in this repo, replace `php`/`composer` with `./bin/php` and `./bin/php composer.phar` (see the next section).

## Local setup (this machine)

PHP on this Mac is installed through MacPorts and lacks `intl`, `iconv`, `exif` and `pdo_sqlite`. Those extensions were compiled into `.php-ext/` and are loaded by the `bin/php` wrapper. **Use `./bin/php` for every PHP, Composer and Artisan command here.**

```bash
# dependencies
./bin/php composer.phar install
npm install

# environment
cp .env.example .env
./bin/php artisan key:generate

# database (MySQL via XAMPP)
/Applications/XAMPP/xamppfiles/bin/mysql -u root -e "CREATE DATABASE devicecare CHARACTER SET utf8mb4"
./bin/php artisan migrate:fresh --seed

# storage + assets
./bin/php artisan storage:link
./bin/php artisan filament:assets
npm run build

# serve (see note below about the built-in server and intl)
./bin/php artisan serve --port=8899
```

On a machine with a normal PHP build, replace `./bin/php` and `./bin/php composer.phar` with `php` and `composer`.

`artisan serve` starts the built-in PHP server with the raw `php` binary, so on this machine the panel pages lose `intl` and fail with `The "intl" PHP extension is required`. Run the built-in server through the wrapper instead (from the project root):

```bash
cd public
../bin/php -S 127.0.0.1:8899 -t . \
  ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Run `./bin/php artisan filament:assets` after every Filament upgrade; without published assets the panels render unstyled.

## Demo accounts

All demo users have the password `password`; the storefront signs in by OTP, which is `123456` in local mode.

| Role | Panel sign-in (email / `password`) | Phone (storefront OTP) | Panel |
| --- | --- | --- | --- |
| Owner (super admin) | admin@devicecare.in | 9000000001 | `/admin` |
| Store manager | store@devicecare.in | 9000000007 | `/admin` |
| Technician | technician@devicecare.in | 9000000002 | `/technician` |
| Agent | agent@devicecare.in | 9000000003 | `/agent` |
| Customer | — | 9000000004 | storefront |

Demo users are created only outside production.

## Razorpay (web checkout)

Checkout supports standard Razorpay Web Checkout. The order is created server-side, the browser opens `checkout.js` on `/checkout/pay/{code}`, and the signed response is verified on the server before the order is marked paid.

1. Set the gateway driver to `razorpay` and add TEST keys from the Razorpay dashboard:

   ```dotenv
   PAYMENT_DRIVER=razorpay
   RAZORPAY_KEY=rzp_test_xxxxxxxx
   RAZORPAY_SECRET=xxxxxxxxxxxxxxxx
   RAZORPAY_WEBHOOK_SECRET=whsec_xxxxxxxx
   ```

2. Add the webhook in Razorpay → Settings → Webhooks pointing at `https://your-domain/webhooks/razorpay` with events `payment.captured`, `payment.failed` and `refund.processed`, using the same webhook secret.

3. Test cards: `4111 1111 1111 1111`, any future expiry, CVV `123`, OTP `1234` (Razorpay test mode). UPI test handle `success@razorpay` also works.

4. With `PAYMENT_DRIVER=fake` (local default), online orders are marked paid immediately so the flow can be exercised without keys. Production refuses to boot with the fake driver.

Webhook handling is idempotent: replayed `payment.captured` and `refund.processed` events never double-count, and `payment.failed` records the attempt while leaving the order payable.

## Production checklist

```dotenv
APP_ENV=production
APP_DEBUG=false
PAYMENT_DRIVER=razorpay
RAZORPAY_KEY=...
RAZORPAY_SECRET=...
RAZORPAY_WEBHOOK_SECRET=...
OTP_DRIVER=msg91
SMS_DRIVER=msg91
MSG91_AUTH_KEY=...
MSG91_SENDER_ID=...
MSG91_OTP_TEMPLATE_ID=...
WHATSAPP_DRIVER=http
WHATSAPP_API_TOKEN=...
WHATSAPP_PHONE_NUMBER_ID=...
SHIPPING_DRIVER=shiprocket
SHIPROCKET_TOKEN=...
```

When `APP_ENV=production` the app fails fast on boot if any of those drivers or keys is missing, and the fixed OTP `123456` is disabled. The seeder creates reference data only and never demo users; create the first administrator with:

```bash
./bin/php artisan app:create-admin
./bin/php artisan app:go-live-check
```

`app:go-live-check` fails on demo accounts, fake/log drivers, `APP_DEBUG`, missing mail configuration, a missing sitemap, a stale scheduler heartbeat and no recent backup. On a staging copy seeded with demo data, remove it with `./bin/php artisan app:purge-demo-data --force` (keeps the catalogue and settings).

## Cashfree payments and payouts

Both Razorpay and Cashfree are implemented behind `App\Contracts\PaymentGateway`. Enable either or both in **Admin → Settings → Payments & payouts**; customers then choose the gateway at checkout. COD is unchanged. The same flow powers shop orders, repair quote payments (`/pay/repair/{code}`), AMC contracts (`/pay/amc/{code}`) and business quotations (`/pay/business/{code}`).

```dotenv
CASHFREE_CLIENT_ID=TEST_xxxxxxxx
CASHFREE_CLIENT_SECRET=xxxxxxxx
CASHFREE_WEBHOOK_SECRET=xxxxxxxx
CASHFREE_ENV=sandbox
CASHFREE_BASE_URL=https://sandbox.cashfree.com/pg
CASHFREE_API_VERSION=2023-08-01
```

- Sandbox test card: `4111 1111 1111 1111`, any future expiry, CVV `123`, OTP `123456`. Test UPI: `success@cashfree`.
- Webhook: `POST https://your-domain/webhooks/cashfree` with events `PAYMENT_SUCCESS_WEBHOOK`, `PAYMENT_FAILED_WEBHOOK`, `REFUND_STATUS_WEBHOOK`. Signature is `base64(HMAC-SHA256(timestamp + raw body, secret))` sent in `x-webhook-signature` with `x-webhook-timestamp`.
- The server always re-queries `GET /pg/orders/{order_id}/payments/{payment_id}` before marking paid; a browser callback alone is never trusted.

### Payouts (buyback and scrap)

`PAYOUT_DRIVER=manual|cashfree|razorpayx`. Manual records cash/UPI/bank payouts made outside the system; the online drivers register a beneficiary (UPI VPA or bank account + IFSC) and request the transfer.

```dotenv
PAYOUT_DRIVER=cashfree
CASHFREE_PAYOUT_BASE_URL=https://sandbox.cashfree.com
# or RazorpayX
RAZORPAYX_KEY=
RAZORPAYX_SECRET=
RAZORPAYX_ACCOUNT_NUMBER=
```

- Payout webhook: `POST /webhooks/payouts`; `php artisan payouts:poll` (scheduled every 10 minutes) reconciles pending transfers.
- Failed payouts keep the beneficiary details and can be retried from **Admin → Payouts → Retry**, or paid manually.
- Every payout produces a PDF receipt (`/payouts/{payout}/receipt`, owner or staff only) and an activity-log entry.

## Tests and quality gates

```bash
./bin/php -d memory_limit=1G vendor/bin/pest   # Pest suite (450 tests) — see note below
npm run test:e2e              # Playwright browser suite, desktop + mobile (own server on :8898, own DB devicecare_e2e)
npm run test:e2e:desktop      # one viewport only
npm run test:e2e:mobile       # one viewport only
npm run lighthouse            # Lighthouse mobile audit of 5 key pages → storage/lighthouse/
composer run build-release    # upload-ready zip → storage/releases/
php artisan test              # only on a PHP build with intl
./vendor/bin/pint --test      # code style
./vendor/bin/phpstan analyse  # Larastan level 5
npm run build                 # Vite production build
```

The Playwright suite includes `a11y.spec.ts` (axe-core; fails on serious/critical WCAG violations across the storefront, account and checkout pages) and `screenshots.spec.ts` (full-page captures of every public page and each panel dashboard at 375, 768 and 1440 px in `storage/screenshots/`, with a horizontal-overflow assertion).

Tests run against a dedicated MySQL schema, `devicecare_test` (see `BLOCKERS.md` for why SQLite is not used here). Locally, run Pest through `./bin/php`: `artisan test` re-spawns PHP without the wrapper's intl extension, which Filament needs.

**Lighthouse (mobile preset, local, measured 26 Nov 2026)** — `npm run lighthouse`, reports in `storage/lighthouse/`. Targets: Performance ≥ 85, Accessibility ≥ 90, Best Practices ≥ 90, SEO ≥ 95.

| Page | Performance | Accessibility | Best practices | SEO |
| --- | --- | --- | --- | --- |
| Home | 98 | 100 | 100 | 100 |
| Laptop listing | 99 | 100 | 100 | 100 |
| Product detail | 85 | 100 | 100 | 100 |
| Repair booking | 89 | 100 | 100 | 66 (noindex by design) |
| Scrap rates | 89 | 99 | 100 | 100 |

Scores are from the PHP built-in server on this machine; production with OPcache and Cloudflare will be faster.

## Project layout

```
app/
  Enums/            20 backed enums with labels, colours and allowed transitions
  Filament/         Admin (50 resources), Technician, Agent panels
  Http/Controllers/ Public, account, webhook and SEO controllers
  Livewire/         Auth, Repair booking wizard, Shop browser/cart/checkout,
                    Sell quote wizard, Scrap pickup wizard
  Models/           61 domain models
  Services/         Business logic: pricing, cart, orders, repairs, buyback,
                    scrap, inventory, invoices, certificates, notifications
  Support/          Money, CodeGenerator, global helpers
resources/views/
  components/       Layout, header/footer, product card, account nav
  livewire/         Wizard and component views
  pages/            Every public, account and PDF view
database/
  migrations/       Full schema, all in 2026_01_01_* files
  seeders/          DatabaseSeeder with the complete demo dataset
```

## Business rules encoded

- Codes: `RPR-` repairs, `ORD-` orders, `SEL-` buyback requests, `SCR-` scrap pickups, `QTE-` business quotes, `INV-` invoices, `CRT-` certificates.
- Repair lifecycle: booked → technician assigned → picked up → diagnosed → quote sent → approved/rejected → in progress → QC → ready → delivered → completed.
- Quote approval uses an unguessable token link and is required before work starts.
- Buyback pricing = base price − questionnaire deductions, floored at the model's floor price.
- Scrap payout = actual weight × current city rate.
- Orders are GST-inclusive (18%), split CGST/SGST intra-state or IGST inter-state.
- COD is capped by `brand.cod_max_amount` (₹30,000 by default).
- Technician and agent panels only expose records assigned to the signed-in user.

## PWA is the app

There is no native app: the site installs as a PWA on Android (Chrome/Edge install prompt), iOS Safari (Share → Add to Home Screen) and desktop. That keeps one codebase, one deploy and instant updates.

- **Manifest** — `/manifest.webmanifest` is generated from branding settings (name, colours, icons, language) and includes `any` + `maskable` 192/512 icons and three shortcuts.
- **Service worker** — `public/sw.js` caches the public shell only. `/admin`, `/technician`, `/agent`, `/account`, `/cart`, `/checkout`, `/pay`, `/api` and webhooks are never cached or served from cache.
- **Offline** — `/offline` is the navigation fallback; the cart and account pages stay private and require a connection.
- **Install surfaces** — a dismissible install banner plus an “Install our app” section on the home page and the customer dashboard; iOS gets explicit Add-to-Home-Screen steps.
- **Updates** — when a new service worker installs, the page shows an “A new version is ready” bar with a refresh action.
- **Staff apps** — the technician and agent panels are installable too, with their own manifests (`/panel-manifests/technician.webmanifest`, `/panel-manifests/agent.webmanifest`) and `start_url`, and a network-only service worker (`sw-panel.js`) so panel data is never cached.

Web push (VAPID) is the notification channel for installed customers; set `VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY` and opt in from the profile page.

## REST API (off by default)

`/api/v1` exposes catalog, products, repairs, buyback, scrap, cart, orders, account and public tracking with Sanctum OTP tokens, plus a staff surface (`/staff/jobs`, `/staff/visits`, `/staff/pickups`) for technicians and pickup agents.

The API ships **disabled**: set `API_ENABLED=true` in `.env` (config `api.enabled`) to expose it. While disabled, every `/api/v1/*` request returns `404`. The feature tests set the flag in `phpunit.xml`. Full reference and curl examples: [`docs/api.md`](docs/api.md).

## Deployment

Production files live in `deploy/`:

- `deploy.sh` — pull, install, build, migrate and cache on a VPS.
- `deploy/supervisor-devicecare.conf` — queue workers and the scheduler loop.
- `deploy/crontab.example` — one-minute `schedule:run` entry.
- `.env.production.example` — complete production environment template.
- `.github/workflows/ci.yml` — Pint, PHPStan, build and the MySQL-backed test suite.

Health check: `/up`. Scheduled jobs: `orders:expire-pending`, `amc:send-expiry-reminders`, `backup:run`, `sitemap:generate` (see `routes/console.php`).

## Documentation

- `ADMIN_GUIDE.md` — owner/office guide to the admin panel.
- `STAFF_GUIDE.md` — technician and pickup agent daily workflow.
- `GO_LIVE.md` — Hostinger staging → production checklist.

- `PROGRESS.md` — milestone-by-milestone status.
- `DECISIONS.md` — architecture and product decisions with rationale.
- `BLOCKERS.md` — known constraints, environment caveats and follow-ups.

### Additional QA (30 November 2026)

Growth/inventory reports are described in ADMIN_GUIDE.md. PCOV measured 77.04%
line coverage (9,199/11,940 executable statements), with 454 tests / 2,006 assertions
passing. CI now uploads Clover coverage; an 85% threshold is not yet met.

Cross-browser runs: `node scripts/e2e-prepare.mjs` then
`npx playwright test --project=firefox` or `--project=webkit` after
`npx playwright install firefox webkit`. Run them sequentially because they share
the E2E database and report directory. WebKit is an engine test, not actual Safari
or iOS-device certification. Firefox offline emulation has an explicit expected
failure; actual isolated-server shutdown produced the correct offline page.

The clean-clone QA used a separate MySQL schema and the local PHP wrapper for
machine-specific extensions. Do not use the development database for QA seeding.

To reproduce the Firefox real network-loss check against an already seeded QA
schema: `QA_DATABASE=devicecare_e2e node scripts/verify-firefox-offline.mjs`.
It starts its own server on port 8896, registers the worker, stops only that server
and asserts the offline heading on an uncached navigation.

## Support and CRM verification

The assistant uses the fake driver during local QA and automated tests. Staff can use the Support inbox and CRM group in the admin panel. On an existing database, run `./bin/php artisan migrate` and `./bin/php artisan crm:backfill-activities`. The backfill can be repeated.

For an opt-in provider evaluation, configure the live driver, API key, model token prices and a positive budget in a dedicated local evaluation environment. Run `./bin/php artisan ai:eval`. The command uses the 40 synthetic cases in `tests/ai-evals/cases.json` and fixture tool responses. It records pass rate, cost in paise and latency in `storage/ai-evals/report.json`. Actual provider calls incur charges. Tests and CI reject the command.

## Orders, refunds and inbound support

Order amounts, refunds and credit notes use integer paise. Refund submission reserves the requested amount against the capture until the gateway settles or fails it. Both providers reconcile callbacks against the same refund record. Set `RETURN_WINDOW_DAYS` to change the seven-day delivery return window.

Customer product reviews require a delivered purchase and staff moderation. Partner invitations expire after 48 hours and require the invited account to sign in. Staff identity uploads accept JPEG, PNG and PDF files up to 4 MiB. The dedicated private identity disk and the database belong in backups. Set `BUYBACK_PROOF_RETENTION_DAYS` to configure the default 90-day retention for closed buybacks.

Mailgun posts inbound email to `/webhooks/support/email` using `MAILGUN_INBOUND_SIGNING_KEY`. Twilio posts WhatsApp messages to `/webhooks/support/whatsapp` using `TWILIO_INBOUND_ACCOUNT_SID`, `TWILIO_INBOUND_AUTH_TOKEN` and the exact externally configured `TWILIO_INBOUND_WEBHOOK_URL`. Missing credentials disable each endpoint. Signed provider retries are deduplicated. Replies carrying the parent message reference thread under the same sender. Each message accepts at most three JPEG, PNG or PDF attachments of 2 MiB each.
