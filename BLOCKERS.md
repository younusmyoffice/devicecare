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

Web uses Razorpay Checkout and Cashfree JS SDK v3 with server-side verification and replay-safe webhooks; the API exposes the same server-authoritative init/verify endpoints for integrations. The fake driver stays the local default. Only TEST/live credentials are outstanding (see README).

### B4 — Hindi localisation is complete for the public site

`lang/hi.json` has 515 keys. Every text node in `resources/views/pages`, `resources/views/livewire` and `resources/views/components/site` is wrapped in `__()` (468 extracted strings, all translated), and `LocalizationTest` covers the switcher, home page and signed-in account pages in both locales. Data-driven values (city, brand, product and plan names) stay as stored and are not translated.

### B5 — Referral and rewards are complete

Referral capture (`?ref=`), the account referral page, the points statement and checkout redemption (1 point = ₹1, capped at 50% of the payable amount) are live. Points are deducted inside the order transaction and recorded as a negative `RewardTransaction`.

### B6 — AMC visits are complete; only real customers/rates are needed

`amc:schedule-visits` builds visit calendars from plan frequency, visits are assigned to technicians, check-in issues a customer OTP, completion stores checklist/photos/notes, PDF reports are downloadable, and renewals pay through the payable checkout. Technicians can run the same flow from the installable technician panel, or from `/api/v1/staff/visits/*` when the API is enabled.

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

### B14 — Lighthouse measured (resolved)

Measured 24 Nov 2026 with `npm run lighthouse` (mobile preset, Playwright Chromium). All targets met; scores in README. The repair booking page scores SEO 66 because it is deliberately `noindex`. Removing a `backdrop-blur` on the home hero took home performance from 59 to 98.

## Real-world items left

- **Staging deploy (B15):** the staging site `https://digiscrap.mytechpark.com` (Hostinger shared hosting, no SSH) cannot be reached or changed from this development machine; the cron entry, heartbeat and sitemap checks still have to be run there. Use `deploy/hostinger-setup.sh` and GO_LIVE.md.
- **Legal review (B16):** the seeded policy pages are professional drafts, flagged **Draft — requires legal review** in Admin → Pages (admin-only). A lawyer must review DPDP privacy wording, grievance officer details and e-waste compliance before launch; then clear the flag.
- Live Razorpay/Cashfree keys and KYC; RazorpayX/Cashfree Payouts onboarding.
- DLT registration for SMS sender IDs and WhatsApp Business approval.
- Shiprocket live credentials for label generation and pickup tracking.
- Real product/blog photography and final legal copy reviewed by a lawyer (DPDP privacy notice, grievance officer).
- First deploy to a real Hostinger staging site (B9) following GO_LIVE.md.

## Verification not performed

- Live payment, shipping and messaging providers were not exercised (no credentials).
- The release zip was booted locally (key pages 200) but has not been deployed to a real host.
- Browser E2E covers Chromium only (desktop 1366×768 and mobile 390×844); Safari/Firefox not run.
- axe-core is now wired into the E2E suite (`tests/e2e/a11y.spec.ts`) and green on desktop and mobile; Lighthouse accessibility is 94–97 on the key pages.
- No fresh `git clone` install test; installs were verified in place and via the release zip.

### B17 — Line coverage cannot be measured locally

The PHP build behind `./bin/php` has neither `xdebug` nor `pcov`, so
`pest --coverage` cannot run. Coverage is evidenced by the module matrix in
`AUDIT.md`; on CI or a normal PHP build, install `pcov` and add
`--coverage --min=85` to the gate.

### B18 — Model factories (resolved)

Factories now exist for the models that carry lifecycle status: `Product`, `Order`,
`RepairJob`, `Address`, `Coupon`, `Review`, `ScrapPickup`, `BuybackRequest` and
`AmcContract`, each with named states (`->shipped()`, `->quoted()`, `->collected()`,
`->active()`, …). `tests/Feature/FactoryTest.php` creates every state and asserts the
enum casts, so a drifting factory fails the suite. Lookup tables (cities, brands,
services, settings) are still seeded rather than factory-built; no test needs them.

## 2026-11-30 QA/content checkpoint

