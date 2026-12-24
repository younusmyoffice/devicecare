# mydeviceservice status

## Current

24 December 2026 · [Local SEO preparation](SEO.md) covers Bengaluru repair metadata, structured data, sitemap visibility and private pages. The expanded SEO suite passed 8 tests. These changes await release and search property verification.

21 December 2026 · [Release 9c4eef7](DEPLOY-LOG.md) passed 8/8 on production and 6/6 on staging. Only production schedules backups. On 23 December production again passed 8/8 and both full off-site downloads matched their local SHA-256 hashes. The sole active staff account still needs authenticator enrolment. Keep the previous production release for its shared dependency directories. Production is indexable and takes cash or UPI at handover. Keep APP_ENV=staging, simulated payments, hidden online links, manual payouts and the payment page block. The separate staging site uses noindex and logged messages.

The repair scope covers laptop, MacBook and desktop bookings, 53 approved services, 135 Karnataka pickup PINs, five slots of eight bookings each, 11 published FAQs, intake, quotes, handover, warranty, staff chat and compliance workflows. [Feature inventory](FEATURES.md) and [staff guide](STAFF-GUIDE.md) cover items 8–30. AI and the other business lines stay off.

On 17 December, dev added payment and payout callback authentication, restricted simulations to isolated tests, blocked disabled checkout and patched PHP dependencies. [Local verification](../PROGRESS.md) passed 816 Pest tests, Pint, PHPStan, Vite, three Chromium desktop/mobile pairs, Firefox and cached Lighthouse. WebKit passed 85/85 on a full rerun after an intermittent staff assignment click timeout. Both Composer audits and both npm audits were clean.

Both hosts have the payment safeguards. Mobile Support passed on both hosts with install instructions visible. The [owner checklist](../BLOCKERS.md) covers staff access, inbox and phone checks. GitHub stays free and local tests remain required. Check account quota before extracting another release.

### Previous measurements

