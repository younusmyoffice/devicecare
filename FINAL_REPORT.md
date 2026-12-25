# DeviceCare launch hardening

The owner-review drafts are ready. The [day-one checklist](docs/DAY-ONE-CHECKLIST.md#files-to-approve) links the inventory, business details and policy wording to approve. Publication and production cutover remain on hold.

## Approved staging service terms, 6 December 2026

Staging serves application commit `21790a2`. A new workshop, pickup/drop or doorstep booking records a ₹0 inspection fee. Essential schedules two visits per annual contract, Business four and Enterprise twelve.

| Check | Measured result |
| --- | --- |
| Local gates | Pest 609 passed (2968 assertions). Pint, PHPStan and Vite passed. Chromium passed 73 desktop and 71 mobile cases. The two screenshot cases assigned to desktop exercised all three widths there. Standalone Lighthouse passed the existing targets on five pages. Performance medians were home 100, laptop-listing 99, product-detail 96, repair-booking 98, scrap-rates 100. |
| Regression checks | Reproduced the hard-coded booking fee, premature repair billing and the pickup API error. Added coverage for all booking modes, historical fees, declined quotes, zero-payment handling, invoice totals, API aliases and AMC purchase dates. The full suite caught a missing Hindi label. It passed after the translation was added. |
| Fresh staging backup | `digiscrap-20261206T170553Z.sql.gz`, 388,009 bytes. Gzip integrity and SHA-256 passed. The dump contained 95 tables including settings, AMC plans, repair jobs, products and pages. SHA-256 `716301915c36c1431d8dc0e1ad876df27356d754d99c5f777fcd3da10ff29b61`. |
| Staging repairs | All three booking modes recorded ₹0. Declining a ₹1,500 quote in each mode produced a ₹0 PDF invoice and blocked online payment. Existing jobs retained their recorded fees. |
| Staging AMC purchases | The purchase controller scheduled 2, 4 and 12 dates at six-month, three-month and one-month intervals respectively. A second scheduling pass added zero visits in each case. The test transactions rolled back. |
| Access and holds at 22:36 IST | Eight protected HTTP probes returned 200, including repair booking, all three plan pages and the catalog. All 3,257 SKUs stayed unpublished, including 3,245 imported previews. All eight policy records and review flags matched the pre-deploy digest. Production cutover is on hold. |

## Release readiness recheck, 6 December 2026

Production cutover is on hold. The request still has placeholders for the three source files, production target and enabled providers. The day-one checklist contains staging references and pending approvals. The public catalog holds 3,257 drafts, including 3,245 imported previews. The review flag on `/privacy-policy` awaits the reviewed wording. BLOCKERS.md lists the exact inputs.

| Check | Evidence |
| --- | --- |
| Published staging site | Nine public, admin and asset checks returned HTTP 200 with staging access. The sitemap listed 84 URLs. Representative preview and demo product URLs returned 404. Guest support handled an empty catalog, empty-cart checkout redirected to the cart, the customer saw the staff reply on `TKT-260023`, and the staff Customer 360 view loaded. |
| Checkout with sample inventory | All six original browser assertions passed on the deployed PHP application on the staging host. An SSH-only fixture used a separate SQLite database and storage, with fake AI, fake payments and logged messages. It included product discovery, cart checkout, ticket submission, customer-visible staff reply, refund and Customer 360. An independent read verified one matching capture/refund pair and one public reply before the temporary environment was removed. |
| Published staging payment and refund | A synthetic pending order with a 100-paise line and no catalog allocation exercised the actual staging payment URL and staff refund. The first direct probe omitted the simulated checkout SDK and timed out before capture. The rerun used the project's SDK test-double pattern. The database showed exactly one 100-paise fake capture and one equal refund on `ORD-260016`. The synthetic order was then closed. |
| Provider sandboxes | Staging uses fake AI and collections, manual payouts and log delivery. The configured credentials for Razorpay, Cashfree, MSG91, WhatsApp, Shiprocket and inbound Mailgun/Twilio were absent. Vendor round trips require named sandbox accounts and test recipients. |
| Staging preflight | `app:go-live-check` exited 1 with 17 passes and 15 failures covering the staging environment, log mail, fake payments, absent gateway/messaging/shipping settings, four demo accounts and six accounts with the default password. The scheduler heartbeat was current, the queue used the database, failed jobs were zero and the recent-backup check passed. |
| Private backup | `digiscrap-20261206T151902Z.sql.gz`, 380,153 bytes, passed gzip, users/products table-presence and SHA-256 checks before the smoke. |
| Local gates on dev `f1e1349` | Pest 602 passed (2,919 assertions). Pint, PHPStan and Vite passed. Chromium passed 73 desktop and 71 mobile tests. The 2 existing mobile exclusions capture all three widths in the desktop project. Standalone Lighthouse passed the configured targets on all five pages. Repair booking intentionally carries `noindex` and scored 66 for SEO, which the existing gate exempts for this page. Performance medians were home 97, laptop-listing 95, product-detail 95, repair-booking 100, scrap-rates 100. |
| Production package | A clean dev release archive passed ZIP and content checks. SHA-256 `f7275c43db749cb83a00a9088a500c2874fc433e4622f4bf648bb90fb00f9d51`. The extracted package bootstrapped against a disposable MySQL database with newly generated, database-scoped credentials. ProductionSeeder yielded 42 migrations, 8 roles, zero users and zero products. The temporary credentials and database were removed after the rehearsal. |
| Production infrastructure | Provisioning new credentials, off-site backup and restore, cron, queue and the production preflight require an identified, isolated host and backup destination. The owner's **go live** reply remains the separate cutover gate. |

Detailed logs and the local release archive are under `storage/logs/release-intake-repeat/`.

## Staging reliability, 6 December 2026

All five consecutive Chromium runs passed on [DeviceCare staging](https://digiscrap.mytechpark.com/). The table shows elapsed seconds for each passing flow. Ticket timing includes creation, the staff reply and the customer opening the reply. Total time starts when the browser begins the chat check and ends when Customer 360 displays the demo customer's orders, repairs and tickets.

| Run | Start (UTC) | Chat | Checkout | Ticket and staff reply | Refund | Customer 360 | Total | Order / ticket |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| 1 | 15:01:06 | 2.00 | 4.86 | 5.73 | 1.85 | 0.42 | 14.85 | `ORD-260011` / `TKT-260018` |
| 2 | 15:01:28 | 1.14 | 3.66 | 6.66 | 3.78 | 1.93 | 17.18 | `ORD-260012` / `TKT-260019` |
| 3 | 15:01:51 | 1.23 | 4.41 | 5.80 | 3.17 | 0.93 | 15.53 | `ORD-260013` / `TKT-260020` |
| 4 | 15:11:13 | 1.59 | 4.04 | 8.06 | 3.99 | 0.85 | 18.53 | `ORD-260014` / `TKT-260021` |
| 5 | 15:11:39 | 1.66 | 4.04 | 4.68 | 2.60 | 0.42 | 13.40 | `ORD-260015` / `TKT-260022` |

Each run used fresh guest, customer and staff browser sessions, checked for a catalog link in the assistant's reply, and refunded only its own order. A separate database read found exactly one capture and one full refund for the same amount on each order, plus one public staff reply on each ticket. Payment and AI drivers were fake. Outbound messaging used log drivers. Before run 4 the runner waited 538 seconds for the demo phone's three-per-ten-minute OTP allowance. That interval is outside the flow timings.

**HTTP and Laravel logs.** Same-origin document, fetch and XHR responses contained zero HTTP 4xx/5xx statuses. During staff navigation to the ticket list, Chromium cancelled background POSTs to `https://digiscrap.mytechpark.com/livewire/update` before receiving an HTTP status. The browser reported `net::ERR_ABORTED`. The staff reply and customer readback succeeded in each case. File identity and byte length for `storage/logs/laravel.log` and every daily Laravel log matched at the start and end of each run. No new daily file appeared. There was no corresponding Laravel entry. Detailed request timings are retained locally under `storage/logs/reliability-dec06/`.

| Run | Cancelled POST start times (UTC) | Elapsed (ms) |
| --- | --- | --- |
| 1 | 15:01:16.417, 15:01:16.418 | 158, 157 |
| 2 | 15:01:36.093, 15:01:36.093 | 177, 177 |
| 3 | 15:02:00.239 | 211 |
| 4 | None | — |
| 5 | 15:11:47.849, 15:11:47.849 | 148, 149 |

The previous navigation, modal and assistant timeouts did not recur. This series provides no evidence for an application fix or a hosting-plan change. Staging stayed on `4dbb653a8a2b`. The difference between that release and the starting dev revision `662f36d` consisted of documentation.

The private pre-smoke dump `digiscrap-20261206T145926Z.sql.gz` (373,926 bytes) passed gzip, table-presence and SHA-256 checks. After each refund the normal cancellation workflow returned the demo unit to stock. The order, refund and ticket records remain on staging for audit. Final inventory matched the baseline of two available demo units and zero published products.

## Day-one release intake, 6 December 2026

The owner directed that only approved products may be published. The request still contains placeholder paths, domain and service list. No approval file was identified. Staging release `4dbb653` retains all 3,257 catalog records as drafts and the legal-review flag is intact. Business data and policy text await the approved files. The verified private pre-change dump was `digiscrap-20261206T014441Z.sql.gz` (380,013 bytes). The public release and upload symlinks were corrected and validated.

The six-scenario staging browser smoke passed on one complete run using sample data before hiding the remaining fixtures. Both test orders were independently verified as refunded using the simulated gateway. After unpublishing the fixtures, the catalog, health endpoint, admin login with staging credentials, sitemap, blog article and assets returned HTTP 200. A source product and a sample SKU returned HTTP 404. The regenerated sitemap contains 84 URLs. The deployed go-live command returned exit 1 with **17 passes and 15 failures**. It reported staging environment, log mail, fake payments, missing payment/messaging/shipping settings, aggregate fake drivers, demo users and default passwords. Scheduler heartbeat was fresh, the queue uses the database and failed jobs were zero at inspection.

**Local gates:** Pest 602 passed (2919 assertions), Pint passed, PHPStan passed, build passed, Chromium passed 73 desktop and 71 mobile cases (two mobile screenshot cases covered in the desktop run). Standalone Lighthouse cleared the configured thresholds. Performance medians were home 99, laptop-listing 100, product-detail 99, repair-booking 98, scrap-rates 100.

A production-dependency ZIP was built from dev `7d7c812` in a clean worktree and verified locally. SHA-256 `028d985e2b2676afeeff4ed254034ed26820892e61e40de08d7b953a78592fd5`. A disposable database rehearsal using migrations and ProductionSeeder recorded 42 migrations, eight roles, zero users and zero products. No production target has been provisioned or switched. Production credentials, off-site backup/restore, cron and queue verification require a real target. Provider sandbox verification requires the selected services and sandbox-specific settings. The production cutover hold requires the owner's explicit **go live** instruction.

## Security remediation and release gates, 5 December 2026

`composer audit --locked` reported three advisories in `web-token/jwt-library`
(installed 4.2.7). The package is required by `minishlink/web-push`
(`^3.4.9|^4.0.6`), so the patched 4.3.1 line is compatible. `composer update
web-token/jwt-library --with-dependencies` installed 4.3.1 and its new
`jwt-rsa15`/`jwt-unsecured` requirements; `composer audit --locked` now reports
zero. `npm audit fix` moved `minimatch` from 11.0.9 to 11.0.10 without
`--force`; `npm audit` reports zero. CI already runs both audits on dev pushes.

| Gate | Command | Result |
| --- | --- | --- |
| PHP tests | `./bin/php vendor/bin/pest` | ✅ **602 passed, 2,919 assertions** |
| Code style | `./bin/php vendor/bin/pint --test` | ✅ clean |
| Static analysis | `./bin/php -d memory_limit=1G vendor/bin/phpstan analyse` | ✅ level 5, no errors |
| Assets | `npm run build` | ✅ Vite build |
| Browser E2E | `npm run test:e2e` | ✅ **73 passed** desktop; **71 passed, 2 skipped** mobile |
| Lighthouse | `npm run lighthouse` | ✅ all targets met |

The first Chromium run on the loaded host hit two navigation timeouts
(customer OTP hand-off and a refund-page reload). Both passed in isolation and
the clean full rerun passed all 73 desktop and 71 mobile tests. No test was
changed, skipped or weakened.

### Lighthouse (mobile preset, medians of three runs)

| Page | Performance | Accessibility | Best practices | SEO |
| --- | --- | --- | --- | --- |
| Home | **99** | 100 | 100 | 100 |
| Laptop listing | **99** | 100 | 100 | 100 |
| Product detail | **99** | 100 | 100 | 100 |
| Repair booking | **95** | 100 | 100 | 66 (noindex) |
| Scrap rates | **100** | 99 | 100 | 100 |

Performance ranges across the three runs were 99, 97–100, 91–100, 86–99 and 100.
The transactional repair booking page is deliberately `noindex`, so its SEO score
is not a target.

### Staging

Staging now serves `4dbb653` from both the public and scheduler pointers, deployed
over SSH to port 65002. Before the switch, the fresh dump
`2026-12-06-01-30-40.zip` (349 KB, SHA-256
`2e2aae86f3be1f3220fd3992bc4bd4f61ace06ecb95972c9201c6af1c644502e`) passed ZIP
integrity, contained all 95 expected tables and 3.8 MB of SQL. The release kept
the shared `.env`, storage and uploads; `migrate --force` had nothing to run, no
seed was used, and 128 unchanged vendor packages were symlinked to stay inside
the hosting quota.

`/up`, `/robots.txt` and `/sitemap.xml` return HTTP 200, and the storefront stays
behind Basic Auth (home 401 without credentials). Cron advanced
`scheduler_last_run` to the current minute without a manual `schedule:run`, the
queue recorded 0 failed jobs, the 5 December nightly archive passed integrity,
and the regenerated sitemap lists 3,341 URLs.

Browser smoke against staging covered support chat (assistant reply), online
checkout through the fake gateway (`ORD-260002` through `ORD-260006`, paid),
a contact ticket with a staff reply (confirmed in `ticket_messages` and visible
to the customer), a staff refund (five orders refunded through the admin action),
and Customer 360 at `/admin/customers/4`. Each check passed at least once in that series. Some navigation, modal and
AI-reply assertions hit the 30–45 s browser timeout. The recorded timings did
not establish a hosting resource limit.
Those timeouts produced no server error, and the persisted payment, reply and
refund records confirm the underlying flows. Logs and the smoke script are in
`storage/logs/final-20261205/`.

## Restore drill and go-live preflight, 5 December 2026

Two staging backups were restored independently into an isolated MariaDB 11.4 instance with networking disabled. Both transfers matched the remote SHA-256 digest. The nightly ZIP also passed its archive integrity test. For each restore, the database contained all 95 expected tables, every table's row count matched the INSERT records in that dump, and MariaDB integrity checks passed for every table. Each contained 3,257 products, 42 migration records, six users, three repair jobs and one order. The temporary databases, container and local backup copies were removed.

| Staging backup | Total restored rows | SHA-256 |
|---|---:|---|
| Fresh private dump `digiscrap-20261205T081635Z.sql.gz` | 4,148 | `d8f801d445327cecf5e7e1b7f0822d6240e5d59a51a60d051c2339caf5ae9e3e` |
| Scheduled nightly archive `2026-12-05-02-00-03.zip` | 4,145 | `a9e20a5f9d354b431ec3504637e416b6e7f56a4f2ba5af080d11443d01958dfc` |

The unmodified go-live check on a97d005 returned exit 1 with 16 passes and 16 failures. Its local file glob missed the scheduled archive on the configured private backup disk. The corrected checker uses the backup package to look up the newest archive on the configured destinations. The staging check now recognizes the 02:00 backup. A separate check of the three staff login pages exposed missing staging middleware. Regression tests cover an expired archive, a recent archive, unrelated files, and denied and authorized staging access for each panel.

The remaining 15 failed checks comprise the staging environment (1), log mail (1), simulated payments and missing Razorpay settings (4), messaging and shipping drivers and credentials (6), the aggregate fake-driver check (1), demo accounts (1) and accounts with default passwords (1). Manual payouts passed. The scheduler heartbeat, database connection, backup freshness, sitemap and writable storage passed. The readiness command does not make live provider transactions. See BLOCKERS.md for the owner inputs required for launch.

Staging now serves `4910869` from both the public and scheduler pointers. The deployed go-live command returned exit 1 with **17 passes and 15 failures**. All three staff login pages returned HTTP 401 without staging credentials and HTTP 200 with the noindex header when authenticated. The health endpoint, catalog, article, sitemap, tablet consent, footer logo and repair search passed their staging smoke checks. The release preserved the shared environment and uploads and applied no seed.

Local gates passed. Pest recorded 602 tests and 2,919 assertions. Pint, PHPStan and the frontend build passed. Chromium passed 73 desktop and 71 mobile cases. The initial mobile partial-refund case reached its 90-second timeout. The complete mobile rerun passed with the original timeout and assertions. Standalone Lighthouse passed all configured thresholds. Performance medians were home 97, laptop-listing 100, product-detail 99, repair-booking 99, scrap-rates 100.

## Staging release, 5 December 2026

The Hostinger storefront and scheduler both serve `a97d005`. Before deploying, the private 367,017-byte dump `digiscrap-20261205T075350Z.sql.gz` passed gzip integrity, application table and SHA-256 checks. Shared environment and uploads were preserved. There were no pending migrations and no seed ran. Staging uses the fake AI driver.

A browser at 768 px dismissed the cookie notice with support enabled and verified the footer logo loaded with its original colors. The health endpoint, laptop listing, blog article and regenerated sitemap returned HTTP 200 over staging HTTPS. A read-only probe of the deployed Filament repair search query found an existing repair by code, customer name and phone. The scheduler heartbeat was current at deployment and the most recent nightly backup was dated 5 December.

## Browser and visual QA, 4–5 December 2026

Native Safari 27.2 on macOS opened all 22 public routes in the screenshot suite. Each route matched its expected URL, document title and rendered heading. Playwright WebKit passed seven public routes and a FAQ interaction with desktop Safari and emulated iPhone 13 profiles. Both profiles checked for horizontal overflow. Native Safari WebDriver was disabled and no iOS device or Simulator was available.

The local screenshot suite now captures a distinct blog article and renders offscreen article content during full-page capture. All 75 screenshots were reviewed across 375, 768 and 1440 px, covering 22 public pages and the admin, technician and agent dashboards. Review included full-page layout sheets, native-size samples from every capture and a text scan of 290 overlapping native-size image bands. Twelve archived catalog and staging captures supplied additional photo and placeholder examples. The local captures are in `storage/screenshots/`.

The support launcher intercepted the tablet cookie notice’s **Got it** button. A click regression reproduced it before the fix and passed afterward in Chromium and WebKit. The corrected layouts leave room between the controls. Restoring the footer logo’s original colors made the DeviceCare mark visible on its light background.

All six local gates passed for `fe3fb97`. Pest passed 596 tests with 2,902 assertions. Pint, PHPStan and the frontend build passed. Chromium passed 73 desktop and 71 mobile cases. The desktop project covers both screenshot cases at all three widths. The mobile Hindi booking test now dismisses the translated consent notice and checks the selected time slot through its visible label.

Standalone Lighthouse passed all configured thresholds. Median performance scores were 98 for home, 100 for the laptop listing, 99 for product detail, 95 for repair booking and 100 for scrap rates.

Extended WebKit testing exposed an HTTP 500 during the staff refund scenario. Filament global repair search queried two nonexistent columns. A Pest regression reproduced the SQL failure. Searching the repair code or the related customer’s name or phone now returns the job, and the refund journey uses the order table’s own search field.

After this fix the full gates passed again. Pest passed 597 tests with 2,905 assertions. Pint, PHPStan, the frontend build and Chromium (73 desktop, 71 mobile) passed. Standalone Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 99, scrap-rates 100. Desktop WebKit passed all 71 applicable tests. Both screenshot cases run under desktop Chromium at all three widths. Emulated iPhone 13 WebKit passed all three release scenarios, including payment failure and retry, cancellation, return inspection, partial refunds, quote rejection, warranty claim and AMC purchase. These flows used test providers.

GitHub received the dev push at `fe3fb97` but did not start the job. Its check annotation cites account payments or the Actions spending limit. The account owner must resolve billing and rerun CI. [GitHub Actions evidence](https://github.com/younusmyoffice/devicecare/actions/runs/47404843289)

## Coverage verification on dev, 4 December 2026

Application line coverage reached **86.86% (11,650/13,412 executable lines)**, up from 80.70%. The full Pest run used PCOV and the existing Clover source configuration.

| Gate | Result |
|---|---|
| Pest | 596 tests passed, 2902 assertions |
| Pint | Passed |
| PHPStan | Passed |
| Frontend build | Passed |
| Browser E2E | 72 desktop and 70 mobile passed. The two screenshot cases run on desktop at three widths. |
| Lighthouse | Passed all configured thresholds. Performance medians were home 98, laptop-listing 100, product-detail 100, repair-booking 99, scrap-rates 100. |

New tests exercise partial refund requests at the provider boundary, payout rejection and retry, settlement polling, cart pricing, invoice downloads, tax exports, address ownership, staff permissions and service payments. Payment providers used test doubles. A paid-order API response previously failed on an undefined invoice route. Its regression test now follows the returned URL and downloads the invoice.

## Staging invoice verification, 4 December 2026

Staging serves `53654dc` from both its public and scheduler release pointers. Before the switch, the 366,493-byte private database dump `digiscrap-20261204T172252Z.sql.gz` passed gzip integrity, application-table and SHA-256 checks. The new release uses the existing shared environment and uploads. There were no pending migrations and no seed was run.

The public API retained its configured 404 response. A single isolated process running the deployed application enabled the API for the smoke test, authenticated a synthetic paid-order owner and obtained the invoice URL from the order response. Over staging HTTPS, the URL redirected an unauthenticated visitor and returned a PDF attachment to the authenticated owner (HTTP 200, 878,520 bytes). The downloaded bytes matched the generated invoice file. The fixture customer, order, token, session, invoice row and generated PDF were removed.

## Earlier launch-hardening release

Staging application revision `d278190`. GitHub branch `dev`.

| Item | Deliverable | Status | Commit | Evidence |
|---:|---|---|---|---|
| 1 | Refund reconciliation | Done | `a0da576` | Captured-balance cap, repeated request key, pending settlement, failed reservation and webhook replay tests. |
| 2 | Staff refund action | Done | `a0da576` | Filament Cashfree action, partial amount and reason regression. |
| 3 | Pending online order expiry | Done | `a0da576` | Simulated Cashfree paid and unpaid responses with stray HTTP disabled. |
| 4 | Order cancellation and late capture | Done | `a0da576` | Stale cancellation restores stock, coupon and rewards once. Replayed capture opens one urgent ticket. |
| 5 | Staff status transitions | Done | `a0da576` | Return-state matrix and editable-field tests across admin, technician and agent panels. |
| 6 | Returns, inspection and credit notes | Done | `a0da576` | Web/API window, exact inspected serial, repeat inspection and credit note uniqueness. |
| 7 | Serialized inventory and checkout pricing | Done | `a0da576` | Quantity-two reservation and sale, changed price blocks checkout until review. |
| 8 | PHP advisory remediation | Done | `6af435e` | Locked Composer audit found zero advisories after the compatible upgrades. |
| 9 | CI on dev and dependency audits | Blocked | `6af435e` | CI workflow includes dev and both audits. Local Composer and npm audits passed. GitHub run 47347266423 could not start because of account billing or spending limits. |
| 10 | Private identity documents | Done | `cfc1b41` | Validated file upload, staff-only retrieval, retention and erasure tests. |
| 11 | Partner onboarding | Done | `cfc1b41` | Linked account, signed invitation, recipient binding, acceptance replay and rejection notification tests. |
| 12 | Verified product reviews | Done | `cfc1b41` | Delivered purchase required, cross-channel duplicate prevention and moderation tests. |
| 13 | Inbound support | Done | `cfc1b41` | Signed Mailgun and Twilio fixtures, deduplication, reply threading and private attachment tests. |
| 14 | Browser journeys | Done | `d278190` | Desktop and mobile release scenarios exercise failed/accepted payments, retry, cancellation, rejection, warranty, AMC and return-to-refund. |
| 15 | Executable-line coverage | Done | `d278190` | 80.70% (10,824/13,412 executable lines). The historical baseline was 77.04%. |
| 16 | Operating and release documentation | Done | `d278190` | Updated current status, blockers, README, operator guides, go-live and the release report. |
| 17 | Staging release | Done | `d278190` | Verified compressed DB backup, active revision, protected website, scheduler, worker, nightly archive, sitemap and rolled-back order smoke. |

## Gate measurements

Lighthouse performance medians are listed in home, laptop listing, product detail, repair booking and scrap rates order.

| Phase | Pest tests / assertions | Desktop / mobile browser tests | Lighthouse medians | Pint, PHPStan and build |
|---|---|---|---|---|
| A | 565 / 2659 | 69 / 67 | 99, 100, 100, 99, 100 | Passed |
| B | 565 / 2659 | 69 / 67 | 97, 100, 99, 100, 100 | Passed |
| C | 574 / 2707 | 69 / 67 | 98, 100, 99, 99, 100 | Passed |
| D | 581 / 2729 | 72 / 70 | 99, 99, 100, 99, 100 | Passed |

## Staging verification

/home/HOST_ACCOUNT/devicecare-staging-backups/digiscrap-20261204T144749Z.sql.gz: OK
364550

PASS catalog retains all 3257 pre-deployment products
PASS partner invitation links existing account once
PASS signed inbound message and duplicate delivery
PASS delivered-purchase review enters moderation
PASS partial refund and replay
PASS inspected return fully refunded
PASS staging fixtures rolled back
PASS scheduler heartbeat
PASS parseable sitemap
PASS nightly archive age
PASS nightly archive structure
PASS nightly backup contains database dump
PASS scheduled database queue configured
PASS scheduled worker consumed smoke job

Production credentials, business inventory and warranties, approved legal wording and native Safari device review remain open. See BLOCKERS.md. All payment, AI and messaging tests used fakes.

## Earlier release reports

# DeviceCare — End-to-End Completion Report

Date: 28 November 2026
Scope: [archived completion prompt](docs/archive/END_TO_END_COMPLETION_PROMPT.md) sections 1–8
Base commit: `2685ba8` · Completion commits: `97f26aa`, `6c8def3`, `19e04e6`

---

## 1. Result

The platform is feature-complete for the audited scope. Every module in the prompt was
walked end to end, every gate was run, and the gaps found were fixed rather than
documented away. The only checklist item still open is an environment limit, not a code
defect: line-coverage measurement (no coverage driver on this PHP build), recorded in
`BLOCKERS.md` as B17. Model factories now cover the commerce, repair, scrap, buyback and
AMC lifecycles, each with a state per status (B18 resolved).

| Gate | Command | Result |
| --- | --- | --- |
| PHP tests | `./bin/php vendor/bin/pest` | ✅ **451 passed, 1997 assertions** (341 s) |
| Code style | `./bin/php vendor/bin/pint --test` | ✅ 667 files clean |
| Static analysis | `./bin/php -d memory_limit=1G vendor/bin/phpstan analyse` | ✅ level 5, no errors, no baseline |
| Assets | `npm run build` | ✅ Vite, 91.2 kB CSS / 59.2 kB JS |
| Browser E2E | `npm run test:e2e` | ✅ **62 passed** desktop, **60 passed + 2 skipped** mobile |
| Lighthouse | `npm run lighthouse` | ✅ medians 100 / 99 / 100 / 99 / 100 performance, all pages ≥99 accessibility |
| Release package | `composer run build-release` | ✅ `devicecare-19e04e6.zip` (31 MB), boots on a clean folder with a fresh database |

Verified with `Model::preventLazyLoading()` enabled outside production, so the suite
also fails on new N+1 queries.

---

## 2. Modules completed and proved

| Module | What is proved |
| --- | --- |
| Auth & accounts | OTP login/register, staff login, logout, profile edits, phone re-verification, DPDP export/deletion, referral capture, OTP expiry/limit/lockout, deactivated users |
| Addresses | CRUD, default address, pincode serviceability, ownership |
| Catalog masters | 50 admin resources: create/list/edit/delete, search, filters, CSV bulk import/export, price fallback order (model+city → model → city → default → base) |
| Repairs | Booking wizard, slot capacity, signed quote approve/reject, every status transition (allowed and rejected), parts/stock, job card, quotation, GST invoice, warranty and rework |
| Shop | Listing filters/sort, compare, wishlist, cart rules, coupons (expiry, minimum, usage limit), reward redemption cap, COD limit, online payment + webhooks, last-unit locking, cancel/return/refund, invoice, review |
| Buyback | Instant quote with floor price, inspection re-quote, accept/reject, payout (fake driver), KYC upload rules, expiry |
| Scrap | Rate card, household and business pickups, agent weighing, payout, e-waste certificate, compliance certificate gate |
| AMC | Plans, contracts, visit scheduling command, technician check-in with customer OTP, reports, renewal reminders |
| Engagement | Reviews (buyer-only, moderation), referrals/points ledger, newsletter, contact, partner applications, blog, FAQs, testimonials, web push, PWA |
| Reports & dashboards | Monthly summary, GST CSV, technician performance, scrap by category; widgets gated by `reports.view` |
| Jobs & scheduler | 11 scheduled entries, all commands registered, heartbeat, order expiry, payout polling, backups, sitemap |
| API v1 | Catalog, products, repair booking, orders, payments, buyback, scrap, staff endpoints; disabled → 404; 401/403/422/429 shapes |
| Security | CSP for both gateways, HSTS on HTTPS, CSRF, rate limits, IDOR/isolation, private files via signed routes, escaped search, audit trail |
| SEO / i18n / a11y | Unique meta/canonical/OG, JSON-LD, sitemap + robots, English/Hindi 100%, axe zero serious/critical |

---

## 3. What this pass added or fixed

### Security and governance (the substantive changes)

1. **Filament had no authorization.** All 50 admin resources were reachable by any
   office role (store managers could open Users, Settings, Payouts and Coupons).
   Added `PermissionAwareResource` with an explicit model → permission map, closed by
   default; gated the five custom pages and both dashboard widgets; added
   `users.manage` and `finance.manage`. Proven by `PermissionMatrixTest` (6 roles ×
   14 URLs, ability checks, panel access).
2. **No role management UI.** The user form now has a roles multi-select visible only
   to super admins.
3. **Last super admin could be deleted or demoted.** Model guard + resource guard +
   form rule.
4. **No audit trail for admin writes.** `AuditServiceProvider` logs staff
   create/update/delete with before/after values, stripping secrets. Proven by
   `AuditLogTest`.
5. **`sitemap:generate` was scheduled but never existed** (a silent nightly failure).
   Added the command; `ScheduleTest` asserts it.

### Correctness and quality

6. `ScrapStatus` and `BuybackStatus` gained `options()`.
7. Enabled `Model::preventLazyLoading()` outside production and fixed every violation
   it found: `Product → brand` (home, similar, compare, wishlist), `DeviceModel → brand`
   (repair category, API price/quote), `RepairJob → user` (staff API), `Post → category`
   (home, blog). The suite is green with strict mode on.
8. `UserFactory` now sets `type` and `is_active` (factory users could not enter panels).
9. Added `ProductionSeeder` (roles, permissions, settings skeleton, zero users) and
   `DatabaseSeeder::seedAccessControl()`; GO_LIVE now uses it.
10. Added `FilamentCrudTest` — the first Filament form-level tests (create, edit,
    required-field failures, permission-denied create).
11. **Fresh production install had no policy pages.** Booting the release zip with
    `ProductionSeeder` made `/terms` and `/privacy-policy` 404 because only the demo
    seeder created them. The eight policy drafts are now seeded there, published and
    flagged for legal review; asserted by    `ProductionSeederTest` and by re-booting the
   zip (all 14 key pages 200).
12. **The agent scrap payout crashed under strict lazy-loading.** `ScrapActions::weighAndPay`
    read `items.scrapItem` without eager loading, so the first real E2E weighing run
    threw `LazyLoadingViolationException` after the money had moved. The schema now
    uses `$record->loadMissing('items.scrapItem')`, and the agent journey proves the
    `paid` state and the inventory intake it triggers.
13. **E2E had no journeys for the write-side of the staff roles.** Added
    `tests/e2e/operations.spec.ts` (admin product/coupon/assignment/delivery/refund,
    technician photo close-out, agent weigh-and-pay plus buyback re-quote, store-manager
    stock and permissions), a Hindi booking journey and `tests/e2e/pwa.spec.ts`. The
    demo seeder gained the store-manager account those journeys sign in with.

### Tests added

| File | Tests | Covers |
| --- | --- | --- |
| `tests/Feature/Authorization/PermissionMatrixTest.php` | 13 | role × resource × ability, panels, deactivated staff |
| `tests/Unit/StateMachineTest.php` | 9 | every transition of 4 state machines (700+ assertions) |
| `tests/Feature/AuditLogTest.php` | 4 | staff writes logged, customer/guest writes not, no secrets |
| `tests/Feature/ScheduleTest.php` | 4 | scheduled tasks, commands, heartbeat, static sitemap |
| `tests/Feature/FilamentCrudTest.php` | 5 | admin create/edit/validation/permission denial |
| `tests/Feature/ProductionSeederTest.php` | 1 | no demo users, roles and permissions correct |

Net: 408 → **451 tests**, 1154 → **1997 assertions**. The E2E suite also gained the
write-side staff journeys, a Hindi booking and a PWA offline check; see section 5.

---

## 4. Coverage

Line coverage could not be measured: this PHP build has neither `xdebug` nor `pcov`
(B17). The substitute is the audited module matrix in `AUDIT.md`, plus the rule that no
service, policy, command or Filament resource is without at least one exercising test.

---

## 5. E2E, accessibility, performance

### Browser journeys (Playwright, Chromium)

| Project | Viewport | Result |
| --- | --- | --- |
| Desktop | 1366×768 | **62 passed** (9.7 min) |
| Mobile | 390×844 | **60 passed, 2 skipped** (screenshots are desktop-only) (6.6 min) |

Each run starts from a freshly migrated and seeded `devicecare_e2e` database. Journeys
exercised on both viewports:

- Guest: full storefront, city picker, every header link, product search, scrap rate
  card, booking tracking (correct and wrong phone), contact form, content pages, Hindi
  switcher, a complete booking journey in Hindi, PWA install section.
- PWA: manifest link and icons, the shipped service worker installs and controls the
  page, and an offline navigation falls back to the cached offline page.
- Customer: OTP login and every account page, wrong-code error, repair booking wizard
  with tracking, quote approval, shop filter → sort → wishlist → compare → coupon →
  COD checkout → invoice, buyback quote wizard, household scrap pickup, business e-waste
  quote with asset upload, rewards/referral/data export/deletion request, language
  persistence.
- Admin: dashboard, **all 50 resource lists**, every create form, all five custom pages,
  record pages for repairs/orders/pickups/buybacks; create → edit → deactivate a
  product, create a coupon, assign a technician, hand over a ready repair with the OTP
  and refund a paid order.
- Technician: only their own jobs, a status update with a before/after photo upload;
  Agent: pickups and buyback inspections, weighing and paying a scrap pickup, then
  re-quoting a buyback; Store manager: catalog write, stock movement, orders, and a 403
  on a page outside their permissions.
- Visual: 22 public pages at 375/768/1440 with horizontal-overflow assertions, plus the
  three panel dashboards.

### Accessibility

`@axe-core/playwright` runs on every public page, the account dashboard and order
pages, checkout, and the legal pages, on desktop **and** mobile. Zero serious or
critical violations; two informational landmark rules are the only findings. The skip
link and keyboard focus path to `main` are asserted separately.

### Lighthouse (mobile preset)

| Page | Performance | Accessibility | Best practices | SEO |
| --- | --- | --- | --- | --- |
| Home | **100** | 100 | 100 | 100 |
| Laptop listing | **99** | 100 | 100 | 100 |
| Product detail | **100** | 100 | 100 | 100 |
| Repair booking | **99** | 100 | 100 | 66 (noindex) |
| Scrap rates | **100** | 99 | 100 | 100 |

These are medians of three runs per page (`LH_RUNS=3`), measured against a warm
production-like server with `APP_DEBUG=false`. Every page clears the 90 performance
target and the accessibility/best-practice targets; the repair booking page is
deliberately `noindex`, so its SEO score is not a target.

Targets: performance ≥ 90, accessibility ≥ 95, best practices ≥ 95, SEO ≥ 95, except
pages that are deliberately `noindex` (repair booking), where SEO is not scored.

---

## 6. Staging

`https://digiscrap.mytechpark.com` (Hostinger shared hosting, no SSH) is not reachable
from this development machine, so the staging redeploy, cron `schedule:run`, heartbeat,
sitemap and protected-path checks could not be executed here (B15). The deployment kit
is ready: `deploy/hostinger-setup.sh`, `deploy.sh`, cron sample, `.env.staging.example`.

The release zip was re-verified end to end: unzipped into a clean directory, `.env`
from `.env.production.example`, fresh MySQL database, `key:generate`, `migrate`,
`db:seed --class=ProductionSeeder`, then served: 355 routes registered and `/`,
`/laptops`, `/repair`, `/terms`, `/privacy-policy`, `/refund-policy`, `/warranty`,
`/shipping-policy`, `/cancellation-policy`, `/ewaste-policy`, `/buyback-terms`,
`/admin/login`, `/sitemap.xml`, `/robots.txt` all 200 with no PHP warnings in the
server log. That boot is what caught the missing policy pages (fix 11).

---

## 7. Remaining human-only blockers

| Blocker | Detail |
| --- | --- |
| B3 / B10 | Live Razorpay/Cashfree keys, Shiprocket token, MSG91/WhatsApp credentials; fake drivers are active locally and are impossible in production |
| B11 | Real product, blog and brand photography (placeholders render today) |
| B16 | Lawyer review of policy pages; the admin-only `needs_legal_review` flag stays until signed off |
| B17 | Coverage driver absent on this machine |

All are recorded in `BLOCKERS.md` with the exact action needed.

---

## 8. Reproducing the gates

```bash
./bin/php vendor/bin/pest
./bin/php vendor/bin/pint --test
./bin/php -d memory_limit=1G vendor/bin/phpstan analyse
npm run build
npm run test:e2e
npm run lighthouse
./bin/php composer.phar run build-release
```

`./bin/php` is required on this machine (system PHP lacks `intl`); on a normal PHP
build use `php` and `composer`.

## AI support and CRM build checkpoint
Phase 0 is in progress. Two part inventory regression tests passed (7 assertions). Fresh clone dependency installation, frontend build and route boot passed. Phase gates, subsequent implementation and staging deployment are pending.

Phase 0 gates passed and committed as 99c5700. Pest 462/2074, browser desktop 63 and mobile 61 with two configured skips, isolated Lighthouse performance medians 100/93/100/99/100. Phase 1 is in development.

## AI support and CRM delivery — 3 December 2026

The staging application runs dev revision `46a99c8`, including all application changes since `ec8325e`. Phases 0–4 introduced the assistant client and tools, customer chat, ticket operations, staff inbox, account tickets and SLA tracking. Phase 5 added escalation, staff replies in the open widget and business-hours deadlines. Phase 6 added Customer 360, activities, lifetime value, segments, leads, follow-ups and audited duplicate merges. Phase 7 added date/city-filtered reports and flagged-answer review. Phase 8 added masked analytics, retention, personal data export and erasure. Phase 9 added 40 multilingual evaluation cases and staff and operator documentation.

| Phase | Pest tests / assertions | Desktop / mobile E2E passes | Lighthouse performance medians |
|---|---:|---:|---|
| 0 | 462 / 2074 | 63 / 61 | 100 / 93 / 100 / 99 / 100 |
| 1 | 475 / 2113 | 63 / 61 | 95 / 94 / 99 / 95 / 92 |
| 2 | 501 / 2197 | 63 / 61 | 99 / 92 / 100 / 100 / 98 |
| 3 | 505 / 2214 | 68 / 66 | 98 / 98 / 100 / 99 / 99 |
| 4 | 524 / 2296 | 69 / 67 | 96 / 94 / 96 / 93 / 98 |
| 5 | 531 / 2332 | 69 / 67 | 98 / 100 / 99 / 100 / 100 |
| 6 | 535 / 2367 | 69 / 67 | 98 / 99 / 97 / 99 / 100 |
| 7 | 538 / 2384 | 69 / 67 | 100 / 100 / 100 / 99 / 98 |
| 8 | 541 / 2405 | 69 / 67 | 100 / 100 / 100 / 100 / 100 |
| 9 | 543 / 2529 | 69 / 67 | 100 / 100 / 100 / 99 / 100 |

Lighthouse columns are home, laptop listing, product detail, repair booking and scrap rates, in that order. Each phase passed the repository's performance, accessibility, best-practices and applicable SEO thresholds. The transactional booking page is deliberately noindex. The browser suites include axe checks and two mobile skips for screenshot scenarios already exercised at three widths in the desktop run. Pint, PHPStan and the Vite build passed before each phase commit.

The production-dependency release archive was built with Composer. A verified pre-migration SQL dump is stored privately on the staging account at `/home/HOST_ACCOUNT/devicecare-staging-backups/digiscrap-20261203T144948Z.sql.gz`. The release uses the existing environment file and shared uploads. Deployment applied migrations and the CRM backfill without seeding. External smoke checks exercised the support widget, authenticated ticket inbox and Customer 360 tickets tab.

Staging uses the fake AI driver. The evaluation command's fail-closed guard and 40-case corpus were tested. Live model accuracy, provider cost and latency remain unmeasured. Open owner decisions include live credentials, inbound email and WhatsApp integration, policy approval and production SLA targets. Coverage-driver and native Safari limitations remain recorded in BLOCKERS.md.

Hostinger’s quota required reusing unchanged dependency directories and 2,196 matching repository files. The prior checkout was retained. Staging still contained all 3,257 catalog records after migration, and the temporary smoke-test account was removed.

Phase D passed all six gates. Clover line coverage was 80.70% (10,824/13,412 executable lines).
