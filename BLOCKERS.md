# BLOCKERS

Environment constraints, deliberate gaps and follow-ups.

## Environment

### B1 — PHP extensions missing from the system build

The MacPorts PHP 8.3 on this machine has no `intl`, `iconv`, `exif`, `sqlite3` or `pdo_sqlite`. `iconv`, `intl` and `exif` were compiled into `.php-ext/` and are loaded by `bin/php`.

**Impact:** Use `./bin/php` for Artisan commands. Plain `php` fails on NumberFormatter and mail encoding. `artisan serve` also spawns the raw binary, so panel pages 500 on NumberFormatter; run the built-in server through `./bin/php` (command in README) when you need the panels in a browser.

### B2 — No `pdo_sqlite`, so tests use MySQL

The suite runs against `devicecare_test` (see `phpunit.xml`) instead of SQLite. Build `pdo_sqlite` on a normal PHP, then switch the env block back to `sqlite` / `:memory:`.

### B12 — `artisan test` loses the intl flag locally

`artisan test` re-spawns PHPUnit with the real PHP binary, dropping the wrapper's `-d extension=intl`. Filament screens then fail with "intl extension is required". Run the suite with `./bin/php vendor/bin/pest` locally. CI installs intl normally, so `php artisan test` works there.

## Product / scope gaps

### B3 — Razorpay web checkout is complete; test keys still required

The storefront uses standard Razorpay Web Checkout: `checkout.js`, server-side order creation, signature verification and a replay-safe webhook for captured, failed and refunded payments. The fake driver stays the local default. A mobile client still has to open the Razorpay SDK for `/api/v1` orders, but the web flow needs only TEST keys in `.env` (see README).

### B4 — Hindi localisation is complete for the public site

`lang/hi.json` has 515 keys. Every text node in `resources/views/pages`, `resources/views/livewire` and `resources/views/components/site` is wrapped in `__()` (468 extracted strings, all translated), and `LocalizationTest` covers the switcher, home page and signed-in account pages in both locales. Data-driven values (city, brand, product and plan names) stay as stored and are not translated.

### B5 — Referral and rewards are complete

Referral capture (`?ref=`), the account referral page, the points statement and checkout redemption (1 point = ₹1, capped at 50% of the payable amount) are live. Points are deducted inside the order transaction and recorded as a negative `RewardTransaction`.

### B6 — AMC visits are administered manually

Plans can be purchased at `/business/amc/{plan}`, contracts appear in the account area, and `amc:send-expiry-reminders` emails customers 30 days before expiry. Visit scheduling and renewal checkout remain admin-side.

### B7 — Filament relation inputs are complete

Every foreign key in the admin, technician and agent forms is a searchable, preloaded relationship select with a readable label (codes, serial numbers, slot times), and FK tables/infolists show the related label rather than the numeric id. Polymorphic columns (`payable_id`, `reviewable_id`, `certifiable_id`, etc.) remain raw by design.


### B8 — Analytics go as far as operations

Dashboard stats and a 14-day chart, monthly reports, technician performance, scrap by category and GST CSV exist. Cohort, margin and inventory-age analytics are not built.

### B9 — Deployment kit is untested on a real host

`deploy.sh`, Supervisor config, cron sample, `.env.production.example` and GitHub Actions CI exist. The script assumes a Debian-style VPS and has not run in production.

## Integrations

### B10 — No live Razorpay/Shiprocket/SMS credentials

Fake drivers are active locally. Add Razorpay TEST keys to exercise the real web checkout and webhook (steps in README); live payouts, label generation and real SMS/WhatsApp still need production credentials.

### B11 — Media files absent

Product, blog and brand imagery render as branded placeholders; upload real assets through Filament's media library.

## Verification not performed

- No manual browser session through checkout, wizards or Filament CRUD; automated tests cover the flows and every public/panel screen is crawled for HTTP 200.
- No accessibility audit, performance profiling or cross-browser pass.
- Live payment, shipping and messaging providers were not exercised (no credentials).
- F.1 was executed in place (fresh migrate/seed, build and tests) rather than from a brand-new clone.
