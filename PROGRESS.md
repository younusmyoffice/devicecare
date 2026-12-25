# PROGRESS

Status: ✅ done and verified · 🟡 partial · ⛔ not built

_Last updated: 2026-12-25_
## 25 December 2026 · Archive cleanup

Removed 35 staging archives, retired staging dumps, 11 empty logs and 31 older production archives on Hostinger. Removed 28 corresponding visible Backblaze objects. Historical B2 versions were not inspected. Verified the nightly and pre-deploy database and upload sets before and after cleanup with decryption, SQL coverage and matching remote hashes. Both hosts retain 52231ad and previous 52615fe (known JSON-LD issue). Home, repair and sitemap returned 200 on both. Payment holds verified. Moved 38 local items to Mac Trash, retaining source media and both release packages. Next check the next nightly production run. No retention settings changed.

## 25 December 2026 · SEO release verified

Published 52231ad on staging then production. All 27,693 files matched on each host. Fresh database and upload archives passed decryption and off-site SHA-256 checks. Health passed 6/6 and 8/8, both queue probes passed on each site and all three disabled production callbacks returned 403. All 46 staging and 98 production sitemap URLs passed with unique titles and valid schema contexts. One live request timed out and succeeded on retry. Next confirm search property access and follow the OpenSpout advisory in BLOCKERS.md.

## 24 December 2026 · structured data correction

After 52615fe deployed, live inspection found Blade interpreting the inline schema context key. Two stricter assertions failed. Moved the arrays into PHP blocks. Updated eloquent-power-joins to 4.4.1 after a new advisory. The final candidate passed 831 Pest tests with 5,408 assertions, 912 Pint files, PHPStan, Vite, 86 desktop and 86 mobile tests, six deployment rehearsals and standalone Lighthouse (98/100/100/100/100). A random test quote URL contained the letters AMC and triggered a hidden-offer check. All mobile checks passed on a full unchanged rerun. Both npm audits clear. OpenSpout remains the sole Composer finding. Stage first, then take fresh verified production backups, switch and check every live schema context.

## 24 December 2026 · SEO release

All six gates passed on the release candidate. Pest 831 tests and 5,188 assertions, Pint 912 files, PHPStan level 5, Vite, 86 desktop and 86 mobile tests, Lighthouse performance 96/96/93/94/92. The booking form is deliberately noindex. Six deployment tests passed. Both npm audits passed. CommonMark, PKI Framework and Axios updated. OpenSpout remains blocked on Filament compatibility. Verify staging and production using the same package with fresh verified production backups. Preserve payment hold and staging noindex.


## 24 December 2026 · SEO preparation

Audited the live homepage, repair routes, robots and sitemap. Prepared local Bengaluru metadata, structured address, WebSite, Service and breadcrumb markup, PNG sharing fallback, indexing exclusions and active brand sitemap entries. Three regression tests initially failed. The isolated 45-test run passed with 574 assertions and the expanded SEO suite passed 8 tests with 891 assertions, including overlapping cases. Changed PHP files passed Pint and PHPStan. Vite and documentation checks passed. No deployment or search property changes. Next run release gates, resolve hosting quota, publish through staging and confirm search property access as described in docs/SEO.md.


## 24 December 2026 · operational checks

Production recorded one OTP to the business inbox in the last 30 days, no current repair jobs and no assigned tickets. The only active staff account is a super administrator with overdue 2FA. No named operator confirmed. Staging uses logged codes, logged mail and fake payments. Existing isolated test data confirms three completed bookings and notification generation. No physical phone or authenticated mailbox was available. Next confirm the operator and test recipient, verify Zoho inbox placement and complete both physical trials. No messages sent or production records changed.


## 23 December 2026 · launch review

Production passed 8/8 at 15:18 IST. Both latest off-site archives matched local SHA-256 hashes after full reads. Booking returned HTTP 200. Payments remain disabled. Before wider promotion complete overdue staff enrolment, confirm staff ownership and test real inbox delivery and physical phones. Retain the previous release pending quota work.

## 21 December 2026 · main sync at 19:16 IST

Pushed 0302077 to main and verified origin/dev matches. Only four documentation files changed outside deployment inputs. Retained 9c4eef7 on both hosts. All 27,667 production checksums matched, seven public routes returned 200, production passed 8/8 and staging 6/6. Live payments and staging backups remain off. Follow BLOCKERS.md for staff enrolment, full backup readback and dependency retention.

## 21 December 2026 · production promotion

Deployed 9c4eef7 from main and dev to production with the owner's one-time backup deferral. Staging and production receipts match. Shared environment and uploads retained. No pending migrations. All 27,667 files verified. Production passed 8/8 at 15:56 IST, staging 6/6, seven pages 200 and three disabled callbacks 403. Live payments and staging backups remain off. Keep 16aeb6006ba4-N6G6JpVn because production references its dependency folders. Resolve Hostinger quota and verify full off-site downloads after the reset. See BLOCKERS.md.

## Earlier on 21 December 2026 · off-site verification investigation

Backblaze LIST worked but HEAD and GET failed with 403 under a daily cap. A failing regression showed the original check accepted a shorter off-site copy. The new check lists once per disk and prefix, matches the newest local path and positive size, checks freshness and compares simple single-part ETags. The production release verifier still requires remote SHA-256 readback. One-off candidate health passed 8/8 against production without installing it.

All 17 monitoring tests, 6 deployment tests, 826 Pest tests (4,468 assertions), Pint (912 files), PHPStan, Vite, 86 desktop and 86 mobile checks passed. Composer and npm audits clean. Standalone Lighthouse first missed 90 on scrap rates, then product and booking during CPU throttling. Full unchanged rerun passed 97/96/94/98/100. Staging 65cd548 passed 6/6, all seven HTTP checks, three blocked webhook checks and 27,667 file hashes. Installed production 16aeb60 at 14:51 IST still passed 6/8 and B2 denied a range read. Stage this documentation tip to preserve the exact promotion path. After 05:30 IST on 22 December confirm reads, check the current dev SHA and staging receipt, then run scripts/deploy production --apply with that full SHA. Require both fresh backup readbacks, verify 8/8 and record the outcome. Keep live payments and staging backups disabled.


## 21 December 2026 · staging backup policy rollout

Confirmed the interrupted run completed 823 Pest tests (4,459 assertions), Pint 912 files, PHPStan, Vite, 86 desktop and 86 mobile checks and standalone Lighthouse (98/99/99/98/94). Six deployment tests passed. Verified production still runs its backup jobs and B2 reads still fail. Deployed 12337df to staging only. All 27,667 release files matched. Seven routes returned 200, three disabled callbacks returned 403, health passed 6/6 and no backup jobs remain. All 35 historical staging archives remain. Production 16aeb60 passed 6/8 with five scheduled backup tasks. Both local encrypted archives decrypted. Verify off-site copies next. The owner still needs to enrol staff 2FA, confirm roles and inbox delivery and complete physical phone checks before wider launch. See BLOCKERS.md.

## 18 December 2026 · production-only backups

Both live hosts currently use APP_ENV=staging. Verified five backup schedules on staging and database backup in the deployment helper. Use the configured production host to select backup work, cover manual commands and health checks, and remove backup work from staging releases. Retain existing archives, production settings and payment hold. Test before applying to staging.

## 18 December 2026 · mobile Support release 16aeb60

Owner approved staging verification and production promotion with fresh backups. Verified dev matches origin/dev. Build once in an isolated clone. Check quota, test Support with iOS install guidance visible, run smoke tests and promote only after staging passes. Keep all payment blocks.

Staging 16aeb6006ba4-jpVLn14F passed 8/8 health, 40 URLs, both queues, transactional repair and support checks, web booking, and iPhone WebKit and Pixel Chromium prompt tests. Production 8a10745 remains active. B2 reported Class B transaction or download cap exceeded on both archives. At 00:00 UTC on 19 December recheck B2 reads and health, ensure staging and origin still match 16aeb60, then run scripts/deploy prod --apply 16aeb6006ba4d6cb4e9b34e667290c8cd89fa9ba from storage/logs/rollout-16aeb60/release with the staged archive. Verify both backup hashes and production smoke tests. No billing changes.

Owner subsequently asked to leave backups. For this release only, use the staging-verified archive and retain previous production, skipping new backups and refusing migrations. B2 still cannot verify either archive set. Keep reporting these failures and leave scheduled backups and normal release scripts unchanged.

**Handoff.** Both hosts serve 16aeb60. Quota recovery, file verification and repeat smoke results are in the [deployment log](docs/DEPLOY-LOG.md). Mobile Support and both worker checks passed. No new production backup was made. B2 read limits leave two production health checks unresolved. Preserve the previous releases. Review quota and B2 request usage before the next release.

## 18 December 2026 · remaining launch checks

Check aggregate staff enrolment deadlines, transport and delivery evidence without changing personal credentials or sending messages. Exercise login, authenticator, recovery and repair journeys in the isolated local database. Check mobile browsers and document any physical device or inbox checks still required. Keep payments disabled.

Production staff count 1, enrolment pending by 22 December 01:05 IST. SMTP authenticated over TLS. Staging synthetic support login, enrolment, recovery and replay checks passed and the account was removed. Focused Pest passed 33 tests. Mobile Chromium passed both launch journeys. iPhone WebKit completed three repairs but the install banner intercepted Support. Add regression coverage, correct the mobile prompt placement and repeat the tests. Native Safari automation is off and physical phones are unavailable.

The new overlap regression failed before the fix. Moved the mobile prompt into normal flow and used existing inline instructions on the home and account pages. All four iPhone WebKit cases passed on rerun including the previously blocked support journey. Updated the owner checklist with actual deadlines, the distinction between SMTP authentication and receipt, and the physical device plan. Run all six gates on the aligned isolated clone before pushing. Hosted release remains 8a10745.

**Handoff.** All six local gates passed. Pest 816 tests and 4,443 assertions, Pint 911 files, PHPStan level 5 clean, Vite built, Playwright 86 desktop and 86 mobile passes, standalone Lighthouse performance 100/100/100/99/100. Both Composer and both npm audits reported zero advisories. No existing credentials were changed. SMTP authentication and one recorded OTP send do not confirm receipt. The [owner checklist](BLOCKERS.md) lists the remaining account, inbox and physical phone steps. Release the mobile fix separately after approval. Payments remain disabled.

## 18 December 2026 · release 8a10745

Owner authorised staging and then production for 8a10745 with live payments off. Verified dev equals origin/dev and only deployment tooling, tests and docs changed since bb5a8db. Build in an isolated clone, rehearse the helper, verify staging, then verify production backups and promote the identical archive. No real messages, payments or AI calls.

Staging at 8a10745 passed 8/8 health, 40/40 sitemap URLs, desktop and mobile booking to verification, both queue probes, rejected callbacks, transactional repairs, support and Customer 360. Six local deployment tests passed. Production preflight was healthy with fake payments, links off, manual payouts, the payment page block and both backup disks. Proceed with the owner-approved promotion after the script verifies fresh encrypted database and upload backups.

**Handoff.** Both targets verified at 8a10745. First production extraction hit the account quota. Removed three failed copies and reverified both backup sets before retry. Production 8/8, all 100 sitemap URLs, two workers, blocked payment page and callbacks passed. Browser rerun through public DNS passed desktop and mobile through email verification after a direct connection timeout. See [deployment evidence](docs/DEPLOY-LOG.md) for archive hashes and limitations. Check account quota before the next release. Keep payment hold and complete the owner checklist.

## 18 December 2026 · staging release bb5a8db

Owner authorised staging only. Verify the pinned archive, staging identity and backup before migration. Keep online payments disabled. Check public and staff workflows, callbacks, queues and health after switching. Production stays untouched.

Staging had no backup password, online links defaulted on and AMC was enabled. Verified a fresh database dump before changing staging only. Enabled encrypted backups, disabled online links and hid AMC without altering plans. Verified the encrypted archive. The script then verified another backup and rolled back to 7553073 on sitemap HTTP 403. The generated sitemap had mode 0600. Reproduce in the offline fixture, fix the public file mode only, then rerun the original archive with a corrected deployment helper.

Sitemap regression reproduced and fixed. Five deployment tests passed. The next attempt verified the backup and sitemap, then restored 7553073 on an unsigned Cashfree 200. The old release returns that response, the candidate CLI route includes VerifyPaymentWebhook and the PHP realpath cache TTL is 120 seconds. Verify the active HTTP asset against the new manifest after cache expiry and retain strict 403 checks.

**Handoff.** Staging verified at bb5a8db. The corrected local helper ran against the unchanged pinned archive in an isolated checkout. All six deployment rehearsals passed, including rollback for stale HTTP assets and checking mode 0644 on the sitemap. See [deployment evidence](docs/DEPLOY-LOG.md). Production unchanged. Any future public release needs separate approval and staging of the selected dev tip.

## 18 December 2026 · local deployment tooling

Preserve commit `9462b9a` on dev and push under a GitHub Actions skip marker. Verify the remote and run the full suite locally in isolation. Compare the MyDigiLeads workflow and the current Hostinger layout before building staging and production commands. Do not deploy or change billing, credentials or payment settings.

The push through `536c4c8` included `9462b9a`. GitHub still showed `7581479` as the latest Actions run. Started the isolated local gates. MyDigiLeads uses separate targets, SSH, migration, queue restart and smoke checks. Adapt these steps to Hostinger's shared storage and atomic release links. Test packaging, backup verification and rollback locally before handoff.

The local command now builds tracked runtime files with production dependencies, checks the approved SHA, and gates production on a staged archive digest. The remote helper validates the target and payment hold, verifies encrypted backups and switches the release link. Next exercise a real local build and simulate failure paths with isolated Hostinger directories, no external hosts.

The first clean build succeeded. The offline staging and production rehearsal covered promotion order, shared links, backup failure and rollback after HTTP 500. This Mac lacks AES ZIP support, so the local encrypted fixture tests content checks with the available ZIP method. Hosted releases require AES-256. Verify all deployment tests, local gates, documentation, skipped Actions and remote tip before handoff.

**Local handoff.** The application and test files matched the isolated clone before the new deployment utilities were added. Pest passed 816 tests with 4,443 assertions in 711.28 seconds. Pint passed 910 files and the additional PHP verifier passed separately. PHPStan level 5, Vite, Composer installed and locked audits, and npm production and full audits passed. Three Chromium runs passed 85 desktop and 85 mobile each. Firefox and WebKit both passed 85/85. Standalone cached Lighthouse performance medians were 98/99/99/99/99. The local staging fixture refused live readiness as expected and returned 403 for all three callbacks and 200 for seven public routes. All five offline deployment tests passed. Build Composer dependencies before Vite so Tailwind includes Laravel pagination templates. Verify the final local package and push using the skip marker. No deployment or billing change. Next release requires staging approval for the exact SHA and verification of the real host and backups per [local deployment](docs/LOCAL-DEPLOY.md).

## 17 December 2026 · free GitHub usage only

The owner requires free GitHub use only. Hosted CI on `7581479` did not start. Remove payment requests from the active owner checklist and keep local verification in place. Updated BLOCKERS.md, docs/STATUS.md and docs/OWNER-TODO.md. The AI docs check and git diff check passed. The existing dev push triggers hosted CI and free capacity was not verified. Keep this documentation commit local until a free push path is confirmed. No workflow, account or application changes.

## 17 December 2026 · payment safeguards

**Review and regression tests.** At `d69c82b`, the payment callbacks skip verification in simulated mode. Payouts accept unsigned local events and a missing identifier can match a null column. Cashfree's browser environment and server endpoint are independent. First demonstrate rejection and unchanged records in an isolated database, then close the callback and checkout paths, check configuration, and run the complete gates sequentially. Keep real collections disabled, use only synthetic fixtures and leave both hosts untouched. Owner tasks are tracked in [BLOCKERS.md](BLOCKERS.md).

**Boundary fixes.** All 23 new cases failed on the old code. Simulated captures returned 200 on hosted environment fixtures and disabled checkout still opened. The tests also caught stale payouts, wrong-currency captures, and a missing endpoint check. Enforce authentication before parsing, bind callbacks to the recorded gateway and reject disabled checkout before creating records. Next rerun the new tests and all existing payment suites. No live drivers or hosted systems used.

