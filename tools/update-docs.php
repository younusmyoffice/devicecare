<?php

$blockers = <<<'MD'
# BLOCKERS

Environment constraints, deliberate gaps and follow-ups.

## Environment

### B1 — PHP extensions missing from the system build

The MacPorts PHP 8.3 on this machine has no `intl`, `iconv`, `exif`, `sqlite3` or `pdo_sqlite`. `iconv`, `intl` and `exif` were compiled into `.php-ext/` and are loaded by `bin/php`.

**Impact:** Use `./bin/php` for Artisan commands. Plain `php` fails on NumberFormatter and mail encoding.

### B2 — No `pdo_sqlite`, so tests use MySQL

The suite runs against `devicecare_test` (see `phpunit.xml`) instead of SQLite. Build `pdo_sqlite` on a normal PHP, then switch the env block back to `sqlite` / `:memory:`.

### B12 — `artisan test` loses the intl flag locally

`artisan test` re-spawns PHPUnit with the real PHP binary, dropping the wrapper's `-d extension=intl`. Filament screens then 500 with "intl extension is required". Run the suite with `./bin/php vendor/bin/pest` locally. CI installs intl normally, so `php artisan test` works there.

## Product / scope gaps

### B3 — Razorpay checkout still needs a client

`/api/v1` (40 routes, Sanctum OTP, documented in `docs/api.md`) creates gateway orders, but the mobile client must open the Razorpay SDK and post the verified signature back to the web verification endpoint. The API never accepts unverified callbacks.

### B4 — Hindi localisation is partial

`lang/hi.json`, `SetLocale` middleware and the EN/हिं switcher exist, but most long-form page copy is still hardcoded English; only shared keys are wrapped in `__()`. Completing M3.8 means extracting every remaining public string.

### B5 — Points cannot be redeemed yet

Referral capture, the account referral page and the points statement are live. Applying points as a checkout discount is not implemented.

### B6 — AMC visits are administered manually

Plans can be purchased at `/business/amc/{plan}` and contracts appear in the account area; visit scheduling and renewal checkout are admin-side.

### B7 — Some Filament forms remain generated defaults

Secondary resources still expose foreign keys as numeric inputs and JSON columns as textareas. Operational actions (assign, quote, status, ship, refund, weigh/pay, final offer/payout) are wired for repair jobs, orders, scrap pickups and buyback requests.

### B8 — Analytics go as far as operations

Dashboard stats and a 14-day chart, monthly reports, technician performance, scrap by category and GST CSV exist. Cohort, margin and inventory-age analytics are not built.

### B9 — Deployment kit is untested on a real host

`deploy.sh`, Supervisor config, cron sample, `.env.production.example` and GitHub Actions CI exist. The script assumes Debian-style VPS and has not run in production.

## Integrations

### B10 — No live Razorpay/Shiprocket/SMS credentials

Fake drivers are active. Live checkout, webhook delivery, label generation and real SMS/WhatsApp are unverified.

### B11 — Media files absent

Product, blog and brand imagery render as branded placeholders; upload real assets through Filament's media library.

## Verification not performed

- No manual browser session through checkout, wizards or Filament CRUD; automated tests cover the flows and every public/panel screen is crawled for HTTP 200.
- No accessibility audit, performance profiling or cross-browser pass.
- Live payment, shipping and messaging providers were not exercised (no credentials).
MD;

file_put_contents(__DIR__.'/../BLOCKERS.md', $blockers."\n");

$decisions = <<<'MD'

## D14 — Versioned API reuses the service layer, not controllers

**Decision:** `app/Http/Controllers/Api/V1` validates input and calls the same services as the website; API resources format money as `{paise, formatted}` and statuses as `{value, label}`.

**Why:** Two frontends must not diverge on pricing, stock reservation, GST or buyback deductions. The API adds no business rules of its own, and `CartService` gained `userCart()`/`totalsFor()` so token-auth requests work without a session.

## D15 — Filament actions call services, not models

**Decision:** Assign, quote, status, ship, refund, weigh/pay and final-offer actions are small Filament actions that delegate to `RepairService`, `OrderService`, `ScrapService` and `BuybackService`.

**Why:** Guards, events, notifications, stock and payouts stay in one place. An action cannot bypass a transition rule by writing a column directly, and every change still produces its audit trail.

## D16 — Localisation scaffolding first, string extraction later

**Decision:** Ship `lang/hi.json`, locale middleware and a switcher now, and translate views incrementally instead of block-releasing a half-translated storefront.

**Why:** Machine-translating marketing copy without review is worse than English for a launch. The plumbing is done, so each page can be extracted and reviewed independently.

## D17 — Security headers are global, CSP is permissive by necessity

**Decision:** Every web and API response carries nosniff, frame, referrer and permissions headers via `SecurityHeaders`; the CSP allows inline/eval because Filament and Livewire require them.

**Why:** A nonce-based policy would need Livewire and Filament integration work and risks breaking the panels; the current policy still blocks third-party script origins and objects.

## D18 — Scheduled work runs through the framework scheduler

**Decision:** Pending online orders expire every 15 minutes, AMC reminders and backups run daily, sitemap generation runs nightly, and failed jobs are pruned weekly via `routes/console.php`.

**Why:** One cron entry (`schedule:run`) plus Supervisor covers all recurring work, and `withoutOverlapping()` prevents duplicate payouts or reminders when a run is slow.
MD;

file_put_contents(__DIR__.'/../DECISIONS.md', $decisions, FILE_APPEND);
echo "docs updated\n";