14 December 2026 · The [13 December verification](../PROGRESS.md#local-gate-evidence) passed on dev through 3a54f2f. This is a local handoff. There was no deployment in this task.

mydeviceservice accepts laptop, MacBook and desktop repairs. Mobile repair, doorstep visits, AMC, retail, buyback and scrap are off. The approved catalogue has 53 entries. Diagnosis is free and the final price is set by a written quote after diagnosis. The revised policies have legal approval. The [11 draft FAQs](FAQ-DRAFT.md) remain unpublished.

Admin → Settings → Service area controls the pickup charge and [allowlist](SERVICE-AREA.md). Default pickup costs ₹0 for 102 city PINs. The 33 nearby Karnataka PINs stay off until route review. Shop visits remain open to everyone. Booking, API and staff validation protect the pickup PIN and fee.

Pest passed 728 tests with 3,846 assertions. Pint passed 842 files. PHPStan level 5, clean npm install, Vite build, both dependency audits and the AI docs check passed. All three Playwright runs passed 84 desktop and 84 mobile each, without skips or retries. The 15 Lighthouse audits returned median performance of 98, 100, 100, 99 and 100, with 100 accessibility and best practices throughout. Booking SEO is 66 due to intentional noindex. Other pages scored 100 SEO.

The local production rehearsal passed 39 checks and refused boot without the required signing key. The [current blockers](../BLOCKERS.md) cover email, payments, staff, FAQ, pickup review and release verification. Other work in progress in the shared checkout requires separate verification.

13 December 2026 · Launch polish for a repair-only public launch is ready on dev. The site now uses the Mydeviceservice.com brand and matches the approved legal texts: Bengaluru city limits, shop visit or pickup and drop only, free diagnosis, 30/90/180-day repair warranty, no refund of completed repair charges, 2-working-day grievance reply and shop hours Mon–Sat 9:00–20:00. Every customer email shows the brand, phone, support@mydeviceservice.com and the matching policy. `app:go-live-check` lists the remaining launch work in plain words and treats disabled services as owner decisions. Error pages 401/402/403/404/419/429/500/503 are branded and fit 390 px, and `docs/STAFF-GUIDE.md` covers the shop workflow. Pest 679 tests and 3,364 assertions pass, Pint and PHPStan are clean, the Vite build passes, mobile Playwright passes 80 with 2 configured screenshot skips, and Lighthouse performance is 100 on all five pages. The desktop full run passed 76 and its 6 failing error/chat cases passed on a targeted rerun. Production was not touched; Cashfree live keys, catalogue price/warranty approval and pickup pincodes remain owner inputs.

12 December 2026 · Cookie consent and approved legal pages are ready on dev. The accessible banner offers "Accept all" and "Essential only", records the choice in a first-party `cookie_consent` cookie for 12 months, reopens from the footer "Cookie settings" link, and gates optional scripts behind `window.dcConsent` so nothing optional loads without "Accept all". `app:publish-legal-pages {--dry-run}` converts the lawyer-approved texts in `docs/legal/final` to safe HTML and updates only the six CMS page titles and bodies; it is idempotent and the production seeder cannot overwrite the approved bodies. Backups stay on Backblaze B2 in the Netherlands, as the lawyer allowed; an AWS S3 Mumbai switch in this commit was reverted the same day. All gates pass: Pest 666 tests and 3,299 assertions, clean Pint and PHPStan, the Vite build, 77 desktop and 75 mobile Playwright cases with two intentional screenshot skips, and Lighthouse performance medians of 100 except repair booking at 96 (SEO 66 is the documented noindex exception). Production was not touched.

12 December 2026 · Off-site backup support is ready. `league/flysystem-aws-s3-v3` is installed and locked, `BACKUP_DISKS=local,s3` writes to the private Backblaze B2 bucket, and `app:health-check` now requires a fresh backup on every configured disk instead of accepting the newest one. `backup:clean` prunes both destinations. Tests cover a healthy local + faked `s3` pair, a missing S3 copy and cleanup on both disks; the full suite passes 652 tests and 3,187 assertions. The B2 bucket, region and endpoint are documented in [docs/PRODUCTION-DEPLOY.md](PRODUCTION-DEPLOY.md); production was not touched and the owner still supplies the bucket-restricted application key.

12 December 2026 · Repair-only launch mode is ready on dev. Repairs and AMC are enabled; shop, buyback and scrap are built but hidden, with public routes returning 404. Payments are Cashfree-only behind `PAYMENT_MODE=live|fake`, GST is off until registration, and sign-in uses email OTP with SMS, WhatsApp and shipping disabled as owner decisions. A four-account staging trial on release `ad892bd` plus three role fixes passed booking → diagnosis → quote approval → repair → invoice → warranty claim, AMC visits and support handoff, plus customer flows at 390 and 412 px. Fixed support read-only repair access, permission gating on repair actions and a Shop page leak. All six gates pass: Pest 647 tests and 3,156 assertions, clean Pint (821 files) and PHPStan, the Vite build, 73 desktop and 71 mobile Playwright cases (2 intentional screenshot skips), and Lighthouse medians of 100 performance on all five pages with repair-booking SEO 66 as the documented noindex exception. Trial accounts are disabled and their credentials deleted. Production was not deployed; owner inputs remain in [BLOCKERS.md](../BLOCKERS.md).

10 December 2026 · Day-one staging review is live on `fb1f3dc`. The owner-approved 12 candidate laptops are published on staging with stock 2 each, matching two available serial units (each SKU also retains one sold serial record). The other 3,245 imported previews remain drafts. Every published SKU uses the photo-unavailable placeholder and carries the internal note **staging review — not yet approved for production**. All six gates passed: 625 Pest tests and 3,041 assertions, clean Pint (815 files) and PHPStan, the Vite build, 73 desktop and 71 mobile Chromium cases (2 intentional screenshot skips), and Lighthouse medians of 99 home, 94 listing, 94 product, 90 repair booking (isolated five-run retry) and 94 scrap rates. Staging runs release `fb1f3dc` after a verified 371.25 KB database backup; the fixed product CSV export returns 200 with 12 rows. Photos, the physical count, suppliers and final price/warranty approval remain owner inputs in [BLOCKERS.md](../BLOCKERS.md).

10 December 2026 · Launch preparation on dev is complete for the work that needs no owner input. Added the lawyer pack and DOCX, owner intake forms with a validator, staff-trial and phone-test scripts, the production cutover plan, a complete `.env.production.example`, and health, backup, queue, scheduler and weekly-audit monitoring with tests. All six gates pass: 619 Pest tests, clean Pint and PHPStan, the Vite build, 73 desktop and 71 mobile Playwright cases (2 intentional screenshot skips), and Lighthouse medians of 96 home, 100 listing, 99 product, 99 repair booking and 97 scrap rates. Production cutover remains on hold pending the owner inputs in [BLOCKERS.md](../BLOCKERS.md).

6 December 2026 · Staging serves `21790a2`. New inspections cost ₹0 in all three modes. The three annual AMC plans schedule 2, 4 and 12 visits. All six local gates and the staging booking, billing and scheduling checks passed. All 3,257 SKUs are unpublished. The eight policies await owner review and production cutover is on hold. See [the release evidence](../FINAL_REPORT.md).

6 December 2026 · The [day-one approval files](DAY-ONE-CHECKLIST.md#files-to-approve) now contain a recommendation for each of the 12 SKUs, the inspection fee, the three AMC plans and all eight policy pages. Four SKUs have matching stock and available serial counts. Eight need reconciliation. Owner decisions and legal sign-off are pending. A read-only staging check found zero published products and the privacy review flag set. Production cutover remains on hold.

6 December 2026 · Launch recheck on dev `f1e1349`. All six local gates and the simulated staging journeys passed. Staging kept all 3,257 products in draft, and `/privacy-policy` awaits sign-off. The production-oriented staging check recorded 17 passes and 15 failures. The release ZIP passed a fresh database rehearsal with zero users. Cutover remains on hold pending the inputs in BLOCKERS.md. See FINAL_REPORT.md for measurements.

6 December 2026 · All five consecutive staging browser smokes passed on `4dbb653a8a2b`. Chat, simulated checkout, a ticket with a customer-visible staff reply, full refund and Customer 360 passed in every run. Staging retained five matched capture/refund pairs and five public staff replies. No observed flow timed out or produced an HTTP error or Laravel log entry. The demo catalog is hidden again. Per-run timings and background request cancellations are in FINAL_REPORT.md.

6 December 2026 · Day-one intake. Staging has zero published products pending owner files. The complete simulated browser smoke and six local gates passed. One legal-review flag remains. Staging preflight is 17 pass / 15 fail. A clean production package and disposable database rehearsal are complete. Production provisioning is blocked and cutover is on hold. See FINAL_REPORT.md and BLOCKERS.md.


5 December 2026 · dev

Final dependency remediation and the six release gates passed on 5 December. `web-token/jwt-library` is 4.3.1 (required by `minishlink/web-push`) and `minimatch` is 11.0.10; Composer and npm audits report zero advisories. Pest passed 602 tests with 2,919 assertions on a loaded machine, Pint and PHPStan are clean, the Vite build passed, Chromium E2E passed 73 desktop and 71 mobile (2 screenshot skips), and Lighthouse cleared its targets. See FINAL_REPORT.md and BLOCKERS.md.

Staging now serves `4dbb653` from both the public and scheduler pointers. A fresh 349 KB dump (SHA-256 `2e2aae86f3be1f3220fd3992bc4bd4f61ace06ecb95972c9201c6af1c644502e`) passed ZIP integrity and table checks before the switch; `.env`, storage and uploads were preserved, no migrations were pending and nothing was seeded. `/up`, `/robots.txt` and `/sitemap.xml` return 200 behind Basic Auth, cron advances the scheduler heartbeat, the queue has 0 failed jobs, the nightly archive passed integrity and the sitemap lists 3,341 URLs. Staging smoke covered support chat, online checkout, a ticket with a staff reply, a refund and Customer 360; every flow passed at least once, with intermittent browser timeouts during the earlier runs. See FINAL_REPORT.md.

The engineering work through Phase D and AI/support/CRM is complete. Native iPhone verification and hosted CI require owner action.

Coverage verification passed all six gates on dev. PCOV measured 86.86% (11,650/13,412 executable lines). See FINAL_REPORT.md for gate counts and staging status.

AI/support/CRM phases 0–9 are complete. Order, payment and return transitions now run through services. The staff desk supports partial refunds, late capture review, inspected returns and credit notes. Dev pushes trigger a CI workflow with Composer and npm audits. Both audits passed locally. GitHub billing currently prevents hosted jobs from starting. Private buyback identity handling, partner invitations, moderated purchase reviews and signed inbound support are implemented.

Use FINAL_REPORT.md for gate measurements, staging revision and remaining release checks. Use BLOCKERS.md for business inputs and operational constraints. Imported preview stock and warranty terms require confirmation before sale.

## History

### 2026-12-01 · Baseline
Filled seven AI Kit documents and adapted scanning and navigation to DeviceCare. The six reported matches were model slugs in URL paths. See [decisions](DECISIONS.md) and [test evidence](TESTING.md). Production and native Safari were outside this baseline check.

Baseline verification passed on the local development machine. The full PHP suite passed 460 tests with 2,067 assertions. The AI documentation check passed without warnings, all seven documents' local links resolved, and a changed catalog URL with a synthetic token was rejected.

### 2026-12-02 · AI support and CRM

Phases 0–2 passed their gates on dev through 064fc4a. Phase 3 is in local verification. Staging still has the previously recorded catalog release. See [the phase log](../PROGRESS.md) for individual checks.

Phase 3 completed locally on dev. The on-demand support chat, verification, feedback and private transcripts passed full PHP and browser verification. Homepage and catalog listing Lighthouse performance medians both reached 98. The last staging release remains ec8325e.

Phase 4 passed all six gates. 524 passed (2296 assertions). Desktop/mobile E2E passes 69/67. Lighthouse performance medians 96/94/96/93/98.

Phase 5 passed all six gates. 531 passed (2332 assertions). Desktop/mobile E2E passes 69/67. Lighthouse performance medians 98/100/99/100/100.

Phase 6 passed all six gates locally on dev. Pest passed 535 tests with 2367 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 98, laptop-listing 99, product-detail 97, repair-booking 99, scrap-rates 100. Gate logs: storage/logs/phase6/20261203-064936.

Phase 7 passed all six gates locally on dev. Pest passed 538 tests with 2384 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 99, scrap-rates 98. Gate logs: storage/logs/phase7/20261203-185135.

Phase 8 passed all six gates locally on dev. Pest passed 541 tests with 2405 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 100, scrap-rates 100. Gate logs: storage/logs/phase8/20261203-192319.

Phase 9 passed all six gates locally on dev. Pest passed 543 tests with 2529 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 99, scrap-rates 100. Gate logs: storage/logs/phase9/20261203-194744.

Phases 5–9 are committed and staging runs 46a99c8. Verified database backup, migrations, CRM backfill, support widget, authenticated tickets and Customer 360. See FINAL_REPORT.md for measured results.

### 4 December launch hardening

Phase A is under local verification. The focused checkout, staff-form and returns run passed 23 tests with 94 assertions. The existing staging release predates these changes. Release decisions depend on the six full gates, dependency remediation and staging verification.

Phase A passed all six gates. The full logs and Lighthouse summary are in storage/logs/phaseA/20261204-175348. The next phase upgrades locked dependencies and adds CI audits on dev.
Phase B passed Pest, Pint, PHPStan, build, desktop/mobile E2E and Lighthouse. Locked Composer dependencies and npm audited clean. CI now runs both audits on dev pushes.
Phase C passed all six gates. Private buyback IDs, signed partner invitations, moderated reviews and authenticated Mailgun and Twilio support intake are included. Live inbound service requires provider credentials and provider-side webhook setup.

Phase D passed all six gates. Clover line coverage was 80.70% (10,824/13,412 executable lines).

Launch hardening deployed to staging at d278190. A fresh database backup passed compression, table and checksum checks. The new staging workflow, heartbeat, scheduled worker, nightly archive and sitemap passed verification. See FINAL_REPORT.md.

### 14 December 2026 — owner decisions

Commit `a3f0559` on `dev` applies items 2–7 of `docs/agent-prompts/2026-12-14-remaining-work.md`:
a single 30-day warranty rule in code, free diagnosis that no stored fee can override,
no insurance or refund of a completed repair, pickup inside Karnataka only, one
`contact@` address, and shop hours with Sunday closed enforced at booking.
Six new tests cover these rules (`BrandEmailTest`, `LaunchDecisionsTest` and updates
to the existing suites). Pest passed 722 of 726; the 4 failures were stale tests that
expected the old fee and address, and each passed after the update. Pint and PHPStan
are clean, `npm run build` passed and the AI docs check passed. Items 8–32 are not done.