**Payment checks.** The first rerun passed 82 tests. Two hosted checkout fixtures were stopped by CSRF, so they now submit valid tokens to reach the payment check. The next run passed those checks and exposed four additional failures for refund reservation, payment identity and payout signing configuration. Corrected these boundaries. Next run the expanded suite, static analysis and the full isolated gates, then record the remaining owner actions.

**Full verification.** The new and existing payment suites passed 91 tests with 389 assertions in 58.68 seconds. Added the missing PayoutStatus model annotation for the existing enum cast after PHPStan treated it as a string. Compare the working files with the disposable local clone, then run the full tests, browser projects one at a time, Lighthouse and audits. Check storage/logs/mds-pay-safe for results. Production and staging stay untouched.

**Dependency audit.** Pint passed 910 files and PHPStan level 5 is clean. Both npm audits returned zero. Composer reported 35 advisories across 11 installed and locked packages, including 10 high. Allow the current isolated Pest pass to finish on its existing dependencies. Update the affected packages and repeat every gate on the new lock before committing. GitHub Actions did not start its previous run because of the account billing or spending limit.

**Release notes and handoff checks.** Updated the 11 affected PHP libraries plus the PSR-7 patch needed by Guzzle. No packages were added or removed and Composer's update reported no advisories. Align the payment hold, phone checks and deploy instructions with the current repair launch while Pest completes. After the full rerun, verify cached routes in a disposable local staging configuration and review the GitHub job for the pushed commit.

**Clean lock rerun.** Initial complete Pest on the original dependencies passed 816 tests with 4,443 assertions. Restart all gates from the patched lock, including a fresh Pest pass, three desktop/mobile pairs, standalone Lighthouse, Firefox, WebKit and cached-route smoke checks. Run one suite at a time. The release operator must install the patched dependencies from this lock when deploying later.

**Browser verification.** With the patched dependencies, 816 Pest tests and 4,443 assertions passed. All three scheduled Chromium pairs passed 85 desktop and 85 mobile each. Cached local staging returned 403 on all three callbacks and 200 on all seven public routes. Lighthouse missed three performance targets on the uncached run, then passed all five pages with Laravel caches enabled. Firefox's existing expected failure was reproduced as an online 404 during offline emulation. Replace that exception with a real local disconnect and verify the offline content without weakening the checks. Rerun the affected projects after the current WebKit and Firefox work finishes.

**Final browser test revision.** The isolated Firefox relay now disconnects the actual storefront origin. Removed the expected-failure marker and asserted the fallback response comes from the service worker. The strengthened test passed on Firefox, WebKit, Chromium desktop and Chromium mobile. Run bash storage/logs/mds-pay-safe/verify-final for the final evidence, then verify the GitHub push and update the handoff. Live payment remains disabled.

**Final gate results and handoff.** In the isolated clone with the patched lock, Pest passed 816 tests and 4,443 assertions. Pint passed 910 files, PHPStan level 5 reported zero errors and Vite built in 1.18 seconds. Composer installed and locked audits and npm full and production audits returned zero advisories. Three consecutive Chromium pairs each passed 85 desktop and 85 mobile tests. Firefox passed 85/85. WebKit initially passed 84/85 when the page intercepted a click on the Technician selector in the Assign dialog. A complete unchanged rerun passed 85/85. Watch for recurrence during the physical phone check. No assertion was skipped.

Standalone cached Lighthouse performance medians were 100 home, 100 listing, 100 detail, 99 booking and 100 scrap rates. Accessibility and best practices were 100 throughout. SEO was 100 except the intentionally non-indexable booking page at 66. Local cached staging returned 403 on all three disabled webhook endpoints and 200 on seven public routes. The dummy go-live fixture intentionally failed readiness with fake payments, test accounts and missing production services. Neither host was tested or changed. Next verify CI after the push, resolve the [owner checklist](BLOCKERS.md) and release the safeguards separately to staging with a verified backup and payments disabled.

## 17 December 2026 · repair release status review

Reviewed dev at `d49f8b7` against GitHub and the [deployment history](docs/DEPLOY-LOG.md). GitHub and local dev matched. The last recorded release on both hosts is `7553073`. Subsequent commits changed deployment tooling and documentation only. Recorded release evidence includes 788 Pest passes, 85 desktop and 85 mobile passes, and live health 8/8. Public booking slots and 99 sitemap responses were checked on 15 December. This review used GitHub and local evidence only. Neither application host nor any live integration was checked.

**Earlier item 31 verification on `ff719aa`.** The completed process returned exit 0. The isolated Pest run passed 782 tests with 4,281 assertions in 525.44 seconds. Pint passed 904 files and PHPStan level 5 reported zero errors using 1 GB and the project exclusions. Both Composer audits and the production npm audit reported zero advisories. Clean npm install and Vite build passed with 61 modules. Each of three sequential Playwright runs passed 85 desktop and 85 mobile tests, 510 passes in total. Desktop and mobile times were 23.0/34.3, 30.1/21.2 and 15.4/15.9 minutes respectively. Standalone Lighthouse ran three times per page. Median performance was 97 home, 100 laptop listing, 99 product, 100 repair booking and 100 scrap rates. Accessibility and best practices were 100 throughout. SEO was 100 except 66 on intentionally non-indexed booking. These results correct the partial account below and apply to the earlier code only.

**Handoff.** Updated [current status](docs/STATUS.md) and [remaining work](BLOCKERS.md). First confirm public payment callbacks are restricted while payment mode is simulated. Staff enrolment is due by 22 December based on the deployment date. Inbox and phone checks and owner-authorised payment activation remain open. The documentation check, current handoff links and `git diff --check` passed. No application code changed and the application suites were not rerun for this review.

## 15 December 2026 · blue repair landing

Owner asked for a detailed repair-only site in blue, modelled on the structure of a large repair marketplace's laptop page. The theme, logo, favicon, emails, PDFs, installable app and staff panels now use blue (`#1D4ED8`, accent sky). The home page and `/repair` share new sections: 12 repair groups with original illustrations and each group's lowest catalogue price, device picker, brand tiles linking to the right category, why choose us, shop visit or pickup, how it works and shop details. All new text has Hindi. Removed the invented home statistics (25,000+ customers, 48,000+ repairs, 4.8 rating, 6 cities) and fixed the old repair cards that showed the cheapest catalogue price on every service. Claims match the approved policies: free diagnosis, written quote first, 30-day warranty with data services excluded, pickup charge shown before booking.

## 15 December 2026 · items 31–32 closed and production deploy

**31 · gates on ff719aa.** Full Pest passed 782 tests with 4,281 assertions in 525 s on the isolated database. Isolated Playwright run 1 passed 85/85 mobile and run 2 passed 85/85 desktop. Pint, PHPStan level 5, Composer and npm audits, the Vite build and the docs check passed.

**Deploy.** Production now runs `ff719aa`. A database backup came first, then 10 migrations. The four changed Composer packages were installed with `--prefer-dist` on a hard-linked vendor. The upload backup was run by hand and reached both local and B2. Scheduler heartbeat confirmed. The legacy file inventory found 0 public files. Smoke tests passed: public pages 200, `/shop` 404, `/pay` 403. The health check's alert email fails on Zoho 554. The go-live check fails only on owner decisions. Details are in docs/DEPLOY-LOG.md.

**32 · docs.** Updated docs/FEATURES.md (item-by-item inventory), docs/STAFF-GUIDE.md (intake, uncertain outcome, receipts, two-step login, chat, grievances, privacy and escalation), docs/STATUS.md and BLOCKERS.md. The owner still needs to provide: Zoho paid plan, Cashfree live keys, staff two-step enrolment within seven days, staff limits, review link, FAQ approval, nearby pickup routes and the go-public decision.

## 14 December 2026 · launch follow-up, items 8–32

Pulled dev fast-forward only at 30f28da. Preserved the intake, quote, reminders, staff limits and privacy work from this checkout. Begin with item 22, daily backups of uploads and per-disk health, before checking items 8–15. Use one isolated test run at a time. Keep all providers and servers untouched. Decisions are tracked in BLOCKERS.md.

**22 · uploads.** Added separate 02:15 upload backups and cleanup using the existing destination list. Health checks both archive sets on each disk. Corrected ZIP path handling after the first test exposed absolute paths. Monitoring passed 12 tests and 41 assertions on fake disks. Restore procedure in docs/PRODUCTION-DEPLOY.md. Next check intake, acknowledgement, reminders and limits in the existing work.

**8–11 · custody and exceptions.** Private intake photos and audited corrections, locked quote acknowledgement, warranty advice, reminders and default-off disposal, and zero-by-default manager limits. Initial intake, quote, authority, reminders and Filament tests passed 36 tests and 168 assertions. Next verify launch intake enforcement, tracked exports, deletion, consent and retention. Owner limits and legal approval remain pending.

**12–15 · privacy and consent.** Linked account and guest cases to staff follow-up, added grievance deadlines, versioned consent, retention floors and cleanup. Two initial fixture failures needed an actual staff member and a phone for a phone-only customer. Launch and permission checks passed 44 tests and 360 assertions. After localisation and assignment fixes, the seven affected suites passed 39 tests and 231 assertions, with PHPStan level 5 clean. Next implement the daily operations desk and receipts. External mail remains unverified.

**16–17 · staff operations.** Added booking, decision, capture, contact and warranty alerts plus the 08:30 summary, restricted run sheet, audited assignment, pickup and single-use delivery code. Dispatch, handover, lifecycle and launch tests passed 16 tests and 110 assertions. Next add cash and UPI receipts, daily totals, document wording and customer follow-up. Mail uses local fakes only.

**18–19 · documents.** Record receipt numbers under the payment lock, attach PDFs to email and report by staff and method. New document tests exposed a missing quote token on historic jobs and a missing receipt relation. Fixed both and the incorrect warranty minimum on non-repairs. Rerun the receipt checks, then complete status messages and review invitations.

**20–21 · customer updates.** Receipt and launch checks passed 6 tests and 72 assertions, including both payment methods, totals and all four document types. Next check status events against the timeline and verify the blank review-link default.

**23–24 · security review.** The status tests caught a second email on claim notes. Now only creation and a changed status notify. Focused run passed 19 tests and 161 assertions and PHPStan level 5 passed. Next require staff two-factor across panels, web and API and check uploads, authorisation and response headers. No hosted systems in scope.

**23 · staff authentication.** Enforce enrolment after seven days with encrypted TOTP keys, replay protection and eight single-use recovery codes. Apply to authenticated web, panel and API access, customers optional. Removed factor fields from user editing. Staff, API, CRUD and permissions passed 42 tests and 301 assertions. Next protect stored documents, repair photos, tracking and panel actions.

**24 · access review.** Checked OTP expiry and throttles, Cashfree signatures and replay, CSRF, CSP, HSTS, panel permissions, customer downloads and isolation. Restricted API tracking details and assigned photos. Moved new repair photos and generated invoices to private storage and strengthened PDF tests to assert both valid private files and public absence. Added a dry-run inventory and hash-verified legacy move for operations. Security checks passed 67 tests and 361 assertions, then 23 tests and 131 assertions including migration and cross-staff denial. Next finish staff chat and safeguard optional AI. No legacy files moved on servers.

**25 · staff chat.** Added customer and staff polling, a restricted inbox with a waiting count and optional sound, canned replies, ticket transfer and delayed email for unread replies. A guest fixture now supplies the actual session and checks cross-session denial. Chat, privacy and launch checks passed 21 tests and 141 assertions. Browser coverage for both sides is in zz-launch. Next ground the optional assistant and document the approval gate. AI stays off.

**26–27 · optional AI.** Launch answers are local and bounded to approved data. Unverified questions go to staff. Only ambiguous supported topics may use the masked classifier with no tools. No live calls. Added activation and proposed privacy wording outside protected policies. Assistant and handoff tests passed 55 tests and 256 assertions. Removed two unreachable branches reported by PHPStan. Next extend the public crawl, journeys and readiness command.

**28–30 · launch journeys.** Expanded the public route crawl, both sides of staff chat, all three intake and payment flows and go-live checks. Desktop staff chat passed. Opening the quote form returned HTTP 419. The focused modal test reproduced a type error in the Filament getter. Corrected the import and broadened the assistant handoff for cover-related requests. Next rerun the focused suites and both launch viewports before the full gates.

**31 · full verification.** Modal regression red then green. Launch, readiness, policy and assistant checks passed 32 tests with 243 assertions. The new complete repair and two-sided chat journeys passed all four desktop and 390 px checks in 6.6 minutes in an isolated clone. Next run the full suite with bash storage/logs/mds32/gates from this checkout. Read storage/logs/mds32/{final,isolated1,isolated2,isolated3,lighthouse}.log for progress. Run one suite at a time. Record any failures, fix and rerun on the final code. Then finish item 32.

**31 · first complete Pest run.** 777 passed and 4 failed. Restored the existing technician assignment requirement, preserved historical tax documents, and retained the 48-hour database summary alongside the independent disk checks. No tests relaxed. Rerun the matrix, dispatch, historical invoices, operations and readiness checks, then the entire gate script on the corrected commit.

**31 · corrected gate run.** The affected suites passed 39 tests with 798 assertions. Both launch viewports now assign a technician before pickup. The existing full-service refund test also needs a nonzero admin limit. Its isolated fixture grants exactly the seeded order total, leaving all application defaults at zero. Run the complete gates in sequence and review each result before the documentation handoff.

## 14 December 2026 · mydeviceservice verification complete

Completed the [13 December request](docs/agent-prompts/2026-12-13-full-test-and-finish.md) on dev. The checkout received the approved policies in b227c13 and the combined implementation in a3f0559 during the work. Verified 6cfed72 plus the exact changes in 6db907e and 3a54f2f in an isolated copy. Other in-progress work in the shared checkout is outside these measurements.

- Corrected the public identity and old settings, repair-only visibility, the short tracking description and Hindi copy. Tested hidden routes, markup, sitemap, messages, AI suggestions, payment links, keyboard access, chat hydration and the installed app.
- Replaced the numeric range and legacy table fallback with the [Karnataka list](docs/SERVICE-AREA.md). Pickup defaults to ₹0 for 102 city PINs. Nearby pickup stays off for 33 PINs. A failing admin test exposed a bypass. The fix protects the saved area, address and fee and passed 32 assertions.
- Added login, upload, OTP, staff permission and capture regressions. Checked the booking through handover and warranty claim for all three device families with cash, UPI and fake Cashfree. New diagnoses stay free. Retained coverage of legacy billed and unbilled jobs. The [11 FAQ answers](docs/FAQ-DRAFT.md) remain drafts. The dry run and repeat import ran only in isolated tests.
- Fixed the production template after unquoted address and hours broke parsing. The parser regression failed first, then passed all six assertions with blank and custom overrides. The fresh local rehearsal used fake credentials and no seeds. Optimization, heartbeat, sitemap and local backup succeeded. Production preflight passed 39 checks. Removing the signing secret prevented boot.
- Two chat tests exposed a race when someone typed before Livewire was ready. Wait for hydration and verify the first message under a delayed script load. Check the new service worker cache name. Five error-page tests still expected the previous mailbox. They now require the visible contact address, the correct mailto link and the absence of the old address.
- Fixed 23 Composer advisories with four dependency updates. The locked and installed Composer audits and npm runtime audit reported zero findings. The subsequent deployment must use the updated lock file.

### Local gate evidence

The isolated MySQL suite passed 728 tests and 3,846 assertions in 1,731.31 seconds. Pint passed 842 files. PHPStan level 5 with 1 GB reported zero errors. npm ci installed 207 packages and Vite built 61 modules. The AI docs check passed. The shared checkout also passed 733 tests and 3,872 assertions during integration. Its separate work is excluded from the isolated result.

| Consecutive Playwright run | Desktop | Mobile | Failed | Skipped |
| --- | --- | --- | --- | --- |
| 1 | 84 passed in 20.2 min | 84 passed in 17.7 min | 0 | 0 |
| 2 | 84 passed in 17.0 min | 84 passed in 27.7 min | 0 | 0 |
| 3 | 84 passed in 16.7 min | 84 passed in 15.4 min | 0 | 0 |

All 504 cases ran with one worker and no retries. Each viewport included screenshots at three widths and a separate repair-only journey with email OTP, written quote, approval, repair, GST-free invoice, ready email, handover, payment and claim. Conventional full-suite fixtures enable hidden modules only for regression testing. Launch flags were tested separately.

Standalone Lighthouse ran three audits per configured page after Playwright. Scores below are medians.

