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

### B3 — Payment integrations are code-complete; live keys still required

Web uses Razorpay Checkout and Cashfree JS SDK v3 with server-side verification and replay-safe webhooks. The Flutter app opens the Razorpay SDK and the Cashfree hosted checkout, then verifies server-side (`/orders/{code}/payments/verify`). The fake driver stays the local default. Only TEST/live credentials are outstanding (see README).

### B4 — Hindi localisation is complete for the public site

`lang/hi.json` has 515 keys. Every text node in `resources/views/pages`, `resources/views/livewire` and `resources/views/components/site` is wrapped in `__()` (468 extracted strings, all translated), and `LocalizationTest` covers the switcher, home page and signed-in account pages in both locales. Data-driven values (city, brand, product and plan names) stay as stored and are not translated.

### B5 — Referral and rewards are complete

Referral capture (`?ref=`), the account referral page, the points statement and checkout redemption (1 point = ₹1, capped at 50% of the payable amount) are live. Points are deducted inside the order transaction and recorded as a negative `RewardTransaction`.

### B6 — AMC visits are complete; only real customers/rates are needed

`amc:schedule-visits` builds visit calendars from plan frequency, visits are assigned to technicians, check-in issues a customer OTP, completion stores checklist/photos/notes, PDF reports are downloadable, and renewals pay through the payable checkout. Technicians can run the same flow from the mobile staff mode (`/api/v1/staff/visits/*`).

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

### B13 — Flutter SDK is not installed on this machine

`mobile/` contains the complete app source (customer + staff mode), but `which flutter` finds nothing here, so `flutter pub get`, `flutter analyze` and `flutter test` could not run and no APK/IPA was produced. Build steps:

```bash
# Install Flutter 3.22+ (stable), then:
cd mobile
flutter pub get
flutter analyze                 # expected clean
flutter test                    # models + en/hi parity tests
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8899/api/v1
```

Before store release: set the application id/bundle id, add signing configs, a real FCM `google-services.json`/APNs key (push is env-gated server-side), and confirm the Razorpay/Cashfree keys in the Laravel `.env` match the app environment.

### B14 — Lighthouse scores not measured

No Lighthouse CLI or headless Chrome automation is available to this build, so the P7.6 mobile ≥ 85 targets are unproven. Structural work is in place (indexes, 10-minute product cache, image lazy-loading and intrinsic dimensions). Measure with:

```bash
npx lighthouse http://127.0.0.1:8899 --preset=desktop --view
```

## Real-world items left

- Live Razorpay/Cashfree keys and KYC; RazorpayX/Cashfree Payouts onboarding.
- DLT registration for SMS sender IDs and WhatsApp Business approval.
- Shiprocket live credentials for label generation and pickup tracking.
- Real product/blog photography and final legal copy reviewed by a lawyer (DPDP privacy notice, grievance officer).
- Apple Developer and Google Play accounts for app distribution, plus FCM/APNs credentials.
- Flutter build + `flutter analyze`/`flutter test` on a machine with the SDK (B13).
- Lighthouse run where the CLI is available (B14).

## Verification not performed

- No manual browser session through checkout, wizards or Filament CRUD; automated tests cover the flows and every public/panel screen is crawled for HTTP 200.
- No accessibility audit, cross-browser pass or Lighthouse run.
- Live payment, shipping and messaging providers were not exercised (no credentials).
- F.1 was executed in place (fresh migrate/seed, build and tests) rather than from a brand-new clone.