- PCOV locally compiled: line coverage measured 77.04% (9,199/11,940); B17 tooling limitation resolved, 85% target not met.
- Analytics implemented in working tree: cohorts, inventory age, recorded inventory gross profit (not company net profit).
- Reference website data is staged under docs/business-content. Real inventory/photos, business contact details, coverage areas and appointment capacity remain unconfirmed.
- Browser QA is underway; Firefox offline emulation and WebKit keyboard navigation need verification.
- Firefox PWA: real network-loss check passed (stopped isolated clone server, navigated to uncached URL, received “You're offline”). Playwright context.setOffline still lets the worker obtain localhost 404; regression is marked expected failure specifically for Firefox, not silently skipped. WebKit fallback passes.
- WebKit keyboard test resolved using Option-Tab for macOS link navigation. Actual Safari application/iOS hardware remains untested; these are Playwright WebKit results.

- WebKit CRUD recheck passed on isolated server :8895. Earlier reused-server request timeout was not reproduced there. Full browser suites were not repeated after targeted fixes. Native Safari/iOS and complete native-size visual review remain outstanding.
- Phase 14: website-sourced drafts now exist in the local database (five products with catalog photos, eight scrap items/rates). Publishing and operational configuration remain incomplete: source pages do not reveal DeviceCare stock or capacity, and multiple unrelated identities cannot form one accurate contact profile. Identity choice requested.
- Expanded source collection includes old/out-of-stock records and 570 listings with no image URL. Missing photos are recorded rather than substituted; supplier availability never becomes DeviceCare sellable stock.
- Full laptop import completed: 3,245 local source drafts, 720 without usable source images. Source coverage is the Cashify all-laptops collection, not all merchandise from every linked website. Activation still requires DeviceCare inventory/condition/warranty decisions.
- Phase 16 staging preview: no local Git remote; connected GitHub account has no matching DeviceCare/scrap repository and Hostinger has no Git deployment attached. Requested repository URL. Staging remains behind Basic Auth; no remote files/database changed. Source previews may be shown on staging, but actual DeviceCare stock/warranty remains unknown. Missing source photos: 720.
- Phase 16 checks complete: full suite had one missing Hindi-key failure, fixed with 5/52 affected tests passing. No fresh full-suite rerun. Code/media packages are local only. Git push and staging publication await the repository URL; actual stock/warranty/photo approvals are still outstanding.
- Repository destination resolved: devicecare origin and both remote branches verified at ec8325e. Hostinger Git linkage remains absent (empty repositories list; gitAutoDeployment null). A GitHub push alone has not deployed the catalog or its separate media archive.
- Phase 18: Hostinger deployment completed manually from dev/ec8325e. Earlier Git linkage/deployment blockers resolved. Account quota constrains duplicate dependencies; release shares matching package directories with separate autoload files. No automatic push webhook; future releases must preserve shared storage and handle changed dependencies separately. See docs/HOSTINGER-STAGING.md. Real stock/warranty approval and 720 photos remain outstanding.

Project AI Kit docs check flags six possible secret matches in reference-products.json; review findings before enabling the check in CI.

- 2026-12-01 AI Kit scanner review resolved. Five listing paths and one image path contained model suffixes ending in sk followed by a hyphen. Six exact reviewed lines are exempted only in their original file. A synthetic credential on a modified line still fails the scanner.

AI/support/CRM production inputs: configure Anthropic and inbound messaging credentials outside Git, confirm business hours and SLA targets. For testing use fakes. Historical measured coverage 77.04%; permanent local coverage driver and target remain open.
Phase 0 gate findings: desktop search assertion expected outdated listing copy (corrected; full rerun pending). Concurrent Lighthouse listing score 89/90, with accessibility, best practices and SEO at 100. Recheck performance without concurrent browser load before treating this as an application regression.

Phase 0 E2E and Lighthouse blockers resolved on sequential full rerun.
Phase 1 live enablement requires provider credentials, approved model-specific token prices in paise and an approved daily budget. Defaults disable live spend. Composer reported 19 advisories across 11 installed packages after SDK installation; dependency remediation and provider pricing review remain open.

Support desk defaults awaiting business approval: Monday–Friday 09:00–18:00 application time; first-response/resolution targets in business minutes are low 480/1920, normal 240/960, high 60/480, urgent 30/240. Email and WhatsApp inbound use fake drivers until channel credentials are configured.

Phase 9 staging access preflight resolved on 3 December 2026. The connected Hostinger API account did not list the site, but the existing deployment SSH identity opened the documented checkout at 711dcc9. A private compressed SQL dump passed integrity and checksum checks. Take a fresh verified backup immediately before applying the release.

Support privacy notice and retention periods require owner/legal review before production. Defaults are 180 days for inactive chats and 365 days for completed tickets.