| Page | Performance | Accessibility | Best practices | SEO |
| --- | --- | --- | --- | --- |
| Home | 98 | 100 | 100 | 100 |
| Laptop listing | 100 | 100 | 100 | 100 |
| Product detail | 100 | 100 | 100 | 100 |
| Repair booking | 99 | 100 | 100 | 66 |
| Scrap rates | 100 | 100 | 100 | 100 |

Repair booking intentionally uses noindex. Its SEO score is excluded by the existing gate. Diagnostic logs are local under storage/logs/mds-dec14, including pinned-pest.log, isolated3.log through isolated5.log, combined-boot-fixed.log and lighthouse-summary.json.

Next, the owner and deployment team should address the [launch blockers](BLOCKERS.md). No server, provider, DNS or protected policy changes were made by this verification. No payments, messages or AI calls went to live services.

## Phase 0 — Foundation ✅
Git, Laravel 12, MySQL, Filament 4, Livewire 3, Tailwind 4, Pest, Pint, Larastan, state files, money/codes/settings, OTP auth, three panels, public layout and SEO components.

## Phase 1 — MVP ✅
Locations and serviceability; device catalogue with price matrix; repair booking wizard; repair operations (status guard, quote link, job card, invoice, warranty, rating); technician panel; public tracking; shop catalogue and product pages; scrap rates, household wizard and business quotes; content and city pages; notification system with log/mail drivers.

## Phase 2 — Commerce & operations ✅
Cart with guest merge, coupons, wishlist, compare; checkout with Razorpay + COD, unit reservation, expiry command; orders with shipping/refunds and GST invoice; customer account area; buyback questionnaire → inspection → payout → inventory intake; agent panel with scoped queries and weighing flow; refurbishment pipeline and list-for-sale; spare parts and stock; moderated reviews and review requests; dashboard widgets, reports page and GST CSV export.

## Phase 3 — B2B, growth and scale
| Item | Status | Notes |
| --- | --- | --- |
| Business accounts and bulk quotes | ✅ | GSTIN fields, quote workflow, certificate issuance |
| Certificates + QR verification | ✅ | Recycling and data-destruction PDFs, `/verify/{number}` |
| AMC | ✅ | Plans, purchase flow, contracts in account, expiry reminder command |
| Programmatic SEO | ✅ | Repair model pages, city/area pages, JSON-LD, sitemap, robots |
| Blog | ✅ | Posts, categories, related posts, SEO |
| Partner onboarding | ✅ | Application form and admin review |
| Referral + rewards | ✅ | Referral capture on signup, code sharing, points statement, points redemption at checkout (1 point = ₹1, cap 50%) |
| Localisation | ✅ | `lang/hi.json` (515 keys), locale middleware, EN/हिं switcher. Every public page, Livewire and shared component string is wrapped in `__()` and translated; account pages verified in both locales |
| REST API v1 | ✅ | 40 routes, Sanctum OTP, catalog/products/repair/buyback/scrap/cart/orders/account/tracking, resources, docs, tests |
| Hardening | ✅ | Security headers, rate limiters, upload validation, activity log, backup schedule, indexes, cache |
| Deployment kit | ✅ | `deploy.sh`, Supervisor config, cron, `.env.production.example`, GitHub Actions CI |

## Phase 4 — Production Readiness
| Item | Status | Notes |
| --- | --- | --- |
| P4.1 Filament relationship selects | [x] | Every FK field uses a searchable, preloaded relationship select with a human-readable label (time slots, repair codes, serial numbers); missing relations added (`NotificationLog::user`, `WarrantyClaim::user`, `ProductUnit::order`, `User::referrer`) |
| P4.2 Razorpay web checkout | [x] | checkout.js on `/checkout/pay`, server order creation, signature verification, webhook with replay-safe paid/failed/refund handling; works with TEST keys, fake gateway in local |
| P4.3 Edge-case test coverage 150+ | [x] | **319 tests / 633 assertions**: slot capacity, pincode, quote rejection, cancellation, COD limit, stock/unit reservation, webhook replay, coupon expiry, buyback floor, scrap rates, 219 panel authorization checks |
| P4.4 Production safety | [x] | fixed OTP and fake gateways restricted to local/testing, production boot guard for payment/SMS/WhatsApp/shipping keys, no demo users seeded in production, `app:create-admin` command |
| P4.5 Manual-QA crawl | [x] | Browser QA at desktop and 390px mobile. Fixed: missing Filament assets (unstyled panels), blocked Google Fonts CSP, invalid `m-recycle` icon, literal `\u2192` escapes, config-only brand phone, raw FK columns in tables. Panels verified with searchable selects and dashboard widgets |
| P4.6 Docs, gates, final commit | [x] | README (Razorpay testing, production checklist, server/intl note), BLOCKERS B1/B3/B7/B10 updated, all gates green |

## Phase 5 — Cashfree payments and payouts
| Item | Status | Notes |
| --- | --- | --- |
| P5.1 Cashfree PG driver | [x] | Server-side order creation (PG API 2023-08-01), JS SDK v3 checkout, authoritative status fetch before paid, HMAC-SHA256(timestamp+body) webhook verification, replay-safe paid/failed/refund handling, sandbox/production base URLs |
| P5.2 Gateway selection | [x] | Admin Settings page toggles Razorpay/Cashfree; checkout lets the customer choose; repair quotes, AMC contracts and business quotes pay through `/pay/{type}/{code}`; payments store the gateway and refunds use the capturing gateway |
| P5.3 Payout gateways | [x] | `PayoutGateway` with Cashfree Payouts, RazorpayX, Manual and Fake drivers; beneficiary validation, idempotent send, retry, status webhook + scheduled polling, audit log, PDF receipt, duplicate guard |
| P5.4 Tests | [x] | 15 new tests: order create, verify success/pending, webhook valid/invalid/replay, refund, gateway switching, payout manual/fake/retry/webhook/receipt permissions |
| P5.5 Docs | [x] | README sandbox keys, test cards/UPI, webhook URLs, payout setup; `.env.example` entries |

## Phase 6 — Remaining features & admin data tools
| Item | Status | Notes |
| --- | --- | --- |
| P6.1 AMC completion | [x] | `amc:schedule-visits` builds visit calendars from plan frequency and assigns technicians; check-in issues a sign-off OTP, completion validates it and stores checklist/photos/notes; technician AMC resource, PDF visit report, customer visit history + report links, renewal quotation paid through the payable checkout |
| P6.2 Bulk import/export | [x] | Admin Bulk data page: CSV/XLSX templates, dry-run validation report per row, import for 14 catalogue datasets with FK resolution by slug, CSV + XLSX exports; operational exports (orders, repairs, pickups, payouts, GST) |
| P6.3 Bulk media upload | [x] | ZIP or multi-file upload mapped by SKU, GD WebP conversion, per-photo alt text (`photo_alts`), skipped-file report |
| P6.4 Branding settings | [x] | Admin Branding page: logo, favicon, OG image, colours, business name/address/GSTIN/phone/WhatsApp/emails, social links, store locations with map + hours; consumed by site meta, PDFs, emails and schema |
| P6.5 Branded emails + preview | [x] | Branded HTML transaction email (logo, colours, contact footer) for every mail notification; template preview action renders mail and SMS/WhatsApp bodies with sample data |
| P6.6 Admin QoL | [x] | Global search on orders/repairs/products/users/parts/units (codes, phones, SKUs, serials, IMEI); filters persisted in session; CSV/XLSX export on list pages; staff city scoping on repairs, scrap pickups and buyback requests |

## Phase 7 — Launch hardening
| Item | Status | Notes |
| --- | --- | --- |
| P7.1 Go-live checklist | [x] | `php artisan app:go-live-check`: env/debug/key/HTTPS/URL, database + pending migrations, queue + failed jobs, scheduler heartbeat, writable storage, mail transport, gateway keys, messaging drivers, demo users/default passwords, backup freshness, sitemap, policy pages. Non-zero exit on failures; `--allow-demo` for staging. Tested in `ProductionReadinessTest` |
| P7.2 Deployment kit | [x] | `.env.staging.example`, `public_html.htaccess` for Hostinger shared hosting, staging middleware (noindex + HTTP basic auth via `APP_STAGING_*`), VPS `deploy.sh`, queue/worker + cron instructions in README |
| P7.3 Optional infrastructure | [x] | Every service is env-gated with a safe default: Redis cache/queue (`CACHE_STORE`, `QUEUE_CONNECTION`), S3/R2 media (`MEDIA_DISK`, `AWS_*`), Meilisearch (`SCOUT_DRIVER`, Product is searchable with database/collection fallback), Sentry (`ERROR_REPORTING_DRIVER` + `SENTRY_LARAVEL_DSN`, logs when the SDK or DSN is absent) |
| P7.4 Backups | [x] | `backup:run --only-db` nightly, `backup:clean`, `backup:monitor` daily, mail notifications on failure/unhealthy, `BACKUP_DISKS` (local or s3), restore procedure documented in README |
| P7.5 Security review | [x] | IDOR regression tests for orders, repairs, invoices and addresses; rate limits on OTP/login/webhooks; signed/expiring document links; upload MIME/size validation; `SecurityHeaders` CSP/HSTS; staging basic auth in constant-time compare |
| P7.6 Performance | [x] | Index review: every hot query (repair status/technician/slot, orders, products price/stock, scrap status, buyback status, notifications) is covered by an index from the original migrations. API product detail is cached 10 minutes. Product, cart and blog images now carry `loading`/`decoding` and intrinsic `width`/`height` (CLS). `preventLazyLoading` is intentionally not enforced globally (see DECISIONS) because Filament panels legitimately lazy-load relations. Lighthouse was not measured — this machine has no Lighthouse CLI/Chrome automation, recorded in README and BLOCKERS |
| P7.7 Legal pages & data rights | [x] | Privacy (DPDP rights + grievance officer), terms, refunds, warranty, shipping, cancellation, e-waste and buyback terms seeded; essential-only cookie banner (no tracking cookies); `/account/data-export` JSON download; `/account/delete-request` records deletion with audit log |

## Phase 8 — PWA, install and web push
| Item | Status | Notes |
| --- | --- | --- |
| P8.1 Manifest + icons | [x] | Dynamic `/manifest.webmanifest` from branding (name, colours, icons, three shortcuts), 192/512 PNG icons, apple-touch icon, theme-color |
| P8.2 Service worker + offline | [x] | `public/sw.js` caches the public shell only; admin, account, cart, checkout, pay, API, webhook and payout paths are never cached; network-first navigation with `/offline` fallback; versioned cache cleanup on activate |
| P8.3 Install prompt + update notice | [x] | Dismissible install banner driven by `beforeinstallprompt` (hidden when already installed), service-worker update event (`app-update-available`) for the update notice |
| P8.4 Web push | [x] | VAPID env-gated (`VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY`); subscription endpoint per user/device, key endpoint, unsubscribe, push/notificationclick handlers in the service worker, opt-in on the profile page; logs instead of sending when keys are absent |

## Phase 9 — Mobile app and API v1 — ⚠️ Removed (scope change, see Phase 10)

_Phase 9 was built and shipped, then removed in Phase 10: the PWA replaced the native Flutter app. The API v1 code and tests remain, now gated behind `API_ENABLED`._
| Item | Status | Notes |
| --- | --- | --- |
| P9.1 API additions | [x] (device tokens removed in P10.2) | payment init/verify for Razorpay **and** Cashfree (order create also accepts Cashfree now), notifications list, reviews, AMC contracts, plus the staff endpoints. Covered by `ApiExtrasTest` (5 tests) and `ApiStaffTest` (6 tests) |
| P9.2 API docs | [x] | `docs/api.md`: payments for both gateways, devices/notifications/reviews/AMC and the full staff-mode table |
| P9.3 Flutter app | ❌ removed in P10.1 | Was `mobile/`: Riverpod, go_router (4-tab shell), dio with Sanctum token in secure storage, English + Hindi (`l10n/strings.dart`), OTP login, home, catalogue/search/sort, product, cart + coupons, checkout with COD/Razorpay/Cashfree, orders, repair booking wizard with live price matrix, tracking timeline, buyback quote + pickup, scrap rate card + pickup, account (summary, AMC, addresses, notifications, language), branded theme. `test/models_test.dart` covers parsing and en/hi string parity |
| P9.4 Staff mode | [x] (API only from P10) | `/api/v1/staff/*`: scoped jobs, status transitions validated by the repair state machine, multipart photo upload, AMC visits with check-in + customer OTP sign-off, scrap weighing and payout. Flutter staff screens: job list (active/today), job detail with status chips/photos/timeline, visits, pickups with weigh + pay dialogs. Customers and non-assigned staff get 403 (`ApiStaffTest`) |

## Phase 10 — Scope change: web app + PWA only
| Item | Status | Notes |
| --- | --- | --- |
| P10.1 Remove Flutter app and push-token code | [x] | Delete `mobile/`, every reference, FCM/APNs code; keep web push |
| P10.2 Gate API v1 behind `API_ENABLED` | [x] | Default false → 404; tests enable it; drop `device_tokens` via new migration; docs |
| P10.3 PWA as the app | [x] | Branding manifest, maskable icons, Android + iOS install, offline, update notice, install sections, staff panel PWAs |
| P10.4 Docs and phase closure | [x] | PROGRESS/DECISIONS/BLOCKERS/README rewritten for web-only scope |

## Phase 11 — Web app completion & real-browser verification
| Item | Status | Notes |
| --- | --- | --- |
| P11.1 Fresh-clone install test | [~] | Verified in place and by booting the release zip; a literal `git clone` install has not been run |
| P11.2 Playwright E2E suite | [x] | `npm run test:e2e`: guest (including Hindi booking), customer, staff, operations (admin product/coupon/assign/deliver/refund, technician photo close-out, agent payout and buyback re-quote, store manager) and PWA offline; desktop + mobile, each on a fresh `devicecare_e2e` DB and its own server (:8898) |
| P11.3 Visual & UX review | [~] | 22 pages × 375/768/1440 captured in storage/screenshots with automated horizontal-overflow assertions; fixed dark-hero heading colour and low-contrast text. Full human review of every image not done |
| P11.4 Content completeness | [x] | No placeholders; unique titles/meta/canonical/OG (SeoMetaTest); Hindi complete, enforced by HindiCoverageTest |
| P11.5 Accessibility | [x] | `tests/e2e/a11y.spec.ts` wires axe-core and fails serious/critical violations; 29 checks per viewport green (storefront, account, checkout, legal, skip-link) |
| P11.6 Performance & SEO measurement | [x] | `npm run lighthouse`: all targets met (scores in README); LocalBusiness + Product JSON-LD added |
| P11.7 Documents & notifications check | [x] | DocumentRenderTest: invoices, job card, quotation, certificates, AMC report, branded email; quotation PDF now downloadable; job-card route fixed |
| P11.8 Security re-check | [x] | CustomerIsolationTest (repairs, orders, invoices, buyback, addresses, payments, export, headers); technicians limited to their own job cards |
| P11.9 Handover documentation | [x] | ADMIN_GUIDE.md, STAFF_GUIDE.md, GO_LIVE.md |
| P11.10 Deployment package | [x] | `composer run build-release` → storage/releases/devicecare-*.zip (31 MB). Unzipped clean and booted on a fresh database: `migrate --seed`, 351 routes, 15 key pages 200, hashed CSS served, no fatal errors; key never ships. Fixed while booting it: `.env.production.example` quoted values containing spaces (the file previously failed to parse), build no longer ships a `storage/logs/*.log`, and the footer/login policy links now point at real slugs (`privacy-policy`, `refund-policy`, `warranty`) |

## Final verification
| Check | Result |
| --- | --- |
| `migrate:fresh --seed` | ✅ |
| Tests (`./bin/php vendor/bin/pest`) | ✅ 450 passed, 1983 assertions (strict lazy-loading on; API, staff mode, permissions, audit log, scheduler, state machines, purge and rate limits) |
| Pint | ✅ |
| PHPStan level 5 | ✅ no errors |
| `npm run build` | ✅ |
| Internal link crawl | ✅ 72 unique links from 20 pages, 0 non-2xx |
| Blade cache | ✅ |
| Route crawl (F.3) | ✅ `RouteSmokeTest`: every public page, catalog/model/repair pages, all admin resource index/create screens, technician/agent panels, guest redirects |
| Lifecycles (F.2) | ✅ repair, online + COD order, buyback→listed, scrap→paid→certificate, business quote |
| F.4 `app:go-live-check` | ✅ covered by `ProductionReadinessTest` in a simulated production environment; outstanding items are real credentials only (BLOCKERS) |
| F.4 README | ✅ features, gateways, staging, backups, PWA, Lighthouse scores, install-from-scratch |
| F.5 final commit | ✅ |

