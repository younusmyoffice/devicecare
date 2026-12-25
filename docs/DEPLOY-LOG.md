# Deployment log

Newest first. Server details and the full procedure are in [PRODUCTION-DEPLOY.md](PRODUCTION-DEPLOY.md).

## 25 December 2026 · SEO release 52231ad

Promoted the same archive from staging to production after fresh verified production database and upload backups. Both sites matched 27,693 file hashes. Shared environment and storage retained. No migrations needed. Production health 8/8, staging 6/6, both queues processed probes on each host. All seven public routes passed per host. Cashfree, Razorpay and payout callbacks returned 403. Payment links remain hidden.

The initial 52615fe release exposed a Blade directive collision in inline JSON-LD. Two new assertions reproduced it. After correction, the live crawl validated schema contexts, canonicals, descriptions, share metadata and unique titles across 98 production URLs. One request required a retry. Staging passed 46 URLs with noindex. Booking, login, tracking and the sampled generic model remained outside search. See [local gate results](../PROGRESS.md).

## 21 December 2026 · production 9c4eef7

Owner deferred the fresh backup for this deployment only. No pending migrations. Both hosts use the same staged archive. After two incomplete extractions hit the file quota, removed only those incomplete directories and reused verified matching files. Keep 16aeb6006ba4-N6G6JpVn in place because vendor symlinks depend on it. All 27,667 production files matched the archive. At 15:56 IST production passed 8/8, staging 6/6, seven public routes returned 200 and three disabled callbacks returned 403. Backup metadata checks passed. Full Backblaze download verification remains pending.

## 21 December 2026 · Backblaze monitoring

