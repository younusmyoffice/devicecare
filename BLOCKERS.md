# BLOCKERS

Environment constraints, deliberate gaps and follow-ups. Everything here is known and was not silently skipped.

## Environment

### B1 — PHP extensions missing from the system build

The MacPorts PHP 8.3 on this machine has no `intl`, `iconv`, `exif`, `sqlite3` or `pdo_sqlite`. `iconv`, `intl` and `exif` were compiled from the PHP 8.3.35 source into `.php-ext/` and are loaded by `bin/php`.

**Impact:** All PHP, Composer and Artisan commands must go through `./bin/php`. Plain `php` will fail on `NumberFormatter`, mail encoding and similar.

**Follow-up:** On a standard PHP build, delete `bin/php`, run `composer install` normally and fix the README commands.

### B2 — No `pdo_sqlite`, so tests use MySQL

`sqlite3.so` and `pdo_sqlite.so` were not produced. The test suite therefore runs against the MySQL schema `devicecare_test`, configured in `phpunit.xml`, instead of SQLite `:memory:` as the spec prefers.

**Impact:** Tests require a running MySQL and are slower (~35s). They are otherwise isolated via `RefreshDatabase`.

**Follow-up:** Build `pdo_sqlite` (or use a normal PHP build) and change `phpunit.xml` back to `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`.

## Product / scope gaps

### B3 — API v1 not implemented

Sanctum is installed, the `api` rate limiter exists and models are ready, but no `/api/v1` routes, resources, controllers or docs were built. This is the largest remaining item from Phase 3.

### B4 — Hindi localisation not implemented

No `lang/hi` files and no locale switcher. All copy is English. Routes and views are not wrapped in `__()`.

### B5 — Referral and rewards UI missing

Reward points are awarded by services (`addRewardPoints`) and shown on the account dashboard, but there is no referral dashboard, share link or redemption flow.

### B6 — AMC is catalogue-only

`amc_plans`, `amc_contracts` and `amc_visits` exist and plans render on `/business`, but there is no contract checkout or visit scheduling UI.

### B7 — Filament forms for secondary resources are generated defaults

Fifty admin resources were generated with `--generate`. Key operational resources (repair jobs, orders, buyback, scrap) have usable tables and edit forms, and nav is grouped; but several secondary resources still expose foreign keys as numeric text inputs and JSON columns as raw textareas. Custom resource actions (assign technician, send quote, ship, refund, record weighing, payout) are not wired as Filament actions yet; the services that would back them are implemented and tested.

### B8 — Dashboard widgets and reports not built

The admin dashboard shows Filament's default account widget only. No revenue, repair throughput or scrap-weight widgets, and no report exports.

### B9 — Deployment kit not built

No `deploy.sh`, supervisor configs, queue worker docs, CI workflow or `.env.production.example`. The app is deployable manually but not packaged for ops.

## Integrations

### B10 — No live Razorpay/Shiprocket/SMS credentials

`FAKE` drivers are active. The Razorpay checkout page is implemented (order creation, signature verification, idempotent capture) and the fake gateway is covered by tests, but live checkout, webhook delivery from Razorpay, Shiprocket label generation and real SMS/WhatsApp delivery are unverified.

### B11 — Media files absent

No product photos, blog images or brand logos were generated; the UI renders branded placeholders. Uploading real assets through Filament's media library is the intended next step.

## Verification not performed

- No browser click-through of the account area, wizards or payment page. Public pages were smoke-tested over HTTP (all 200) and the interactive flows are covered by service tests, but no end-to-end browser session was recorded.
- No accessibility audit, performance profiling or cross-browser check.
- Filament panels were verified by route registration and static analysis, not by signing in and clicking through every resource.