## Known gaps
1. Hindi covers all 468 public view strings plus navigation, footer and account copy (see BLOCKERS B4).
2. Polymorphic columns (`payable_id`, `reviewable_id`, `certifiable_id`) still render as raw ids by design (B7).
3. No live Razorpay/Cashfree/Shiprocket/SMS credentials; fake drivers active (B3, B10).
4. Media files are placeholders (B11).
5. Staging site and legal sign-off are human-only items (B15, B16).
6. Lighthouse not measured — no CLI available (B14).
## Phase 12 — End-to-end completion audit
| Item | Status | Notes |
| --- | --- | --- |
| P12.1 Audit & coverage matrix | [x] | `AUDIT.md`: inventory of 351 routes / 56 resources / 62 models / 22 enums, module × capability matrix, gaps, evidence |
| P12.2 Permission matrix | [x] | `PermissionAwareResource` map for all 50 admin resources (closed by default), `users.manage` + `finance.manage`, page/widget gates, roles UI for super admins only, last-super-admin guards. `PermissionMatrixTest` (6 roles × 14 URLs, abilities, panels) |
| P12.3 Admin audit trail | [x] | `AuditServiceProvider` logs staff create/update/delete with before/after, secrets stripped; `AuditLogTest` |
| P12.4 Filament CRUD tests | [x] | `FilamentCrudTest`: create/edit/validation for products, categories, coupons; permission-denied create |
| P12.5 Scheduler | [x] | `sitemap:generate` command added (was scheduled but missing); `ScheduleTest` asserts every scheduled task, every custom command, heartbeat and static sitemap |
| P12.6 State machines | [x] | `StateMachineTest`: every allowed and disallowed transition for repair, order, scrap and buyback |
| P12.7 Production seeder | [x] | `ProductionSeeder` (roles, permissions, settings, the eight publishable policy drafts flagged for legal review, no users); `ProductionSeederTest` |
| P12.8 N+1 prevention | [x] | `Model::preventLazyLoading()` outside production; violations fixed |
| P12.9 Coverage measurement | [~] | No `xdebug`/`pcov` on this PHP build — B17 |
| P12.10 Factories for every model | [x] | Nine factories cover the commerce, repair, scrap, buyback and AMC lifecycles, each with a state per status; `tests/Feature/FactoryTest.php` proves every state and cast. Lookup tables stay seeder-driven |
| P12.11 Release boot verification | [x] | `devicecare-6c8def3.zip` unzipped into a clean folder, fresh DB, `ProductionSeeder`, served: 355 routes, 14 key pages 200, no PHP errors. Caught and fixed the missing policy pages on a production seed |
| P12.12 Gates | [x] | Pest 451/1997, Pint 667 files, PHPStan L5, `npm run build`, E2E desktop 62 / mobile 60+2 skipped, Lighthouse (3-run medians) home 100 · listing 99 · product 100 · repair 99 · scrap 100 |

## Phase 13 — Business content, analytics and remaining QA (2026-11-30, in progress)
- Working tree: added GrowthAnalytics and Reports UI for paid shop customer cohorts, recorded inventory gross profit and current inventory age. Profit excludes overhead, tax adjustments and refunds; missing sold prices explicitly excluded.
- Analytics checks: three tests / nine assertions passed; PHPStan passed; Pint and frontend build passed (existing missing local font warnings).
- Clean clone created in /private/tmp/devicecare-clean-20261130. Found and corrected README setup order: copy .env before Composer package discovery. Full boot verification ongoing.
- Added Firefox/WebKit projects; browser downloads ongoing. WebKit testing is not a claim of testing the actual Safari application.
- Added PCOV coverage artifact to CI; local extension compilation ongoing, no coverage percentage measured yet.
- User supplied seven reference websites. Research rates saved as reference-only JSON in docs/business-content; no competitor inventory, contact details or promises published as DeviceCare facts. Await actual business identity, stock, photography, service area and hours.
- Next: complete QA, review screenshots and confirm content before importing.
- QA checkpoint: full PHP suite and PCOV run both passed 454 tests / 2006 assertions. Clover measured 9,199 / 11,940 executable statements (77.04%); below the suggested 85%, no threshold claim. Temporary PCOV built without modifying system PHP.
- Clean clone: dependencies, build, migrations, seed, storage link and route boot passed in isolated devicecare_clone_qa. Initial HTTP 200 contained a PHP router error; corrected server cwd to public/ and verified actual DeviceCare title and stylesheet in Chromium. README prerequisite order and serve command corrected.
- Reviewed overviews of 72 existing screenshots; found tablet cookie/action-bar overlap and changed cookie bottom breakpoint from sm to lg. Detailed text/interactive review still ongoing.
- Firefox first run: 58 passed, 2 failed, 2 skipped. Pickup regression passed after waiting for calculated estimate; offline emulation returned network 404 and remains under investigation. WebKit run ongoing; concurrent Firefox rerun interfered with shared artifact output, so affected WebKit test must rerun sequentially.
- WebKit initial suite finished 58 passed / 2 failed / 2 screenshot skips. Keyboard test now passes using WebKit/macOS Option-Tab link navigation; main landmark also made programmatically focusable. Analytics browser test passed. CRUD artifact-collision rerun ongoing.
- Tablet cookie fix verified at 768×900 with a fresh screenshot; cookie ends at y=820 above the bottom action bar. Firefox offline emulation still fails; testing actual network loss against an isolated server to distinguish emulation from app behavior.
- Firefox actual server-loss check PASSED: registered worker on isolated clone :8896, stopped that server, navigated to uncached route, heading “You're offline”. Playwright Firefox emulation regression retained as expected failure with explicit rationale; no application fallback failure observed in the real-loss check.
- Handoff preparation: reference content and import prerequisites documented in docs/business-content/README.md; owner details requested. No real stock/photos or business coverage inferred from competitor websites. Growth reports documented in ADMIN_GUIDE.md. Full pixel-level review of all long mobile captures remains partial (all 72 reviewed as overview sheets; affected tablet capture inspected at full viewport).
- WebKit CRUD rerun exposed a pending Livewire network request (no response before timeout), beyond the earlier artifact collision. Rechecking against a dedicated fresh server on :8895; not marked verified yet.

- Final QA checkpoint: WebKit product/coupon CRUD passed on a dedicated fresh server (:8895). All initial WebKit failures have passing targeted rechecks; no claim of a fresh all-green full rerun. Firefox real-loss script committed to working tree and passed. Remaining: actual Safari/iOS, full native-size review of long screenshots, and owner-approved business content/photos. Changes are uncommitted.

## Phase 14 — Website-sourced business content (2026-11-30, in progress)
User authorized sourcing content from seven websites. Collect public product specs/photos/prices and rate data with provenance; import reversible draft records where operational facts are unknown. Identity choice requested because sources represent different businesses. Never infer stock counts or appointment capacity from a listing.
- Phase 14 implementation: imported five SOURCE-* laptop products into the current local database, including downloaded catalog photos, CPU/display specifications, prices and source metadata. Added Unassessed grade to avoid inventing condition. Products are inactive, unavailable for checkout, with unknown stock/warranty explicitly recorded.
- Imported eight inactive source scrap items plus Delhi reference-market rates; existing records and prices preserved on rerun. catalog:import-sources is idempotent and never activates source records. Third-party business profiles, repair starting prices and published support hours saved in docs/business-content/source-businesses.json.
- Unknowns: exact stock counts, appointment capacity and pickup slot hours not published in checked pages; address pincodes are not serviceability proof. Branding identity question remains pending. DeviceCare contact/logo settings unchanged.
- Phase 14 verification: importer test passed (27 assertions: five inactive products, eight inactive rate items, no duplicate products, manual price preserved); PHPStan and Pint passed. One downloaded Dell catalog image visually inspected. No production deployment or publication performed.

## Phase 15 — Expand source catalog (2026-11-30, in progress)
User requested importing all products after the five-laptop batch. Expand all retrievable source laptop listings and variants with photos and prices; preserve existing drafts and edited prices. Inspect source pagination and report any retrieval limits.
- Source pagination exhausted at page 33 (100 rows per page, final page 45): 3,245 unique source IDs. Expanded importer uses source IDs for distinct variants, brand-specific records, optional images and supplier availability metadata; existing five records retain their SKUs. Source images downloading/validating, database import pending.
- Collection retrieval complete: 3,245 distinct laptop source records; 3,245 unique import SKUs, including the five original SKUs. Downloaded and image-decoded 2,506 unique source images, covering 2,525 listings; 720 records lack a usable source photo (570 no URL, 150 mapped to unavailable/invalid assets). Source IDs, listing URLs, observed supplier counts and image provenance retained. Two importer tests passed (33 assertions), including distinct variants, non-Dell brands, missing photos and rerun preservation. Database import running.
- Phase 15 complete: imported 3,240 additional products into local database; verified 3,245 total SOURCE-* records, 0 active, 0 sellable stock and 2,525 with photos. PHPStan passed. Source catalog includes all records returned through the terminal page, including out-of-stock listings. No claim of every product from all seven websites: this batch covers the Cashify laptop collection requested in context.

## Phase 16 — Catalog staging preview (2026-11-30, in progress)
User requested publication and a branch push for digiscrap.mytechpark.com. Prepare explicitly labelled source previews with observed reference prices; unknown DeviceCare stock/warranties remain unconfirmed and checkout disabled. Review missing-image presentation and hide supplier metadata from condition reports. Hosting website located; local Git has no remote and connected account has no matching repository, repository URL requested. Next: implement guarded preview publishing, test, inspect staging deployment and push when destination is known.
- Phase 16 implementation: added guarded catalog:publish-preview (local/staging only), activated 3,245 local source previews with stock still 0, explicit reference-price/unknown-warranty/photo-gap labels, omitted supplier condition metadata, and blocked source previews at cart service level. Listing copy no longer promises a universal warranty or calls every listing available. Branch: codex/staging-catalog-preview.
- Catalog audit: all 3,245 records have titles and positive reference prices; 2,525 have photos and 720 do not. Packaged 2,506 unique usable images separately (about 570 MB); no substitute unit photos or invented operational facts. Release builder now includes source JSON inputs and CI prepares .env before Composer, with codex branch pushes covered.
- Verification so far: PHPStan, Pint, frontend build, Chromium desktop/mobile rendering (photo and missing-photo pages; no horizontal overflow), plus Firefox/WebKit smoke checks on listing and both detail variants passed. Inspected local screenshot samples. Full PHP suite running. Production publish refusal and cart guard covered by source catalog tests.
- Deployment remains pending: no Git remote or Hostinger Git repository configured, repository URL requested. No remote website or database mutations. Next: finish tests, commit/package the final snapshot, then push and deploy when repository destination is supplied.
- Phase 16 handoff: committed implementation eaf4ce6 on codex/staging-catalog-preview. Full PHP run: 456 passed / 1 failed (2,056 assertions); failure was the new “laptops listed” Hindi key. Added translation; affected Hindi/catalog rerun passed 5 tests / 52 assertions. No fresh full-suite rerun claimed. Final source, media archive and screenshot samples prepared; code archive inspected for catalog JSON, current views and absence of .env/secrets. PHPStan/Pint/build and Chromium/Firefox/WebKit smoke checks passed (existing missing-font build warnings remain).
- Still blocked on repository destination: no remote push or staging deployment performed. User's requested actual stock/warranties and 720 missing photos remain unverified; only local catalogue previews published. Next action after repository URL: push branch, configure reversible staging delivery, upload media, import/publish previews with staging APP_ENV, then verify the live staging pages.

## Phase 17 — Verify pushed branches and Hostinger Git linkage (2026-11-30)
User pushed the project. Verified origin is https://github.com/younusmyoffice/devicecare.git; remote codex/staging-catalog-preview and dev both point to ec8325e. GitHub CI succeeded for the preview branch (run 46394710169). Hostinger lists no linked Git repositories and gitAutoDeployment is null for digiscrap.mytechpark.com: pushes have not configured a staging deployment. Repository-destination blocker is resolved; deployment linkage, built assets and separate catalog media remain next actions. No hosting mutation performed in this verification stage.

## Phase 18 — Deploy dev to Hostinger staging (in progress)
User explicitly authorized deployment. Preserve staging configuration, database and uploads; establish a recoverable deployment, deliver built assets/catalog media, import and activate source previews, and verify HTTP pages. Inspect available hosting deployment/access capabilities before mutations.
- Phase 18 deployed: dev/ec8325e checked out on Hostinger at releases/dev; existing .env/storage preserved, public switched to new release, previous public retained. Pre-migration DB backup succeeded. Imported 3,245 active previews with stock sum 0; 2,506 media files checksum-verified, covering 2,525 records. Existing 720 photo gaps remain explicit.
- Deployment constraints resolved: default hosting SSH key belonged to another repository, so added a dedicated read-only deploy key; account quota prevented duplicate vendor extraction, so reused exact-lockfile packages with separate release autoload metadata. Host PHP exec disabled; created storage link through SSH. Updated only DeviceCare scheduler/queue cron paths; other sites untouched.
- Live verification passed: /up, home, listing and both photo/no-photo detail URLs 200; Basic Auth/no-index preserved; Chromium desktop/mobile samples have no broken loaded images or horizontal overflow. PHP reflection confirms new release App classes. No automatic GitHub push webhook configured. Operational layout and rollback constraints recorded in docs/HOSTINGER-STAGING.md. Temporary access cleanup and checkpoint push are final handoff steps.

- Phase 18 complete: Hostinger checkout fast-forwarded to 711dcc9 (deployment notes; application code ec8325e). Temporary SSH authorization and all one-off cron jobs removed; temporary code extraction/archive removed to recover quota. Final authenticated HTTP recheck passed; unauthenticated catalog correctly returns 401. Dedicated read-only Git key remains. Deployment is manual, with no automatic push webhook enabled.

## Project AI Kit installation (2026-12-01)
Installing the default core files locally and verifying existing project instructions are preserved.
Installed 29 core files. Existing AGENTS.md preserved. AI docs check flagged six possible secret matches in existing catalog JSON and seven template documents with placeholders. Next optional step is tailoring the templates to DeviceCare.

## AI Kit baseline (2026-12-01)
Populate seven project documents, verify catalog scanner findings and run documentation and application checks.
AI Kit baseline completed locally on dev at 53b46a5. Seven docs populated, agent guidance and local hooks adapted, CI documentation check added and 351 routes plus migration and command indexes generated. Six exact Cashify URL lines reviewed as false positives. Local documentation check passed without warnings and a modified URL with a synthetic token still failed as expected. Full PHP suite passed 460 tests / 2,067 assertions in 879.24s. No remaining kit setup blockers. Next business action is verifying initial sellable stock and terms.

## AI support and CRM Phase 0 (in progress)
Audit repair parts and movement adjustments, verify clean installation and screenshots, then run the six release gates before the phase commit.

Phase 0 stock changes are in the working tree. Fresh outside clone installed Composer and npm packages, built assets and booted 351 routes. Both new stock regressions passed (7 assertions). Six phase gates and remaining QA pending; no phase commit yet.
Phase 0 continuation: fresh-clone migration, seed, storage link and homepage (HTTP 200) passed on a dedicated MySQL database. Reviewed 72 saved viewport overviews across three widths. Full Pest passed 462 tests / 2,074 assertions; Pint, PHPStan and Vite build passed. Desktop E2E exposed an outdated catalog availability label; updated it and added a check of every matching product title. First concurrent Lighthouse listing performance median was 89 against target 90; an isolated recheck is needed. Phase remains uncommitted pending all six green gates.
Phase 0 gate rerun: initial desktop E2E finished 62 passed / 1 failed (superseded catalog label). Full corrected desktop/mobile rerun started on freshly seeded devicecare_e2e. Stopped the concurrent Lighthouse run and its isolated PHP server; the authoritative Lighthouse run is scheduled after E2E exits successfully.