Staging 65cd548 passed 6/6 with backups disabled. All 27,667 packaged files matched SHA-256, all seven pages returned 200 and disabled callbacks returned 403. Production stayed on 16aeb60. The daily cap prevented full off-site readback. See [release operator work](../BLOCKERS.md#release-operator-work).

## 21 December 2026 · staging only 12337df

Staging passed 6/6 health checks, stylesheet and noindex checks, seven HTTP 200 checks and three disabled webhook checks (403). No migrations were pending. To conserve inodes the local extraction helper hard-linked identical vendor files from the previous staging release. All 27,667 packaged files matched SHA-256 after extraction. No staging backup ran. All 35 historical archives remain and no backup jobs are scheduled. Production stayed on 16aeb60 with five scheduled backup tasks and simulated payments.

## 18 December 2026 · mobile Support 16aeb60

Staging `16aeb6006ba4-jpVLn14F` and production `16aeb6006ba4-N6G6JpVn` use the same archive SHA-256 `83b6f748361928ef5d9fefe22561acdbbfadef902d282782fa3043016f2cb3b9`. Previous releases 8a10745 retained. Shared environment and upload links verified. No migration applied. Online payments and AI remain off.

- Staging verified encrypted database backup `2026-12-18-09-06-43-jpVLn14F.zip` with SHA-256 `170d754ce8c3c76027e8a52185b699e38edfc9df223946b3f9688261d414024d`. Production went ahead without a fresh backup on the owner's updated instruction. B2 denied reads on the download or Class B cap before deployment. Health remained 6/8 on production and 8/8 on staging. Backup schedules, spending and normal deployment script unchanged.
- Hostinger quota stopped the first production extraction before switching. Removed that incomplete copy. The one-time procedure hard-linked 25,276 identical dependency files from the previous production release and copied the changed file. Never edit linked files in place. The extraction rule also omitted 73 nested vendor templates and translations. Restored them from the same archive, rebuilt views, verified all 27,666 production files against the archive and repeated smoke checks.
- Both hosts passed iPhone 13 WebKit and Pixel 5 Chromium Support open and close on home and booking with the installation prompt visible on booking. Desktop and mobile booking reached verification. Both queues processed cache probes. All 40 staging and 100 public sitemap URLs returned 200. Payment callbacks and the production payment page returned 403. Staging transactional chat, ticket, intake, approval, handover, simulated receipt and Customer 360 passed and rolled back. No live messages or payments.

## 18 December 2026 · staging and production 8a10745

Promoted the same SHA-256 archive `29611c1f9d0fa2f13bbe4256ba279a07478e0f1a184384ba38ed16f9627f4602` at commit `8a107458637d71a46307b2cb8f85ab7f642ea218` through staging `8a107458637d-FecONJO9` and production `8a107458637d-oqi8YU0M`. Previous releases `bb5a8dbbe3fb-RpNwRxil` and `7553073` retained. Shared environment and storage links verified. No pending migrations or seeding. Live payments remain off.

| Verified archive | SHA-256 |
|---|---|
| Staging database, 2026-12-18-06-44-36-FecONJO9.zip | `4c7e90e6e7db6a7bf122deec510f78c4ca9d9f73414b00225eecaae8ffcea31d` |
| Production database, 2026-12-18-06-50-17-oqi8YU0M.zip | `5fc0ff263b2a02d341b3c8db7411b83f54c820454db4d8a77aff86db9722e77b` |
| Production uploads, 2026-12-18-06-50-17-oqi8YU0M.zip | `3cb8d1e508c361eacf49ccce9892007ef7674b3ca69fac4d155964c9e24a98d3` |

Encrypted archive reads and database table coverage passed. Production local and B2 copies matched. No restore performed. The first production extraction hit the account quota before switching. Removed only failed extraction MpsjShoW and previously rolled-back staging copies bSEisjxQ and F8ymG84v. Repeated backups on retry. Check account quota before future releases because filesystem free space did not reflect this limit.

Both sites passed 8/8 health, both queue probes, scheduler, HTTP routes, indexing headers, hidden features, guest redirects and three unsigned callback checks (403). Every sitemap URL returned 200, 40 on staging and 100 on production. Desktop and mobile booking reached the verification screen on each site. An initial production slot timeout and connection closure on the direct host test did not repeat via public DNS. All observed Livewire responses in the passing run were 200. No recent application errors. Payment page blocked on production (403), zero production payment or payout rows.

Staging transaction tests passed chat, ticket handoff and reply, booking, intake, diagnosis, approval, synthetic cash receipt, delivery and Customer 360. Synthetic business records were rolled back. Production checks stopped before sending OTP or submitting a booking. No real messages, payments or AI calls. Staff sign-in, inbox receipt and physical devices remain owner checks.

## 18 December 2026 · staging only

Deployed `bb5a8dbbe3fbe543fdf9c75b695d7c89e498ead5` to staging.mydeviceservice.com. The active release is `bb5a8dbbe3fb-RpNwRxil`, previous `7553073`. Archive SHA-256 `604b49df24c8892e78c3adea7d866a3d9c78c27e9e969f98ec18101ce815a477`. No pending migrations. Production was untouched.

- Verified the initial unencrypted local SQL archive before correcting staging settings. Preserved the prior environment privately, generated a staging-only backup password on the host, disabled AMC and online links, and kept fake payments and manual payouts. The fresh pre-switch AES-256 database backup `2026-12-18-06-05-12-RpNwRxil.zip` passed decryption and table coverage with SHA-256 `0ee5e8fd1298e975d1cdc79e15798c1b29458a15d6e47ddfa1f04717e956570b`. No hosted restore attempted. Existing uploads retained.
- Two trial switches automatically restored the previous release after a sitemap 403 and an unsigned Cashfree 200. Set the generated public XML to 0644. Allow PHP path caches to expire and check the built stylesheet three times. Final signed-off checks returned 200 on seven routes and every one of 40 sitemap URLs. Unsigned Cashfree, Razorpay and payout requests returned 403 twice. Payments stayed at 16 and payouts at zero.
- Browser checks at 1280 and 390 pixels covered noindex, support widget and Dell Latitude 5420 booking through the logged mobile OTP prompt. No OTP sent. Desktop included login, staff login, tracking, contact, FAQ, warranty, privacy, grievance and refund pages. Account and staff routes redirected guests. Shop, buyback, AMC and scrap pages returned 404 as intended.
- Transactional service checks used a synthetic customer and the staging admin role for chat, ticket handoff and reply, intake, diagnosis, quote approval, cash receipt, delivery code and Customer 360. Rolled back synthetic business records. Widget opens created five guest conversations separately. Both queue workers processed cache-only probes. Final health 8/8 with fresh heartbeat and zero failed jobs. Interactive staff sign-in, real inbox delivery and physical devices still need owner checks.

## 15 December 2026 — staging.mydeviceservice.com, live folder renamed, digiscrap removed

- Production was already current (`7553073`); only docs had changed since.
- **Live folder renamed** `~/domains/mydeviceservice.com/devicecare` → `mydeviceservice` after a database backup. A temporary `devicecare` link kept the site up while every link (`current`, release `.env`/`storage`/`public/storage`, `public_html/public`) was re-pointed; caches rebuilt; the link was then removed. Production crons recreated for the new path (`oNP2F2OhZU`, `fl8M0op9ix`, `PaStzgX4N1`) and the three old ones deleted. Health 8/8 with a fresh scheduler heartbeat.
- **New staging** at https://staging.mydeviceservice.com (see [HOSTINGER-STAGING.md](HOSTINGER-STAGING.md)). The `7553073` release and storage were moved, not copied, to `~/domains/mydeviceservice.com/staging`. Lifetime SSL active. Staging crons `MyHVDnkVbW`, `ng8xyglpFF`, `6hZldu3n2w`.
- **digiscrap removed** with owner approval: final dump `~/backups/digiscrap-final-20261215.sql.gz` (101 tables), then its three crons, folder and subdomain. Removing the subdomain in Hostinger also deleted the `HOST_ACCOUNT_digiscrap` database and user. The owner created `HOST_ACCOUNT_dcstage` and set its password with `TARGET=staging bash deploy/set-production-env.sh DB_PASSWORD`; the final digiscrap dump was imported (101 tables, no pending migrations). Staging pages return 200 behind Basic Auth with noindex; health passes except files backup (off on staging by design).
- `deploy/set-production-env.sh` now uses the new folder and accepts `TARGET=staging`.
- Cleanup with owner approval: removed old production `.env.bak-*` copies (kept `.env.bak`), Hostinger placeholder files, staging's 579 MB imported catalog photos (`storage/app/public/source-catalog`; staging shop previews now have no photos) and staging logs before 14 December. Live, staging and the rollback release `7ccf4ad` were kept; both sites returned 200 afterwards.
- Owner asked to remove the staging password: `APP_STAGING_BASIC_AUTH=0` (previous file kept as `.env.bak-nopass`). Staging stays out of search through `APP_STAGING_NOINDEX=true`, which sends `X-Robots-Tag: noindex, nofollow, noarchive`.

## 15 December 2026 — release 7553073 on production and staging

- Production: `7553073` lightens `brand-50` to `#f6faff` so small grey text passes WCAG AA (4.55:1; axe had flagged 4.37:1). Browser suites before release: desktop 85/85, mobile 85/85; Pest 788 passed. Backup first, no migrations. Releases kept: `7553073` (live) and `7ccf4ad` (rollback). Health 8/8.
- Staging (`digiscrap.mytechpark.com`, Basic Auth on): moved from `ad892bd` to the same `7553073` package. Backup first; 11 migrations ran. Vendor hard-linked from the production release (same lock), release storage copied from `ad892bd`, `releases/dev` and `public` switched atomically. Rollback: `releases/ad892bd`.
- **Disk quota incident.** The staging copy filled the shared account quota; ~/.cache/composer had grown back to 832 MB. Staging returned 500 and production logged one "Disk quota exceeded" cache write before the cache was cleared. Clear `~/.cache/composer` before every deploy, not only after.
- Staging crons for `schedule:run` and the default queue already existed; the missing heartbeat came from the emptied cache. Like production, staging had no `notifications` worker, so 90 notification jobs had waited a week. Added cron `h96XK4GkfH` (`queue:work --queue=notifications`). Staging mail, SMS and WhatsApp use the `log` driver, so nothing reached real people. The queue drained with 0 failures; staging health is 7/8. Files backup stays off on staging on purpose: a full files backup could refill the shared disk quota.

## 15 December 2026 — live test: city and booking slots added

- Live click-through found the booking time-slot step empty: production had no city and no time slots (`ProductionSeeder` leaves them to the owner, and they were never added). Customers could not complete a booking.
- With the owner's approval, after a fresh database backup: city Bengaluru (Coles Road, Frazer Town 560005, +91 85530 92000) and five repair slots 09–11, 11–13, 14–16, 16–18, 18–20 at capacity 8. Change them in Admin → Time slots.
- Rechecked live: the city picker shows Bengaluru and the slot step lists all five slots. All 99 sitemap URLs return 200; nearby pickup accepts 562123 and refuses 635109; no console errors on desktop or mobile.
- Fixed in release `7ccf4ad`: the chosen repair mode and time slot now highlight as soon as they are picked (before, the mode highlight lagged and the slot showed no change at all). Checked live. Releases kept: `7ccf4ad` (live) and `4234cbd` (rollback).

## 15 December 2026 — FAQ, nearby pickup and service images, release 4234cbd

- Owner approved the repair FAQ. `app:publish-faq` created all 11 answers (shown on `/repair`, the home page and `/faq`). Answer 6 now says cash or UPI at collection; restore the Cashfree wording when online payment goes live.
- Owner approved nearby pickup: `service_area.pickup_beyond_city=true`. Pickup now covers 135 PINs (102 city + 33 nearby Karnataka) at the same ₹0 charge; Hosur and other out-of-state PINs stay excluded.
- Every service on device pages, model price tables and the booking form shows its repair illustration; booking step 1 shows device pictures.
- Database backup first, no migrations, vendor hard-linked from `3f4060b`. Health check 8/8 PASS. Releases kept: `4234cbd` (live) and `3f4060b` (rollback).

## 15 December 2026 — blue repair landing, release 3f4060b (+ d076a95)

- Blue theme across the site, emails, PDFs, app manifest and staff panels. New repair landing on `/` and `/repair`: 12 illustrated repair groups with each group's lowest catalogue price, devices, 14 brands, why us, shop visit or pickup, how it works and shop details. Invented home statistics removed.
- Database backup first, no migrations, vendor hard-linked from `358fe28` (lock unchanged). Health check 8/8 PASS. Full local Pest before release: 787 passed, 4,308 assertions.
- `d076a95` (motherboard card priced from board repairs only, now from ₹4,000) was copied into `releases/3f4060b` as a single file and `optimize` rerun.
- Releases kept: `3f4060b` (live) and `358fe28` (rollback); `ff719aa` removed.

## 15 December 2026 — public launch, release 358fe28

- Owner approved going public. `APP_STAGING_NOINDEX=false`: no noindex header or meta tag, `robots.txt` now comes from the app (static `public/robots.txt` removed) and lists the sitemap (99 URLs) and the private areas.
- `APP_ENV` stays `staging` on purpose: the app refuses to boot in production mode while `PAYMENT_MODE=fake` and the Cashfree keys are missing. Switch to `APP_ENV=production` together with `PAYMENT_MODE=live`, the three Cashfree keys, `PAYMENT_SHOW_ONLINE_LINKS=true` and removal of the `/pay` block in `public_html/.htaccess`.
- New `PAYMENT_SHOW_ONLINE_LINKS=false`: quote and repair pages say "Pay by cash or UPI when you collect your device" instead of "Pay online now".
- Deployed with a hard-linked vendor from `ff719aa` (lock unchanged), no migrations. Health check 8/8 PASS. Removed release `b227c13`; rollback is `ff719aa`.

## 15 December 2026 — website email moved to Brevo

- Zoho's free plan refuses SMTP ("554 Access Restricted"), so outgoing website email now goes through **Brevo** (free plan, 300 emails a day). contact@ stays on Zoho free for receiving and replying in the browser.
- Brevo: domain mydeviceservice.com authenticated (Brevo code TXT, DKIM `brevo1`/`brevo2._domainkey` CNAMEs, `_dmarc` p=none); Zoho MX and SPF left as they were. Sender contact@mydeviceservice.com verified.
- `shared/.env`: `MAIL_HOST=smtp-relay.brevo.com`, `MAIL_PORT=587`, `MAIL_SCHEME=smtp`, `MAIL_USERNAME` is the Brevo SMTP login; `MAIL_PASSWORD` (SMTP key) set by the owner through `deploy/set-production-env.sh`. Backup of the previous file in `shared/.env.bak-202612142043`.
- **Key expiry:** the SMTP key expires on 15 December 2027 at the latest, and Brevo also expires it after 90 days with no sending. Generate a new key and rerun the script before either happens.
- Test email to contact@ accepted; `app:health-check` 8/8 PASS.
- **Fixed: customer emails were never sent.** `SendNotificationJob` (OTP, quotes, status messages) uses the `notifications` queue, but the only worker cron listened to `default`. Added a Hostinger cron (uid `VjU0yBB4tI`) running `queue:work --queue=notifications` every minute. A live email sign-in request to contact@ was then sent within a minute with no errors.

## 15 December 2026 — release ff719aa (items 8–31)

- Deployed the launch follow-up: intake records with private photos, uncertain-outcome quotes, collection reminders, staff limits (all zero by default), privacy and grievance cases, shop alerts and the 08:30 summary, pickup run sheet, numbered cash/UPI receipts, staff two-step login, private repair files, live staff chat (AI stays off) and separate upload backups.
- Database backup taken first; 10 migrations applied (`2026_12_14_000100` to `000900`). `composer.lock` changed (laravel/framework 12.77.0, league/commonmark, nesbot/carbon, spomky-labs/pki-framework): vendor hard-linked from `b227c13`, then `composer install --no-dev --prefer-dist --no-scripts` replaced only those four packages; `package:discover`, `optimize`, `queue:restart`, `sitemap:generate`.
- Afterwards removed `~/.cache/composer` (293 MB) and the `.git` folders the install left in `vendor`.
- **Staff two-step login:** the one staff account must enrol an authenticator at `/account/authenticator` within seven days of the deploy, or panel access is blocked.
- New schedule entries: upload backup 02:15 and cleanup 03:00, unclaimed reminders 09:15, privacy deadlines 09:30, daily summary 08:30 IST, review requests 10:00 IST (no review link set, so none send). Scheduler heartbeat confirmed.
- Upload backup run once by hand: copied to `local` and `s3` (Backblaze B2).
- Checks: home, `/repair`, `/refund-policy`, `/warranty`, `/admin/login` 200; `/shop` 404; `/pay/*` 403; no support@ on the home page. `app:health-check` cannot finish its run because its alert email fails (Zoho free plan, "554 Access Restricted"). `app:go-live-check` fails only on APP_ENV, noindex, payment mode and the three Cashfree keys — all owner decisions.
- Rollback: point `devicecare/current` at `releases/b227c13`. The new migrations only add tables and columns, so the old release runs on the new schema.

## 14 December 2026 — release b227c13

- Lawyer-approved policy revision published (`app:publish-legal-pages`, 6 pages, effective 14 December 2026).
- Public email is **contact@mydeviceservice.com** everywhere: `BRAND_EMAIL`, `BRAND_SUPPORT_EMAIL`, `MAIL_FROM_ADDRESS`, `MONITOR_ALERT_EMAIL`, `MAIL_USERNAME` and the `brand.email` setting. No page shows support@.
- Site password (Basic Auth) is off since 14 December; `APP_STAGING_NOINDEX=true` still hides the site from search engines; `APP_ENV=staging`.
- `/pay/*` returns 403 from `public_html/.htaccess` (TEMPORARY) while `PAYMENT_MODE=fake`; remove when the Cashfree live keys are in.
- Email does not send: Zoho free plan refuses SMTP ("554 Access Restricted"). The owner keeps the free plan for now, so email OTP sign-in does not work until the plan or provider changes.
- Every repair service set to 30-day warranty in the database.
- **Disk quota:** the first copy of `vendor` failed with "Disk quota exceeded". Cleared `~/.cache/composer` (2 GB) and the `.git` folders inside `releases/bfb82c0/vendor` (about 760 MB, mostly `aws/aws-sdk-php`). This release hard-links `vendor` from `bfb82c0` (`cp -al`, with a real copy of `vendor/composer`, then `composer dump-autoload -o`) because `composer.lock` is unchanged. Use the same method while the lock file is unchanged; never run a fresh `composer install` on the server (it falls back to git clones).
- Rollback: point `devicecare/current` at `releases/bfb82c0` (no schema change in this release).
- Checks: all public pages 200, hidden services 404, `/pay` 403, health check 7/7 PASS, sitemap 101 URLs.