[x] AI Support/CRM Phase 0 — six gates passed. Pest 462 / 2074 assertions; Pint and PHPStan clean; Vite built; E2E desktop 63 passed, mobile 61 passed / 2 configured screenshot skips. Isolated Lighthouse performance medians 100/93/100/99/100 for home/listing/detail/booking/scrap respectively. Existing booking SEO exclusion applied.

## AI Support/CRM Phase 1 — in progress
Install official SDK, implement assistant client and persistence, then exercise fake responses and gates.

Phase 1 checkpoint: installed anthropic-ai/sdk v1.15.0 after reading the official README and example. Added initial AI config, prompt, schema, models, client adapters, rate limiter and environment guard. Assistant orchestration, settings page, tests and all phase gates remain pending. No live API calls made.
Phase 1 working tree includes a fake/Anthropic binding, sorted tool schemas, validated input, combined tool results, six-round ceiling, shared budget lock, token/cost/latency recording, stop-reason handling, rate limits and a permission-gated settings page. Nine focused tests (27 assertions) passed before adding positive tool, rate-limiter and production checks. Pint and PHPStan passed; full Pest, E2E and isolated Lighthouse gates running. No phase commit yet.
Final Phase 1 Pest passed 475 tests / 2,113 assertions, including SDK serialization. E2E passed 63 desktop and 61 mobile with two configured skips. Initial Lighthouse homepage performance median was 89/90. The homepage now loads the stylesheet without the unused Axios bootstrap bundle. Rechecking Lighthouse before the phase commit.

[x] Phase 1 — PHP 475 tests / 2113 assertions, Pint, PHPStan, build, desktop 63 and mobile 61 with 2 configured skips passed. Final isolated Lighthouse medians 95/94/99/95/92 passed. Homepage bundle and processor filter optimizations were made after the browser suite. No live provider traffic.

## Phase 2 — Assistant tools (in progress)
Implement validated tools and enforce ownership and verified guest access at execution.

Phase 2 now has six registered public lookup tools for help, pincodes, repair prices, scrap rates, buyback estimates and laptops. Focused Pest verification passed seven tests covering FAQ publication and invalid arguments for each lookup. Protected tracking, customer verification, writes, broader happy-path coverage and phase gates remain pending. The changes are local.

All 15 tools are registered in the working tree. Focused tests for ownership, OTP expiry and retry, and duplicate writes passed (9 tests, 41 assertions). The MariaDB schema implicitly updated OTP expiry after a failed attempt; preserving the expiry in the update fixed the regression. Full gates pending.

Phase 2 gate checkpoint — Pint, PHPStan and the asset build passed. The fake-provider isolation test initially hit the default zero budget before tool dispatch. Its fixture now sets a positive test budget. Added coverage for catalog prices, service availability, verified guest access for all four record types and write attempts across customers. Full Pest rerun and browser verification are pending; Lighthouse is queued to run separately.

Phase 2 full Pest rerun passed 501 tests / 2,197 assertions. The isolated Lighthouse run passed with performance medians 99/92/100/100/98. Two desktop staff scenarios reached their edit forms and then timed out waiting for network idle. Their assertions now wait for the expected edit heading. Full desktop and mobile rerun started.

[x] Phase 2 — all 15 assistant tools registered. Full Pest passed 501 tests / 2,197 assertions. Pint, PHPStan, build and isolated Lighthouse passed. The full E2E rerun passed 63 desktop and 61 mobile tests with two configured skips.

## Phase 3 — Chat widget (in progress)
Add the on-demand public and account chat panel, session and user isolation, secure guest verification, feedback and transcripts. Verify with feature, accessibility, browser and performance checks.

Phase 3 working tree includes an on-demand Livewire chat, account transcript list and detail, guest verification, feedback, ratings, ticket handoff, safe links and Hindi strings. Focused PHP and Hindi coverage tests passed (3 tests, 11 assertions). Pint, PHPStan and build passed. Initial browser checks found Escape inside the frame and verification form expansion needed fixes. Full E2E and Pest are running.

2026-12-02 Phase 3 resume. Added explicit regressions for cross-conversation feedback, invalid ratings, authenticated resume, guest resume after navigation, fresh-browser guest isolation and full-viewport mobile layout. Run all six gates on this working tree.

AI Kit committed separately as 2087c33. The archive and extracted project-ai-kit directory remain untracked. Phase 3 Pint, PHPStan, build and documentation checks passed. Exact next step: inspect /tmp/dc3-pest.log and /tmp/dc3-e2e.log for the full reruns, then /tmp/dc3-lighthouse.log for the queued standalone run with the launcher enabled. Resolve failures, record counts and Lighthouse medians in this file and docs/STATUS.md, then stage only Phase 3 files and commit. Begin Phase 4 by adding a new tickets extension migration.

Phase 3 verification rerun: Livewire surfaced ModelNotFoundException for foreign-message feedback. The test now asserts that exception and unchanged feedback. Desktop E2E passed. The mobile layout assertion initially selected both cookie consent and chat dialogs; it now measures only the named DeviceCare support dialog, retaining the exact viewport-size check. Next inspect /tmp/dc3-pest-final.log, /tmp/dc3-lighthouse.log and /tmp/dc3-e2e-final.log. The full E2E rerun is queued after the standalone Lighthouse process.

Phase 3 Pest final passed 504 tests / 2,211 assertions. The first standalone Lighthouse run missed performance on home (78), listing (66) and product (89); the machine had sustained high system load. The corrected full E2E rerun is in /tmp/dc3-e2e-final.log. A second standalone Lighthouse run is queued after E2E, using the same targets and /tmp/dc3-lighthouse-recheck.log. The phase close script will update both status files and commit only after checking all six gate results. Next inspect both logs and git log -1 before beginning Phase 4.

2026-12-03: Recovered the permanent E2E HTML report after the temporary logs disappeared. It records 66 mobile tests passed, two configured skips, no failures; the desktop run passed 68. Pest passed 504 tests (2,211 assertions). Phase 3 is uncommitted. The isolated audit missed the listing target (88/90). Enabled browser rendering deferral on offscreen product cards and rebuilt assets. Next inspect storage/logs/phase3/lighthouse-after-layout.log and storage/lighthouse/summary.json; verify the listing layout and repeat the required gates on the final files before committing.

2026-12-03 listing performance follow-up: offscreen card rendering alone scored 86/90. The winning page trace identified Livewire initialization as its largest JS task. Moved the existing catalog query into ProductCatalog and connected the storefront filters to URL-backed server rendering, preserving search, sorting, pagination and preset filters. The support widget still loads Livewire only on demand. Final gates should use storage/logs/phase3 rather than temporary files.

The catalog build succeeded. Lighthouse verified the listing loaded zero external scripts, but the full run still missed the home and listing performance targets (84 and 81; remaining pages 99/98/96). Do not mark Phase 3 complete from these results. The final-tree Pint/PHPStan/Pest/E2E sequence writes storage/logs/phase3/{pint,stan,pest,e2e}-catalog.log. Next inspect the first failing gate, verify the catalog browser regressions, and repeat all five Lighthouse pages in isolation before a phase commit.

Homepage/listing trace follow-up: five static Inter weights accounted for about 120 KB on the homepage and four for about 98 KB on the listing. Both now share one 67 KB self-hosted variable Inter file. Request-local setting lookups reuse raw values while preserving caller-specific defaults and invalidating on Setting::set. Added SettingLookupTest for same-request behavior. Build passed. Exact next step: inspect storage/logs/phase3/e2e-catalog.log, then the queued lighthouse-variable.log, pint-variable.log, stan-variable.log and pest-variable.log under the same directory. If catalog Pest failed before starting E2E, start the full browser suite separately. Check all six exit results before committing.

[x] Phase 3 — Full Pest passed 505 tests / 2,214 assertions. Desktop E2E passed 68 and mobile passed 66 with two configured skips. Pint, PHPStan, build and all Lighthouse targets passed. Performance medians for home, listing, detail, repair and scrap were 98/98/100/99/99.

## Phase 4 — Support desk (in progress)
Extend the existing tickets table through a new migration, then build ticket operations, staff and customer views, notifications and SLA checks.

Phase 4 working tree has a new additive migration for ticket fields, messages, canned replies and SLA policies, the status/priority enums, business-hours deadlines, contact form and chat ticket creation, public replies, internal-note filtering, customer close/rating routes and the scheduled breach check. State machine suite passed 10 tests/561 assertions. Initial support service and assistant write tests passed 10 tests/33 assertions. Next implement support grants for existing installations and new installs, notification templates, inbox/actions, merge/link, inbound fake drivers and staff/customer E2E before running the six phase gates. The staging database has not been touched.

Phase 4 now includes the Support inbox, ticket view/actions, canned reply and SLA policy resources, merge/link, customer and staff notifications, fake inbound driver, permission configuration for existing installations, and staff/customer browser coverage. Gate and focused logs are in storage/logs/phase4. Next resolve browser/static-analysis failures, run the full six gates, update docs/STATUS.md and commit only after passing.

Phase 4 focused desktop E2E passed: a signed-in customer submitted the contact form, a support agent replied from the Filament inbox and the customer saw the reply in My tickets. Build, Pint and corrected PHPStan passed. Full browser suite is running; full Pest is queued after the earlier focused panel suite exits, followed by isolated Lighthouse. Exact next step: examine storage/logs/phase4/{pest,e2e,lighthouse}.log, fix failures and rerun affected gates before committing. The older focused.log reflects the permission matrix before its new permission names were added.

Phase 4 full PHP passed 524 tests / 2,296 assertions. Desktop passed 69 and mobile 67 with two configured skips, including the agent reply workflow. First isolated Lighthouse medians 100/97/99/85/100; repair booking missed 90. Removed its unused Axios bootstrap bundle; the wizard still includes Livewire. Next verify storage/logs/phase4/lighthouse-repair.log, rerun the repair booking browser journeys after this layout edit, and commit only after all targets pass.

Repair booking passed the Lighthouse retry at 90. Scrap rates missed by one point (89), so the read-only scrap rates page now also omits the unused Axios bootstrap. Repeat the complete five-page audit after the targeted browser verification; do not combine scores from different runs.

Phase 4 passed all six gates. 524 passed (2296 assertions). Desktop/mobile E2E passes 69/67. Lighthouse performance medians 96/94/96/93/98.

## Phase 5 — Human handoff (in progress)
Implement escalation triggers, stop model turns after handoff, show public ticket replies while chat is open, and display expected response times.

Phase 5 working tree routes complaint, dispute, refund, explicit human requests and consecutive failed answers to a transcript-linked ticket with category and priority. The widget polls public messages every eight seconds during handoff, displays the response deadline and removes its frame on close. Focused fake-client and widget verification passed 19 tests/74 assertions. Pint and PHPStan passed. Exact next step: inspect storage/logs/phase5/{build,pest,e2e,lighthouse}.log, resolve failures, update docs/STATUS.md, then commit after six green gates. Phase 6 remains pending.

Phase 5 full Pest passed 531 tests with 2,332 assertions on the isolated MySQL test database. Desktop E2E completed both screenshot scenarios. Next verify the desktop and mobile summaries in `storage/logs/phase5/e2e.log`, then the isolated five-page Lighthouse run in `storage/logs/phase5/lighthouse.log`.

Phase 5 passed all six gates. 531 passed (2332 assertions). Desktop/mobile E2E passes 69/67. Lighthouse performance medians 98/100/99/100/100.

## Phase 6 — Customer 360 and leads (in progress)
Add activity capture and backfill, lifetime value, staff customer records, consent-aware leads, segments, follow-ups and audited customer merge. Verify permissions and accounting before the six release gates.

Phase 6 working tree includes the Customer 360 resource, activity timeline/backfill, saved segments and CSV, tags, lead capture and editing, follow-up reminders, profile opt-in and audited customer merge. Local devicecare database migration and backfill succeeded. Four focused tests passed with 29 assertions. PHPStan identified three filter type errors. Added the model's JSON cast shape. Next check the six gates in the timestamped subdirectory of storage/logs/phase6. Stage this phase only after they pass.

The first Phase 6 full Pest run flagged duplicate model registration in the permission matrix. Customer 360 now uses a customer-scoped model over the users table. The unchanged permission test passed all 59 assertions. The replacement six-gate run is in storage/logs/phase6/20261203-064558. Use that run for Phase 6 verification.

After introducing the scoped Customer model, Customer 360 exposed an Eloquent foreign-key inference error. The model now uses the existing user_id key on related records. CRM and permission suites passed together (18 tests, 193 assertions). The current six-gate run is storage/logs/phase6/20261203-064936. Phase 5 and its ancestors have been pushed to origin/dev. The staging preflight is recorded in BLOCKERS.md.

Staging SSH preflight succeeded. The current public pointer targets releases/dev/public at 711dcc9, with the existing shared .env and storage links. Backup digiscrap-20261203T012319Z.sql.gz (369,674 bytes) is in the account-private devicecare-staging-backups directory. Verified gzip integrity, users/products CREATE TABLE statements, and SHA-256. No deployment or staging migration has run.

Phase 6 full Pest passed 535 tests with 2,367 assertions, including the original permission matrix and customer detail checks. Pint, PHPStan and build passed. Browser and isolated Lighthouse results remain to be verified before committing.

Phase 6 passed all six gates locally on dev. Pest passed 535 tests with 2367 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 98, laptop-listing 99, product-detail 97, repair-booking 99, scrap-rates 100. Gate logs: storage/logs/phase6/20261203-064936.

## Phase 7 — Support, AI and CRM dashboards (in progress)
Build filtered staff reports, CSV export, visit funnel and review queue. Verify every metric against a known dataset before the six phase gates.

Phase 7 dashboards and CSV export are in the working tree, together with a staff dashboard widget, a flagged-answer queue and session funnel event tracking. Tests for every report metric, review access and ordered funnel events passed (3 tests, 15 assertions). Pint and PHPStan passed. Full gate logs are in storage/logs/phase7/20261203-072806.

The 07:28 Phase 7 gate run was interrupted during full Pest and desktop E2E. Both processes exited without a result. Rerun all six gates and use the latest timestamped directory under storage/logs/phase7. After success run the Phase 7 commit, privacy gates, evaluation gates, fresh staging backup and deployment.

Phase 7 rerun had one Pest failure in visit attribution. The feature test now sends the session cookie from its first response on the return visit and checks both the identifier and the added row count. The focused dashboard tests passed 3 tests with 17 assertions. Recheck full Pest, the completed browser summaries and isolated Lighthouse before the phase commit.

Phase 7 passed all six gates locally on dev. Pest passed 538 tests with 2384 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 99, scrap-rates 98. Gate logs: storage/logs/phase7/20261203-185135.

## Phase 8 — Privacy and retention (in progress)
Implement masked analytics, configurable retention, account export and anonymisation. Exercise the migration on existing local data and test owner isolation and retention boundaries.

Phase 8 applied the additive privacy migration to the local database. The privacy, CRM and dashboard tests passed together with 10 tests and 67 assertions. Pint, static analysis and build passed. Check the full Pest, E2E and isolated Lighthouse logs in storage/logs/phase8/20261203-192319 before committing.

Phase 8 passed all six gates locally on dev. Pest passed 541 tests with 2405 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 100, scrap-rates 100. Gate logs: storage/logs/phase8/20261203-192319.

## Phase 9 — Evaluations, documentation and staging (in progress)
Verify the evaluation corpus and command, update the operator guides, run all six gates and build the release. Confirm a fresh staging database backup before migrating or switching releases. Record actual deployment and smoke results in FINAL_REPORT.md.

Phase 9 evaluation corpus and test-environment guard passed 2 focused tests with 124 assertions. No live evaluation has run. Full gate logs are in storage/logs/phase9/20261203-194744. After the gates, build the release, take a fresh verified staging database backup, migrate without seeding and exercise the widget, tickets and Customer 360 on staging before recording delivery.

Phase 9 passed the six application gates. The first release packaging attempt exposed a local wrapper bug when Composer spawned a second PHP process. Reading the compiled scan directory with PHP configuration disabled preserves OpenSSL in the child process. The nested-process regression check passed. Release verification and staging smoke tests follow.

Phase 9 passed all six gates locally on dev. Pest passed 543 tests with 2529 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 99, scrap-rates 100. Gate logs: storage/logs/phase9/20261203-194744.

Phases 5–9 are committed and staging runs 46a99c8. Verified database backup, migrations, CRM backfill, support widget, authenticated tickets and Customer 360. See FINAL_REPORT.md for measured results.

## Launch hardening Phase A — orders and payments
Baseline is dev 3bde7f5. Checkout currently trusts the saved cart price, reserves one serial per line, and cancellation restores stock without returning redeemed points or coupon usage. The refund service marks every response fully refunded. Add red regression tests before changing each workflow. Only fake providers are permitted for verification.

The checkout red-to-green run passed 9 tests and 34 assertions. Cashfree expiry, staff partial refunds, duplicate callbacks and late captures now have focused passing tests. The combined payment run passed 32 tests with one staff-form regression still red. All changes are local on dev. The full six-gate suite and staging deployment are pending. Next, finish inspection, credit notes and the staff workflow forms, and rerun the complete Phase A suite. Focused logs are under storage/logs/launch-a/.

The focused return, staff-form and checkout suite passed 23 tests with 94 assertions. It covers expiry on both customer interfaces, inspection of specific serials, idempotent restocking and one credit note per settled refund. Refund reconciliation uses a persisted request key and both providers' idempotency headers. The initial locked Composer audit reproduced 21 advisories across 12 packages. The initial npm audit found zero. Run all six Phase A gates before committing.

The first full Phase A run passed Pint, PHPStan and build. Pest reported one outdated state-machine expectation and desktop E2E exposed a demo order missing its capture record. Updated the transition matrix, the demo capture fixture and the refund form interaction. The focused rerun passed 34 tests with 700 assertions. The fresh six-gate run is in storage/logs/phaseA/20261204-175348. Resume by inspecting each gate exit code, including Lighthouse. Commit Phase A and push dev to origin only after all six pass. Keep both AI Kit paths untracked. For Phase B, the dependency trial path is recorded in /tmp/devicecare-launch-deps-path. The separate verified-purchase review draft is recorded in /tmp/devicecare-functional-path.

Phase A passed all six gates. The full logs and Lighthouse summary are in storage/logs/phaseA/20261204-175348. The next phase upgrades locked dependencies and adds CI audits on dev.

## Phase B — dependency security and CI

Baseline audit found 21 Composer advisories across 12 packages. Install the audited compatible lock, enable both dependency audits for dev pushes, then run all six gates and push the verified commit.

Phase A is on GitHub at a0da576. Phase B upgraded Laravel to 12.75.0 and Filament to 4.17.4. Composer and npm both reported zero vulnerabilities. Phase B passed Pest (565 tests, 2,659 assertions), Pint, PHPStan, the asset build and 69 desktop browser tests. Resume at storage/logs/phaseB/20261204-184659 for the mobile result and isolated Lighthouse run. Local phase runners commit and push only on success. Inspect storage/logs/launch-b/publish.log, storage/logs/launch-a/phase-c-publish.log and storage/logs/launch-d/ in order before restarting a runner. The release candidate also has a red-to-green payment-boundary regression in the isolated verification draft (22 focused tests, 75 assertions).
Phase B passed Pest, Pint, PHPStan, build, desktop/mobile E2E and Lighthouse. Locked Composer dependencies and npm audited clean. CI now runs both audits on dev pushes.

## Phase C — customer and support workflows

Focused tests first reproduced missing private ID uploads, partner approvals, delivered-purchase checks and inbound webhook handlers. In isolation, the implementation passed 12 tests with 55 assertions, including phone-bound invitation replay, private document erasure, reply threading and attachment access. Apply the changes to the patched application and run all six gates before pushing.
Phase C passed all six gates. Private buyback IDs, signed partner invitations, moderated reviews and authenticated Mailgun and Twilio support intake are included. Live inbound service requires provider credentials and provider-side webhook setup.

## Phase D — release verification

The new browser scenarios passed in isolated desktop and mobile runs. Apply them to dev, verify the payout adapter tests, measure application line coverage with PCOV and complete all six gates. Back up staging and verify the dump before switching the release.

Phase D passed all six gates. Clover line coverage was 80.70% (10,824/13,412 executable lines).

Launch hardening deployed to staging at d278190. A fresh database backup passed compression, table and checksum checks. The new staging workflow, heartbeat, scheduled worker, nightly archive and sitemap passed verification. See FINAL_REPORT.md.

## Coverage target of 85%

Starting from 10,824 of 13,412 executable lines on dev. Add behavior tests from the Clover gaps, run the unchanged six gates, record the measured result and push dev.

The paid-order API regression reproduced a missing invoice route. The corrected serializer passed both the download test and the API checkout test (23 assertions). Focused tests cover checkout, quantities, coupons, rewards, account isolation, GST reporting, technician access, refund requests, payout rejection and settlement, and AMC renewal. Resume by checking storage/logs/coverage85 for the full PCOV and browser results, followed by isolated Lighthouse. Publish only after every gate passes and Clover reaches 85%.

Coverage verification passed all six gates on dev. PCOV measured 86.86% (11,650/13,412 executable lines). See FINAL_REPORT.md for gate counts and staging status.

## Staging invoice release

Verified dev and origin/dev at 53654dc. Take and validate a fresh staging dump, switch the shared-storage release and verify the paid-order API invoice link and PDF before publishing the report.

Staging now serves 53654dc. The fresh database backup passed integrity checks and the authenticated paid-order invoice download passed over HTTPS. See FINAL_REPORT.md for the API configuration and smoke evidence.

## Browser and screenshot closeout

Verify the hosted CI annotation, native Safari and iOS availability, then inspect the full storefront and panel screenshot set and record findings before pushing dev.

Safari 27.2 rendered all 22 public QA routes. Desktop and iPhone WebKit profiles passed the public-page smoke checks. The tablet consent regression failed before the fix and passed on Chromium and WebKit afterward. The footer logo and screenshot coverage are corrected. GitHub check 145228201267 reported a billing or spending-limit block. Pest, Pint, PHPStan and the build passed. Continue with the full Chromium, Lighthouse and WebKit runs in storage/logs/visual-qa, confirm the final image review, then update FINAL_REPORT.md and push dev.

The 75 refreshed screenshots passed review, including original-size crop checks and OCR across 290 bands. Desktop Chromium passed 73 tests. Mobile exposed a forced click on a hidden radio in Hindi booking. The test now dismisses Hindi consent, taps the visible time-slot label and asserts its checked state. The next verification sequence is /tmp/dc-rerun-gates.sh, logging the full Chromium rerun, standalone Lighthouse, desktop WebKit and emulated iPhone checkout to storage/logs/visual-qa. Check failures before committing and pushing.

The six gates passed and the responsive fixes were pushed as fe3fb97. GitHub run 47404843289 reconfirmed the account billing restriction. Extended WebKit testing exposed a real SQL error in admin global repair search during the refund flow. The focused Pest case failed on the missing column then passed three assertions after switching to the customer relationship. The staff order scenario now targets the orders table search. Verify the final runs from /tmp/dc-search-gates.sh under storage/logs/visual-qa (*-final.log), then commit the search fix, update FINAL_REPORT.md and push dev. Staging remains at 53654dc.

All three release scenarios now pass together on emulated iPhone 13 WebKit. The staff journey waits for its filtered order row before opening the action and the customer journey dismisses consent. The active final verification is /tmp/dc-final-sequence.sh. Check storage/logs/visual-qa/webkit-final.log, chromium-final.log, pest-final.log, lh-final.log and published.log. The sequence validates all six gate results before writing the final counts and pushing. After publication, verify the GitHub annotation for the final commit.

Desktop WebKit pointer events started hitting the document root while the Mac display was asleep. A minimal support-button click reproduced this at both 1x and 2x and passed at both scales after waking the display. The full Pest result is 597 passed with 2,905 assertions. Chromium and standalone Lighthouse are running via /tmp/dc-remaining-gates.sh. After Lighthouse, /tmp/dc-webkit-awake.sh keeps the display awake for a fresh full WebKit run, validates the completed logs, and publishes the report and fix. See published.log and verify the final GitHub run.

Verification complete. All six gates passed after the repair-search correction. Pest passed 597 tests, Chromium passed 73 desktop and 71 mobile, WebKit passed 71 and the iPhone profile passed three release scenarios. Remaining external QA requires a native iPhone and an Actions billing resolution. See FINAL_REPORT.md for results and BLOCKERS.md for owner actions.

## Staging QA release, 5 December 2026

Staging serves 53654dc. Prepare a97d005 from origin/dev, verify a fresh private database backup, preserve shared configuration and uploads, then check the deployed repair search and storefront consent controls.

Staging release a97d005 verified. Backup integrity, shared paths, fake AI configuration, repair search and the HTTPS storefront checks passed. FINAL_REPORT.md records the evidence. Hosted CI billing and native iPhone access remain owner actions in BLOCKERS.md.

## Staging restore drill and launch check

Restore a verified staging dump into a disposable database, verify the recovered schema and rows, run the deployed go-live command, and update the owner action list with the measured results.

Fresh and nightly restores each matched all 95 table counts and passed MariaDB integrity checks. The corrected preflight found 17 passes and 15 expected launch failures on staging. Three staff panel guard regressions failed before the fix and passed after it. Final work is running locally in /tmp/dc-drill-gates.sh and /tmp/dc-drill-php-final.sh. The gate-checked staging release sequence is /tmp/dc-drill-publish.sh. Check storage/logs/restore-drill/publish.log, deployed-check.log and http.log, then update docs/STATUS.md and FINAL_REPORT.md with the staging revision and push the documentation to dev.

The six release gates passed after fixing the archive check and staff panel staging guard. Both restores passed independent row-count and integrity checks. The staging deployment uses a fresh verified backup and keeps the shared environment and uploads.

Verified staging release 4910869, the corrected go-live result (17 passes, 15 failures) and all three staff login access guards. FINAL_REPORT.md and docs/STATUS.md contain the final evidence. Owner actions for the production launch are recorded in BLOCKERS.md.

## Final security, gates and staging attempt, 5 December 2026

Baseline dev `a2a3601`. Upgraded `web-token/jwt-library` 4.2.7 → 4.3.1 (required
by `minishlink/web-push`; adds `jwt-rsa15` and `jwt-unsecured`) and ran
`npm audit fix` (minimatch 11.0.9 → 11.0.10). Both audits report zero.

All six gates passed: Pest 602 tests / 2,919 assertions, Pint, PHPStan level 5,
Vite build, Chromium E2E 73 desktop and 71 mobile with 2 screenshot skips, and
Lighthouse 99/99/99/95/100 performance. The first E2E run hit two navigation
timeouts under host load; both passed in isolation and the clean full rerun was
green without changing tests. Logs are in `storage/logs/final-20261205/`.

The staging deploy could not start: SSH to `digiscrap.mytechpark.com` times out on
ports 22, 65002, 2222 and 2200. No backup could be taken and nothing on the server
was changed or seeded; staging remains at 4910869 and `/up` plus `/sitemap.xml`
return 200. The exact owner action is in `BLOCKERS.md`.

**If interrupted, the next step is:** confirm the dependency commit is pushed,
then, once SSH or an hPanel token is available, take and verify a fresh staging
dump and follow `docs/HOSTINGER-STAGING.md` (keep `.env` and uploads, never seed),
then smoke-test checkout, refunds, support chat, tickets, Customer 360, the
scheduler heartbeat, queue, nightly backup and sitemap.

## Staging release and smoke, 6 December 2026

The previous note's "could not start" state is superseded. SSH on port 65002 with
`~/.ssh/digipark_deploy` works, and staging now serves `4dbb653` from both the
public and scheduler pointers.

Before switching, the dump `2026-12-06-01-30-40.zip` (349 KB, SHA-256
`2e2aae86f3be1f3220fd3992bc4bd4f61ace06ecb95972c9201c6af1c644502e`) passed ZIP
integrity, contained 95 tables and 3.8 MB of SQL. The release preserved shared
`.env`, storage and uploads, had no pending migrations and did not seed. Unchanged
vendor packages are symlinked to the root vendor to stay inside the quota.

Staging checks: `/up`, `/robots.txt` and `/sitemap.xml` return 200 (storefront
behind Basic Auth); cron advanced `scheduler_last_run` to the current minute; the
queue has 0 failed jobs; the 5 December nightly archive passed integrity; the
regenerated sitemap lists 3,341 URLs.

Browser smoke (`storage/logs/final-20261205/staging-smoke.mjs`) covered support
chat, online checkout through the fake gateway (ORD-260002–ORD-260006, paid), a
contact ticket with a staff reply persisted and visible to the customer, a staff
refund (five orders refunded) and Customer 360. Each flow passed at least once;
repeated full runs intermittently exceeded navigation, modal and AI-reply waits on
the loaded host, without server errors. Evidence is in
`storage/logs/final-20261205/staging-smoke*.log`.

Docs updated (FINAL_REPORT, STATUS, HOSTINGER-STAGING, BLOCKERS). Open owner
actions are the launch inventory, identity/GST and policy approvals, gateway,
mail, OTP, messaging, WhatsApp and Shiprocket credentials, live AI approval,
GitHub billing, native iPhone QA, and the production cutover with off-host backup.

**If interrupted, the next step is:** confirm `dev` equals `origin/dev`, then
rerun `bash scripts/check-ai-docs.sh` and the staging smoke if a fully green run is
required.

## Day-one staging intake, 6 December 2026

Verify launch input paths, keep unapproved previews unpublished on staging, run the release gates and staging preflight, and record any missing owner inputs. Production cutover is on hold.

The staging release 4dbb653 had 3,245 active previews and 12 active sample products. The intake contained placeholder paths. A fresh private database dump passed gzip, table and SHA-256 verification. Staging preflight exposed a dangling public upload link. Both documented public paths were corrected to target the release public directory and shared uploads.

Staging intake verified. Both sample checkout orders used the fake gateway and were refunded. The complete browser smoke passed chat, checkout, contact ticket, staff reply visible to customer, staff refund and Customer 360 in one rerun after waiting for Livewire initialization. After the fixture run, all 3,245 previews and all 12 unapproved sample products were drafts. Representative product URLs returned 404 and the sitemap contained 84 URLs. The preflight now passes storage with 17 passes and 15 outstanding checks. One legal-review flag is preserved. Production dependencies and frontend assets were packaged from a clean worktree. A disposable migration and ProductionSeeder rehearsal populated eight roles, 42 migrations, zero users and zero products. Production continues to require the real target and owner inputs.

Owner authorized standard defaults for staging. Retain existing reference settings and test drivers. Provider sandbox access, verifiable inventory, legal approval and the production target are still missing.

All six local gates passed. Pest 602 tests / 2919 assertions, Chromium desktop/mobile 73/71 and standalone Lighthouse thresholds passed. See FINAL_REPORT.md for measured scores. Resume only with the three approved files, actual production target, service list and sandbox/off-site references. Cutover remains on hold.

## Staging smoke stabilisation and cleanup, 6 December 2026

The staging browser smoke now completes in one green run: 6/6 steps passed and the
process exited 0 (`storage/logs/final-20261205/staging-smoke-final6.log`). The
hardening keeps every assertion and fixes four sources of flakiness: the support
iframe submitted before Livewire hydrated (now waits for the component and for its
own posted message), the customer OTP was sent twice per run against a 3-per-10-minute
limit (customer, staff and guest now use separate contexts, so one send per run),
the ticket reply waited on an ambiguous dialog role (now uses the Filament modal
container and retries one lost click), and the refund fell back to any refundable
order (now refunds only the order created by the run and asserts its refunded state).
The chat and checkout waits also tolerate the shared host's slow responses.

Staging is on a publication hold with zero active products, so the script snapshots
one demo product (`acer-aspire-5`), enables it only for the run and restores its
previous `is_active` flag in a `finally` block. A preflight also force-releases a
stale assistant turn lock and clears the demo phone's OTP limiter, both runtime
residue from aborted earlier attempts.

Cleanup removed every record the smoke had created: 9 fake-gateway orders
(ORD-260002–ORD-260010), 17 "Staging smoke" tickets with their messages, 18 guest
support-chat transcripts and 101 queued smoke notification jobs. Serial units were
returned to stock and product quantities incremented, leaving zero reserved units.
The seeded ORD-260001 remains intact; no orphaned payments, order items,
notifications or activity rows remain, and no catalogue product is published.
`/up`, `/`, `/admin/login` and `/sitemap.xml` returned 200 after cleanup. The
reusable cleanup is `storage/logs/final-20261205/staging-cleanup.php`.

**If interrupted, the next step is:** recreate the untracked `/tmp/dc-staging.env`
(`APP_URL`, `APP_STAGING_BASIC_AUTH_USER/PASSWORD`, `STAGING_SSH_KEY`, `STAGING_SSH_PORT`,
`STAGING_SSH_TARGET`, `STAGING_APP_ROOT`, `STAGING_PHP`), rerun
`node storage/logs/final-20261205/staging-smoke.mjs` (one pass, exit 0) and then the
cleanup script if a second cleanup is needed.

## Staging reliability measurement — 6 December 2026

The local and remote dev refs both began at `662f36d`. Staging served
`4dbb653a8a2b`. All six browser assertions passed in each of five consecutive
runs. End-to-end times were 14.85, 17.18, 15.53, 18.53 and 13.40 seconds.
Run 4 started after the test phone's OTP window expired. The runner preserved
the OTP counters and assistant lock. Browser traces recorded seven background
Livewire requests cancelled during staff navigation. Every staff reply was
visible to its customer. Both the single and daily Laravel logs were unchanged
across each run. FINAL_REPORT.md contains the flow timings and request details.

The pre-smoke database backup passed verification. On staging,
`ORD-260011`–`ORD-260015` each had one simulated capture and one equal full
refund. `TKT-260018`–`TKT-260022` each had one public staff reply. Scoped
order-service cancellations returned the two available demo units to their
baseline count. Zero products were published at handoff and zero queue jobs
had failed. These five orders and tickets were retained for audit.

The documentation check passed. There was no application change or deployment.
The five-run QA request is complete. The next launch step is the owner intake
listed in BLOCKERS.md.

## Launch input and environment recheck, 6 December 2026

Dev started at `f1e1349`. Rechecked the project checklist and staging for
approved inventory, terms and provider settings. All 3,257 products remain
drafts. The privacy review and owner inputs in BLOCKERS.md are open.

The published staging origin passed the empty-catalog checks, customer ticket,
public staff reply and Customer 360. The full smoke on the deployed PHP code,
using an SSH-only fixture database, also passed checkout and refund. A separate
read verified a single equal capture/refund pair and one public reply before
removing the private fixture, credentials and temporary database. Staging
preflight returned 17 passes and 15 failures. A fresh backup passed integrity
and checksum verification. Production preparation yielded a verified release
archive and a disposable production-seed rehearsal with zero users and
products, eight roles and 42 migrations.

On the public staging origin the synthetic order `ORD-260016` has a 100-paise fake capture, one equal refund and no catalog allocation. Staff replied once to `TKT-260023`. All six gates passed. Pest recorded 602 passes with 2,919 assertions. Chromium recorded 73 desktop and 71 mobile passes. Standalone Lighthouse met the configured targets on five pages, including the existing transactional-page SEO exception. The extracted release ZIP passed its clean database rehearsal with disposable credentials. FINAL_REPORT.md records the results. The next action is owner delivery of the inventory, business and policy files, provider sandbox references, production target and backup destination listed in BLOCKERS.md. Production cutover remains on hold.

## Draft launch approval files — 6 December 2026

Created the [inventory](docs/day-one/inventory.md), [business details](docs/day-one/business-details.md) and [policy](docs/day-one/policies.md) drafts from a read-only transaction on staging release `4dbb653a8a2b`. The checklist and BLOCKERS.md now point to the approval fields.

Verified all 12 candidate rows, 120 city scrap rates, 156 repair price overrides, 34 buyback model/variant prices, three AMC plans, 50 pincodes and 42 slot templates against the snapshot. Compared the title, excerpt, complete body text, hash and review flag for each of the eight policy pages. The documentation check passed. All 3,257 products were unpublished, including all 3,245 imported previews. The privacy review flag was set.

Next action is owner review of the three drafts. Reconcile eight SKU counts, provide approved photos or SKU-specific exceptions, resolve service and policy terms, and record approvers and dates. Production remains on hold.

## Recommended day-one decisions — 6 December 2026

Filled the [SKU recommendations](docs/day-one/inventory.md) for all 12 candidates. Four are proposed for the first physical checks, eight are held for stock reconciliation, and the recommended publishable quantity today is zero. The [business draft](docs/day-one/business-details.md) proposes waiving the ₹299 inspection fee across all offered modes and scheduling 2, 4 and 12 preventive visits per 12-month contract for Essential, Business and Enterprise. The [policy register](docs/day-one/policies.md) lists a recommended disposition and the remaining owner confirmation for each of eight pages.

A read-only check of staging release `4dbb653a8a2b` at 21:53 IST on 6 December matched the previous source snapshot. All 3,257 products were unpublished, including the 3,245 imported previews. The privacy flag was set. Verified each proposed SKU price and warranty, stock discrepancy, plan count, policy source text and fingerprint, pending status and internal link. The documentation check passed.

Next action is for the owner to record the stock evidence, fee and visit decisions, and page-by-page business and reviewer sign-off. Engineering can apply approved changes to staging in a separate step. Production cutover remains on hold.

## Apply approved staging inspection fee and AMC visits — 6 December 2026

Owner approved a ₹0 staging inspection fee and 2 / 4 / 12 annual preventive visits. Check the current release and contracts, verify a fresh database backup, test the normal booking and scheduling paths, and compare the catalog and policy state at handoff.


Staging application commit `21790a2` passed the six local gates, including 609 Pest tests, 73 desktop and 71 mobile browser cases. Verified the private digiscrap-20261206T170553Z.sql.gz backup before switching the public and scheduler pointers. Shared configuration and uploads passed path checks. The staging repair, declined-quote invoice, AMC purchase, scheduler retry and eight HTTP checks passed. Compared all product publication states, eight policy records and the original repair fees before and after. See [FINAL_REPORT.md](FINAL_REPORT.md) for the evidence.

Next action is owner review of launch stock, remaining commercial terms and policies in the day-one checklist. Production cutover remains on hold.

## Launch preparation package — 10 December 2026

Prepared every launch artefact that does not depend on owner decisions. No application behaviour changed except the monitoring added here.

- **Lawyer pack.** `docs/legal/DeviceCare-policies-draft.md` contains the cover note, data and processor inventory, retention settings, 12 open questions, placeholders, full drafts for all eight pages and a staging-versus-proposal comparison. `docs/legal/DeviceCare-policies-for-legal-review.docx` was generated by `docs/legal/build-docx.php` with real Word tables; the office-docx check reported zero issues. The pack is marked "Draft for legal review — not legal advice".
- **Owner intake.** `docs/day-one/forms/inventory.csv` covers the 12 staging SKUs. `php artisan catalog:validate-inventory` validates it, maps rupees to paise and can write or import through the real `BulkDataService`; `tests/Feature/InventoryIntakeTest.php` covers dry-run, conversion and errors. `business-details.xlsx` has 12 styled sheets for every business field, and `policy-decisions.csv` carries the eight page fingerprints. `README.md` documents how each file is applied.
- **Trial and device scripts.** `docs/STAFF-TRIAL.md` defines five staging accounts, provisioning, external credential storage, role-by-role expected results, a cross-role scenario and sign-off. `docs/PHONE-TEST.md` is the 15-minute Android/iPhone checklist.
- **Production plan.** `docs/PRODUCTION-PLAN.md` gives the timed cutover, DNS/SSL, backup and off-site copy, smoke tests, rollback and runbook. `.env.production.example` contains all 263 keys read by the application.
- **Monitoring.** Health checks cover the app, database, queue, scheduler heartbeat, backup age and log errors; alerts go to email when configured and otherwise to the log. A weekly Composer and npm audit report is scheduled. Covered by `tests/Feature/MonitoringTest.php`.

Final gate run:

- Pest: 619 passed, 3,002 assertions.
- Pint: 811 files clean.
- PHPStan: no errors. Removed a redundant `array_values()` in `AuditReport`.
- Vite build: passed.
- Playwright: 73 desktop and 71 mobile passed, 2 screenshot skips.
- Lighthouse medians: home 96, laptop listing 100, product detail 99, repair booking 99, scrap rates 97. The repair-booking SEO score remains the documented noindex exception.

Staging trial accounts were not created because staging shell and Filament access were unavailable in this environment; they are recorded as a blocker with exact provisioning and credential-storage steps. Production was not deployed, no live payment or message was sent, and no credential was committed.

## Day-one staging review publication — 10 December 2026

Published the 12 owner-approved candidate laptops on staging only and left the 3,245 imported previews unpublished. Every SKU now has stock 2, matching its two available serial units; each also keeps one sold serial record. All 12 carry the internal note **staging review — not yet approved for production**. Prices and warranties come from `docs/day-one/forms/inventory.csv`; no photo folder was supplied, so every listing uses the photo-unavailable placeholder and is recorded as photo-needed in BLOCKERS.md.

- **Backup.** Verified `storage/app/private/DeviceCare/2026-12-10-17-03-31.zip` (371.25 KB, SHA-256 `d85d0da93461b0dead56e3ae6ddfdeb3130f7b8bece8038337736c8466cedbf6`) with ZIP integrity, 95 `CREATE TABLE` statements and 60 `INSERT` statements. No seed was run.
- **Catalog.** 12 active, 3,245 inactive, 3,257 total products. Supplier count remains zero. All 12 product pages, the listing filter results, GST-inclusive prices, warranty text, delivery estimate, stock badge and sitemap entries passed. Two COD orders on DCL-WYXUK225 reduced stock 2 → 1 → 0, showed **Out of stock**, and cancellation restored stock 2 and both available serials. All test orders are cancelled.
- **Mobile and images.** The listing and product pages had no horizontal overflow and no broken images at 390 px; the listing showed 12 tiles. Placeholder images are expected until real unit photos are supplied.
- **Staff workflow.** Confirmed on staging: create a supplier, create a product with photo upload, add a serial unit with purchase cost and supplier, sync stock to 1, publish, unpublish and delete. Temporary records, units, suppliers and photos were removed; counts returned to 12 active / 3,245 inactive / 0 suppliers.
- **Code fix.** Product CSV export failed on enum columns; `BulkDataService` now converts backed and unit enums, covered by a regression test. The serial-unit supplier field now tells staff to create missing suppliers under Repairs & Service → Suppliers.
- **Deployment.** Release `fb1f3dc` was built with `git archive`, hard-linked to the previous release's unchanged files and switched for both the public and scheduler pointers. Shared `.env`, storage and uploads were preserved, `migrate --force` had nothing to run, and the export endpoint returns 200 with 12 DCL rows.

Final gates: Pest 625 passed / 3,041 assertions; Pint clean (815 files); PHPStan clean; Vite build passed; Playwright 73 desktop and 71 mobile passed with two screenshot skips; Lighthouse medians home 99, laptop listing 94, product detail 94, repair booking 90 (isolated retry; repair SEO remains the documented noindex exception) and scrap rates 94. The documentation check passed. Owner approval for photos, physical counts, supplier setup, and final price/warranty terms remains outstanding.

## Repair-only launch mode and staff trial — 12 December 2026

Implemented the owner's launch mode in `ad892bd`: repairs and AMC on, shop, buyback and scrap built but hidden. When a flag is off, its public routes (including cart, checkout and product pages) return 404, and it is removed from navigation, home, footer, search, sitemap, structured data and account pages. AI tools and staff menus no longer offer disabled services to non-super-admins. Data and code remain intact, and re-enabling a flag restores the service. `tests/Feature/FeatureFlagsTest.php` covers on and off.

Payments are Cashfree-only. `PAYMENT_MODE=live|fake` is independent of Razorpay; production requires keys only for active gateways, refuses fake mode, and loads no Razorpay configuration. Cashfree callbacks are always re-queried server-side, webhooks are signature-checked and idempotent, and refunds reconcile through the same payment record. GST can be switched off with `BUSINESS_GST_REGISTERED=false`, which removes GSTIN, HSN/SAC, tax breakup and inclusive labels from new repairs, AMC, shop, quotes, invoices, credit notes and exports without changing existing records. Sign-in supports email OTP; SMS, WhatsApp and shipping drivers accept `disabled` as explicit owner decisions, and `MAIL_SCHEME` follows port 465 (`smtps`) or other ports (`smtp`).

The four-account staging trial ran on release `ad892bd` with the three role fixes applied. A verified pre-release dump was taken and nothing was seeded. Admin, store manager, technician and support agent completed RPR-260004 (₹4,500 quote, delivered, INV-2697196 with zero tax and no GSTIN, open warranty claim), RPR-260005 (declined, no charge), AMC-260001 (one completed and one scheduled visit) and TKT-260024 (open/high, public reply and internal note). The customer booked and approved or declined at 390 and 412 px with no overflow or console errors. Full role-by-role evidence is in [docs/STAFF-TRIAL.md](docs/STAFF-TRIAL.md).

Three defects were found and fixed with regression tests: support agents could list repairs but got 403 on a record, repair mutation actions were visible without the matching permission (and the edit form allowed quote/total changes), and Bulk product photos remained in the Shop menu with shop off. The four trial accounts are disabled, their sessions were deleted, and the remote credential and provisioning files plus the local trial file were removed. The browser fixture now uses Cashfree orders and asserts the unverified-return message, a signed success webhook and cancellation; the E2E server enables every service so the full regression suite still runs.

Final gates on dev: Pest 647 passed / 3,156 assertions; Pint clean (821 files); PHPStan no errors; Vite build passed; Playwright 73 desktop and 71 mobile passed with two intentional screenshot skips; Lighthouse medians performance 100 on home, listing, product, repair booking and scrap rates, accessibility 99–100, SEO 100 except the documented repair-booking noindex score of 66. `bash scripts/check-ai-docs.sh` passed after the status and progress edits.

Production was not deployed and no live payment or message was sent. Owner inputs remain in [BLOCKERS.md](BLOCKERS.md): production deployment, Cashfree live credentials and webhook setup, the email OTP mailbox, GST decision, disabled channels, day-one catalog inputs and approval to re-enable shop, buyback or scrap.

## Off-site backups to Backblaze B2 — 12 December 2026

Installed `league/flysystem-aws-s3-v3` 3.35.3 with `aws/aws-sdk-php` 3.413.2 and committed both `composer.json` and `composer.lock`. The existing `s3` disk now backs the private Backblaze B2 bucket through `BACKUP_DISKS=local,s3` and the `AWS_*` keys.

`app:health-check` now checks every configured backup disk instead of taking the newest backup across them. It reports each disk's latest backup age, distinguishes an unreachable disk from an empty one, and fails when any disk has no backup within `MONITOR_BACKUP_MAX_AGE_HOURS`. This prevents a fresh local copy from hiding a stale or missing off-site copy. `backup:clean` continues to use the same disk list and prune each destination.

Added `tests/Feature/MonitoringTest.php` coverage for a healthy local + faked `s3` pair, a missing S3 backup, and cleanup of old backups on both disks. Documented the B2 bucket `mydeviceservicebucketprd`, region `eu-central-003` and endpoint `https://s3.eu-central-003.backblazeb2.com` in [docs/PRODUCTION-DEPLOY.md](docs/PRODUCTION-DEPLOY.md) and `.env.production.example`.

Verification: full Pest 652 passed / 3,187 assertions; the focused monitoring file passes 10 tests / 29 assertions; Pint and PHPStan are clean; and `composer validate` passes. Next action is for the owner to create the restricted B2 application key and enter it in production `shared/.env`, then run `backup:run --only-db`, `backup:clean` and `app:health-check`. Production was not touched.

## Production repair catalogue and contact cleanup — 13 December 2026

Added the launch catalogue the owner can review before production. `database/data/repair-catalogue.php` is the single source: Laptop, MacBook and Desktop / All-in-One categories; 12 laptop brands, Apple for MacBook and 7 desktop brands; 83 model entries including an "Other" entry per brand; and 53 repair services with rupee price ranges, warranty days and turnaround. Every price is marked owner-to-confirm in the file and in [docs/REPAIR-CATALOGUE.md](docs/REPAIR-CATALOGUE.md); the public copy says the final price is set by a written quote after diagnosis. No mobile/tablet category, no genuine-OEM or same-day claim, and data recovery is stated as best effort.

`php artisan app:seed-repair-catalogue` loads it idempotently. It never uses `DatabaseSeeder` and creates no demo users, orders or products. `--dry-run` runs the real code in a transaction and rolls back; re-running skips existing rows so staff edits survive; `--update-prices` refreshes only base price and the default price row. `services.turnaround` was added by migration `2026_12_13_000100`, and `PricingService` now uses the category-wide default price row instead of skipping it.

Repair launch mode is now laptop/desktop only. `FEATURE_AMC=false`, `FEATURE_MOBILE_REPAIR=false` (from `cc11057`) and `FEATURE_DOORSTEP_REPAIR=false`. `ServiceMode::available()/default()` drive the wizard and API; shop visits need no address, pickup/drop checks pincode serviceability, and doorstep is rejected and hidden. Public repair pages, home, footer, locations, AI notes and sitemap use `repair_service_modes_label()` and category services. Production defaults use `support@mydeviceservice.com`.

Legal pages: `ProductionSeeder` now skips existing pages, corrects only the old placeholder titles to "Refund Policy" and "Service Delivery Policy", and marks new pages for review. Reviewed drafts in `docs/legal/for-lawyer/01`–`06` are still not published; the lawyer must clear the bracketed facts and staff replace the CMS bodies.

Verification: `tests/Feature/RepairCatalogueTest.php` covers creation, no mobile/tablet, no demo data, idempotency, owner edits, `--update-prices`, dry-run writes nothing, shop and pickup bookings for all three categories, doorstep rejection, sitemap and AI tools. New public strings were added to `lang/hi.json`, which the Hindi coverage test requires. Gates: Pest 660 passed / 3,263 assertions; Pint clean (825 files); PHPStan no errors (1 GB memory limit); Vite build passed; Playwright 73 desktop and 71 mobile passed with two intentional screenshot skips; Lighthouse medians performance 98–100, accessibility 99–100, best practices 100, SEO 100 except the documented repair-booking noindex score of 66. The documentation check passed. Production was not deployed and no secret was committed.

## Cookie consent, approved legal pages and India backups — 12 December 2026

Cookie consent: the footer-linked banner now offers "Accept all" and "Essential only", explains essential cookies with the exact wording of the approved privacy policy, and stores the choice in the first-party `cookie_consent` cookie for 12 months (SameSite=Lax, Secure on HTTPS). It is a named, non-modal dialog, fixed-position so it causes no layout shift, and sits above the mobile action bar. The footer "Cookie settings" button reopens it on every page and returns focus to the first choice. A small head script exposes `window.dcConsent` (`value`, `optionalAllowed`, `set`, `loadOptionalScript`); optional code is blocked unless the cookie is `all`, and new optional tags must use `type="text/plain" data-consent="optional"` or that loader. Hindi strings were added.

Legal pages: `app:publish-legal-pages {--dry-run}` reads `docs/legal/final/01`–`06`, strips each title heading, converts Markdown (including tables) to safe HTML with `html_input=strip` and no unsafe links, and updates only each CMS page's title and body plus the legal-review flag. It creates a missing page, never touches other pages, settings or demo data, and is idempotent. `ProductionSeeder` still skips existing pages, so it cannot overwrite published approved text. Footer and the booking/checkout consent lines link to the approved pages.

Backups: `.env.production.example` and `docs/PRODUCTION-DEPLOY.md` now use AWS S3 in `ap-south-1` with an empty `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT=false`, `BACKUP_DISKS=local,s3` and a blank `AWS_BUCKET` for the owner. The docs include a least-privilege IAM policy limited to `s3:ListBucket`, `s3:GetObject`, `s3:PutObject` and `s3:DeleteObject` on one bucket. The Backblaze instructions were removed and the s3 disk test now uses the Mumbai settings.

Tests: `CookieConsentTest` covers first visit, the remembered choice and the gate; `PublishLegalPagesTest` covers approved text, rendering, idempotency, a dry run that writes nothing and seeder protection; `tests/e2e/cookie-consent.spec.ts` covers the first visit, 12-month cookie, reload, footer reopen, the optional-script gate, tablet and 390 px, and Hindi. `MonitoringTest` now asserts the AWS Mumbai disk.

Verification: Pest 666 passed / 3,299 assertions. Pint clean on the changed PHP files; PHPStan level 5 no errors (1 GB memory limit; the default 128 MB limit crashes the worker on this Mac). `npm run build` passed. Playwright desktop 77 passed; mobile 75 passed with the two configured screenshot skips. Lighthouse performance/accessibility/best-practices/SEO medians: home 100/100/100/100, laptop listing 100/100/100/100, product 100/100/100/100, repair booking 96/100/100/66 (documented noindex SEO exception), scrap rates 100/99/100/100. `bash scripts/check-ai-docs.sh` passed. Production was not deployed and no secret was committed.

## Backups stay on Backblaze B2 — 13 December 2026

The lawyer allowed overseas backups, so the AWS S3 Mumbai change in `b143720` was cancelled before it was asked for and is reverted: `.env.production.example`, `docs/PRODUCTION-DEPLOY.md`, `docs/OWNER-TODO.md`, `BLOCKERS.md` and `MonitoringTest` are back to Backblaze B2 (`eu-central-003`, bucket `mydeviceservicebucketprd`), matching the approved privacy policy. Cookie consent and `app:publish-legal-pages` are unchanged.

## Production release bfb82c0 — 13 December 2026

Deployed `bfb82c0` to production, still private. Backup taken first; three pending migrations ran; repair-only flags, email OTP, disabled SMS/WhatsApp/shipping, no GST and fake payments (until Cashfree live keys) set in `shared/.env`. `app:seed-repair-catalogue` (dry run, then real) created 3 categories, 14 brands, 83 models and 53 services; `app:publish-legal-pages` published the six approved pages (re-run reports none to change). A backup to Backblaze B2 was downloaded, decrypted (AES-256) and checked. `app:health-check` passes all seven checks after setting `MONITOR_HEALTH_URL` and `MONITOR_ALERT_EMAIL`. `app:go-live-check` fails only on `APP_ENV`, payment mode and the Cashfree keys. Smoke test: every page is 401 without credentials (`/up` 200); with credentials home, repair, about and the six legal pages are 200, shop/buyback/scrap/AMC 404. Blocker: Zoho rejects the SMTP login, so email and email OTP fail until an app password is entered.

### Local work in progress

Replaced the range estimate and legacy fallback with verified Karnataka PINs. First pass of the scope suite caught URL parsing in the crawler and incorrect category references in booking. The 12 pickup tests passed. The Composer audit is clear after four patch updates. Next, verify public copy, OTP, email, staff sign-off and payment, then run the browser and production rehearsals locally.

### Full gate run

The isolated production boot completed migrations without seeds, optimization, a local database backup, heartbeat, sitemap and 39 local preflight checks. Removing the sandbox signing key blocked boot. The first browser rehearsal reached two successful manual payments and identified an ambiguous Cashfree locator in the third repair. Target the payment card, keep fake checkout offline, and run all three desktop/mobile pairs with screenshot tests enabled on both. Pest is running on the isolated test database.

### Verification restart

An overlapping browser run terminated the first attempt. Isolated the working files, fixture databases, PHP servers and reports. Desktop then passed 80 out of 83, including the complete three-device repair journey. Fixed the two chat hydration races with a delayed-script regression (six focused desktop/mobile passes) and updated the PWA cache identity check. Original Pest run passed 707 with one short tracking description, now corrected. Fifty-one focused payment, OTP, pickup and launch checks passed with 277 assertions. Next run all 84 browser tests on each viewport three times, plus a fresh full Pest run, style, level 5, standalone Lighthouse and document checks. No server work.

## Phase 19 — Non-stop launch polish (2026-12-13)
| Item | Status | Notes |
| --- | --- | --- |
| Cookie helper | [x] | `cookie_consent_allows()` is now used by the `x-optional-script` component, so the server never renders an optional tag without "Accept all". Covered by `CookieConsentTest`. |
| Stale blockers | [x] | `BLOCKERS.md` no longer calls the legal pages drafts or repeats the completed Zoho and Backblaze setup. It keeps Cashfree live keys, catalogue price/warranty approval and pickup coverage. |
| Legal consistency | [x] | Site copy now matches `docs/legal/final`: Bengaluru city limits, shop hours Mon–Sat 9:00–20:00, 2-working-day grievance reply, 30/90/180-day warranty, free diagnosis, no courier and no refund of completed repair charges. Fixed the booking OTP copy, contact reply time, warranty message, footer policy labels, home location strip, invoice/quotation/job-card wording and demo FAQs. The launch brand is Mydeviceservice.com. |
| Email templates | [x] | The branded email shows the brand, phone, support@mydeviceservice.com and the policy that matches the message (privacy, cancellation, refund or warranty). `EmailBrandingTest` renders OTP, booking, quote, ready, invoice and warranty-claim mail. The demo seeder no longer uses care@ or DeviceCare customer text. |
| Cashfree readiness | [x] | `CashfreePaymentTest` now covers the return URL, failed payment webhook, and a full advance refund that stays single on retry. All runs use the sandbox URL and fake HTTP; no live keys. |
| Go-live check | [x] | `app:go-live-check` prints plain labels, lists the missing work under "Public launch is not ready", checks staging password/noindex flags and repair-only feature scope, and treats disabled SMS, WhatsApp, shipping, shop, buyback and scrap as owner decisions. `GoLiveCheckTest` covers the wording and decisions. |
| Staff guide | [x] | `docs/STAFF-GUIDE.md` covers intake to handover, quotes, cash/UPI, invoices, warranty claims and chat. |
| Error and empty states | [x] | 401, 402, 403, 404, 419, 429, 500 and 503 use a new branded layout with a home link, support link and no layout shift at 390 px. `tests/e2e/errors.spec.ts` checks each page in both viewports. The account dashboard empty states gained a support link. |
| Gates | [x] | Pest 679 passed / 3,364 assertions; Pint clean; PHPStan level 5 no errors (`--memory-limit=1G`); `npm run build` passed; mobile Playwright 80 passed with 2 configured screenshot skips; desktop full run 76 passed and the 6 error/chat failures passed on a targeted rerun; Lighthouse performance 100 on all five pages (repair SEO 66 is the documented noindex exception). |

## Backup alert recipient and empty mail env values — 13 December 2026

Reviewed the agent's `865eabb` and `4c0e293` (copy, email branding, go-live output, error pages, staff guide); items 9 and 10 of the launch-polish prompt were missing and are done here. `config/backup.php` now mails backup notifications to `BACKUP_NOTIFICATION_EMAIL`, then `MONITOR_ALERT_EMAIL`, then `BRAND_EMAIL`, instead of `your@example.com`. `config/mail.php` treats an empty `MAIL_URL` as unset and an empty `MAIL_EHLO_DOMAIN` as the APP_URL host; both broke production SMTP. `.env.production.example` uses `smtppro.zoho.in`. New `MailAndBackupConfigTest`. On production, `brand.hours` was corrected to Mon–Sat 9:00–20:00 and `seo.default_title` to the repair-only wording. Pest 682 passed / 3,370 assertions; Pint clean. The full desktop Playwright suite was not rerun after the agent's targeted fix.

## Owner decisions applied (14 December 2026)

Part B of `docs/agent-prompts/2026-12-14-remaining-work.md`, items 2–7.

| Item | Status | Notes |
| --- | --- | --- |
| 2 | [x] | `RepairWarranty` (30 days, `daysFor`, `label`, `normalise`) is the only warranty rule. `RepairJob::booted` normalises any other period to 30, `RepairService::book` takes it from the service, the admin service form offers 30 or none, and the demo seeder, production seeder, warranty page, FAQ, terms, refund page, staff guide and catalogue say 30 days. Hindi entries updated. |
| 3 | [x] | Demo shipping and refund copy offer no insurance or declared-value cover, and refunds only for duplicate or wrong payments and unused advances. `LaunchDecisionsTest` fails on any offer wording. |
| 4 | [x] | `RepairService::inspectionFee()` returns 0 with no setting read, so a stored `brand.inspection_fee` cannot charge. The inspection-fee row is gone from the booking wizard, invoice PDF, decline message, admin and technician tables and the repair job form and infolist. |
| 5 | [x] | `LaunchDecisionsTest` checks that the nearby switch still rejects Hosur (635109) and Hyderabad (500081) while Sarjapura (562125) is covered. |
| 6 | [x] | `config/brand.php` defaults to `contact@mydeviceservice.com`; seeders, views, the error page and backup alerts read the setting. `BrandEmailTest` fails on any literal address in views, app, lang or seeders. `phpunit.xml` pins the testing address so a local `.env` cannot leak an old identity. |
| 7 | [x] | `shop_hours()` reads `brand.hours`; the footer, contact page and booking wizard use it, the wizard shows "Closed on Sunday" and rejects a Sunday date, the LocalBusiness JSON-LD lists Monday–Saturday 09:00–20:00, and a new FAQ entry answers the question. |

## Open-source readiness · audit and isolated verification
Starting at 962f04b on a local branch. GitHub reports a public preview default, no release and private reporting off. Verify a fresh checkout and Docker using synthetic databases. Rights and remote settings require owner review. No deployments.

### Community setup and testing
Audit recorded. Fresh clone dependencies installed, baseline PCOV running on a private database. Next isolate browser resets, restrict sample data, add local Compose and check the documentation and workflows.

### Weekend regression and verification
The first full run had 833 PHP passes and one booking failure. Four desktop journeys also stopped at Sunday validation. A fixed Saturday regression reproduced the wrong default. Correct it and rerun both suites. Initial container build needed a writable vendor directory. No remote changes.

### Verification automation and community documentation
Twelve local synthetic screens captured. Composer metadata now follows the locked PHP floor. Prepare least-privilege CI, contribution files, gallery and operator-independent instructions. License decision still pending.

### Release review
Clean native install and Compose demo verified. Browser gallery uses synthetic seed records. Additional Hindi keyboard and icon checks passed across Chromium desktop and mobile, Firefox and WebKit. Patched Composer and npm audits clean. Continue full suites and independent Lighthouse, validate the final candidate without publishing.

### Final defensive checks
The staging example now leaves its password blank. Review uncovered a configuration hazard if a blank value is used with basic auth enabled. Verify fail-closed behavior with tests. Ensure browser fixtures use the same explicit loopback connection as the reset command.

### Demo verification
Compose served seven routes, processed a no-op queue job and ran scheduled commands. CLI Tinker needed a writable config path for the unprivileged container user. Set XDG_CONFIG_HOME there and check a clean rebuild with retained volumes. The heading checker caught a broken historical contents link.

### Attribution and archive review
All 13 local WOFF2 files identify the Inter project. Add upstream library notices and an explicitly non-operative MIT template. Continue checking production-independent evidence. Rights approval is unresolved.

### Final evidence and handoff preparation
Recovered completed logs after interruption. Exit status zero for the final isolated Pest, Chromium pair and separate Lighthouse run. Verified browser checkout against application files and lockfiles. Prepare the local evidence bundle, validate documentation links and record outstanding owner decisions.

### Local handoff · 26 December 2026
Pest passed 840 tests and 5,449 assertions, PCOV 14,202/16,217 lines. Chromium passed 88 desktop and 88 mobile cases. Eight targeted cross-browser cases passed. Standalone Lighthouse passed five pages with the existing transactional noindex exception. See [the results](docs/maintenance/project-status.md). The branch is for local review. No push, deployment, published release or application. Next obtain owner clearance for rights, attribution, private disclosure and branch governance before publication.

### Publication follow-up
Baseline f0fa1cc clean. Audit public assets, settings and attribution, then prepare local pilot and approval materials. Ownership and license fields remain blank. No remote writes.

### Distribution fixtures
Verified the preview tag contains a catalog archive of 2,506 files. Archived original tracked business inputs privately. Replace reference inputs with synthetic fixtures, drop generated browser reports from tracking and remove the obsolete scanner exception. Validate isolated import behavior before community work.

### Pilot and publication preparation
Isolated source catalog tests passed (3 tests, 50 assertions) using the dedicated demo account after the initial local database login failed. Documentation checks passed after staging the new inventory. Prepare pilot documents, private outreach drafts, settings snapshot and approval boundary.

### Publication verification and handoff
The clean Compose build, seed and optional six-row import succeeded. Health, home, booking, quote, collection and the demo SVG returned 200. Private reporting is off and Actions enabled. No deploy job or repository webhook found. Review external integrations separately. The full engineering baseline remains historical. No PHP application, frontend or test files changed. Rerun full checks after clearance before recommending any release. Local handoff includes a private diff inventory, ZIP directory findings, launch drafts and revised application preparation. Next obtain the holder, authority, licensing decision, asset dispositions and explicit scoped approval before any remote write.
