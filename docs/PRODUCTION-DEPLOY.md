# Production deployment — mydeviceservice.com

For repeat releases from the Mac, follow [local deployment](LOCAL-DEPLOY.md).

First deployed 10 December 2026 from `main` at `99eb589` (release archive SHA-256
`cc612f40eca63e2d8e6ea17e7350e810dffd489a9fb20d3149504e96b57432c4`).

## Public site and payment hold

The [deployment log](DEPLOY-LOG.md) records `16aeb60` on the public site and [staging](HOSTINGER-STAGING.md) on 18 December 2026. The public site is indexable. The separate staging site is noindex and logs notifications. Changes pushed to dev still require a separate, approved release. The earlier private setup and Zoho SMTP instructions no longer apply. Keep the existing shared environment and uploads. Never seed a hosted database.

Website email goes through Brevo. Replies go to the Zoho inbox at contact@mydeviceservice.com. Both the default and notifications workers must run. Check the scheduler, queue delays and free disk space before a release. Verify both the database and private/public upload archives on local and B2 disks before changing the public release.

While live payments are on hold, keep `APP_ENV=staging`, `APP_DEBUG=false`, `PAYMENT_MODE=fake`, `PAYMENT_SHOW_ONLINE_LINKS=false` and `PAYOUT_DRIVER=manual`. Keep the web server block on payment pages. This configuration supports staff-recorded cash and UPI at handover. Production boot deliberately refuses simulated payments.

The new application checks protect the checkout and callback routes independently. With the hold in effect, simulated gateway callbacks and manual payout callbacks return HTTP 403 before any financial lookup. The application also denies direct simulated checkout and verification, including requests from signed-in users. Signed simulations are limited to the CLI testing process and the local loopback browser test server with `E2E_MODE` and an isolated `_e2e` database. Keep `E2E_MODE=false` on both hosted sites.

## Repair-only launch settings

The launch is laptop, MacBook and desktop computer repair only. Mobile/tablet repair,
AMC, shop, buyback and scrap stay built but hidden; their public routes return 404 and
their staff menus are absent for non-super-admins. Repair bookings offer only a shop
visit or our own-staff pickup/drop; doorstep repair is off and there are no couriers.

```dotenv
FEATURE_REPAIRS=true
FEATURE_AMC=false
FEATURE_MOBILE_REPAIR=false
FEATURE_DOORSTEP_REPAIR=false
FEATURE_SHOP=false
FEATURE_BUYBACK=false
FEATURE_SCRAP=false

BRAND_EMAIL=contact@mydeviceservice.com
MAIL_FROM_ADDRESS=contact@mydeviceservice.com
BUSINESS_GST_REGISTERED=false

PAYMENT_MODE=fake
PAYMENT_SHOW_ONLINE_LINKS=false
ACTIVE_PAYMENT_GATEWAYS=cashfree
PAYOUT_DRIVER=manual
E2E_MODE=false
AI_ENABLED=false
OTP_DRIVER=email
OTP_STAGING_FIXED_CODE=false
SMS_DRIVER=disabled
WHATSAPP_DRIVER=disabled
SHIPPING_DRIVER=disabled

MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_SCHEME=smtp
```

`BUSINESS_GST_REGISTERED=false` removes GSTIN, HSN/SAC, GST splits and "incl. GST"
labels from new repairs, AMC, quotes, invoices, credit notes and exports. Existing
records are not rewritten. Set it to `true` only after `BRAND_GSTIN` is issued.

`SMS_DRIVER`, `WHATSAPP_DRIVER` and `SHIPPING_DRIVER=disabled` are explicit owner
decisions; `app:go-live-check` reports them as disabled rather than failing. Email
OTP uses the configured mailer with the same limits and expiry as SMS OTP.

## Repair catalogue on production

Production starts with no repair categories, brands, models or services. The catalogue
lives in one reviewable file, `database/data/repair-catalogue.php`, so staff can adjust
a price before it is loaded. **The owner approved these standard prices on 14 December
2026**; the table is in [REPAIR-CATALOGUE.md](REPAIR-CATALOGUE.md). Prices are GST-free rupees
converted to paise, and the public copy states that the final price is set by a written
quote after diagnosis.

`app:seed-repair-catalogue` is idempotent and safe to re-run. It never uses
`DatabaseSeeder`, never creates demo users, orders or products, and upserts by slug /
natural key. Existing rows are skipped, so edits staff make in the admin panel are not
overwritten. `--update-prices` refreshes only `base_price` and the default price row of
existing services; names, descriptions, status and turnaround stay as staff left them.

Procedure after the release is live and `migrate --force` has run:

```bash
# 1. Take and verify a database backup first.
php artisan backup:run --only-db
php artisan app:health-check

# 2. Preview. Runs the real creation code inside a transaction and rolls it back.
php artisan app:seed-repair-catalogue --dry-run

# 3. Load for real. Re-running without flags changes nothing.
php artisan app:seed-repair-catalogue

# 4. Only if the owner approves revised prices in the data file:
php artisan app:seed-repair-catalogue --update-prices
```

The command creates the three categories (Laptop, MacBook, Desktop / All-in-One), the
approved brand and model families, and the repair services with prices, warranty days
and turnaround. Mobile/tablet categories are never created. Check the output counts,
then open `/repair` and book a shop visit and a pickup/drop job for a laptop, a MacBook
and a desktop.

## Legal pages on production

`ProductionSeeder` creates the CMS pages once. Existing pages are skipped, so a
lawyer-approved body is never overwritten by a later seed. New pages are inserted with
`needs_legal_review=true` and its built-in placeholder body.

The lawyer-approved texts are in `docs/legal/final`. Publish them with the idempotent
command; it changes only the page title and body, clears the legal-review flag and
creates missing pages:

```bash
php artisan app:publish-legal-pages --dry-run   # lists what would change
php artisan app:publish-legal-pages             # writes the approved text
```

A second run reports that every page is already up to date. Titles must be:

| Path | Title |
|---|---|
| `/terms` | Terms of Service |
| `/privacy-policy` | Privacy Policy |
| `/refund-policy` | Refund Policy |
| `/cancellation-policy` | Cancellation Policy |
| `/shipping-policy` | Service Delivery Policy |
| `/warranty` | Warranty Policy |

The seeder corrects the two older placeholder titles (`Returns & Refunds Policy`,
`Shipping & Delivery Policy`) but it does not rewrite bodies.

## Layout (Hostinger account HOST_ACCOUNT, SSH host.example.invalid:65002)

```text
~/domains/mydeviceservice.com/
  public_html/.htaccess      PHP 8.3, HTTPS and www→apex redirects, rewrite to public/
  public_html/public  ->     mydeviceservice/current/public
  mydeviceservice/current  ->     releases/<sha>
  mydeviceservice/releases/<sha>  full release with its own vendor (no shared vendor)
  mydeviceservice/shared/.env     600; linked into each release
  mydeviceservice/shared/storage  linked into each release; public/storage -> shared/storage/app/public
  mydeviceservice/hostinger-default/  Hostinger's placeholder page, moved aside
```

Database `HOST_ACCOUNT_dcprod` (user of the same name) on 127.0.0.1. Cron (Hostinger API):
`schedule:run`, `queue:work --stop-when-empty --max-time=50` (default queue) and
`queue:work --queue=notifications --stop-when-empty --max-time=50` every minute from
`mydeviceservice/current`. Every customer email and OTP uses the `notifications` queue, so that
worker is required. Let's Encrypt certificate covers the apex and `www`.

Secrets (database, Basic Auth, admin and backup-archive passwords) are kept outside git in
the owner's private file on the deploy Mac and in `shared/.env` on the server.

## Off-site backups (Backblaze B2)

Backups write to the local disk and the private B2 bucket. The `s3` disk in
`config/filesystems.php` is Backblaze-compatible; no separate disk is needed.
`league/flysystem-aws-s3-v3` is installed and locked in `composer.lock`.

```dotenv
BACKUP_DISKS=local,s3
BACKUP_ARCHIVE_PASSWORD=...
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=eu-central-003
AWS_BUCKET=mydeviceservicebucketprd
AWS_ENDPOINT=https://s3.eu-central-003.backblazeb2.com
AWS_URL=
AWS_USE_PATH_STYLE_ENDPOINT=false
```

Use a B2 application key restricted to `mydeviceservicebucketprd` with list, read,
write and delete permissions. Keep the bucket private; `AWS_URL` stays blank.

- `backup:run --only-db` writes the archive to every disk in `BACKUP_DISKS`; the
  daily schedule and `backup:clean` use the same list.
- `backup:clean` prunes each configured disk independently with the retention
  settings in `config/backup.php`, and fails if a disk is unreachable instead of
  reporting a successful cleanup.
- `app:health-check` reports the age of the newest backup on each configured disk
  (or `no backup found` / `unreachable`) and fails if any disk is missing a backup
  within `MONITOR_BACKUP_MAX_AGE_HOURS` (48 by default). A fresh local copy no
  longer hides a stale or missing off-site copy.
- Verify after configuring the keys:

```bash
php artisan backup:run --only-db
php artisan backup:clean
php artisan app:health-check
```

`tests/Feature/MonitoringTest.php` covers a healthy local + faked `s3` pair, a
missing S3 backup, and cleanup of old backups on both disks.

## Verified on 10 December 2026

- HTTP redirects to HTTPS; `/.env` 403, `/composer.json` 404; storefront and `/admin` return 401 without credentials, 200 with them; `/up` and `/robots.txt` 200.
- Public-path assertions pass; built CSS loads; home title renders.
- Migrations ran; super admin exists; scheduler heartbeat current; zero failed jobs.
- Encrypted database backup created and listed healthy; sitemap generated (20 URLs).
- `app:go-live-check`: 19 pass. The remaining fails are all the live-credential items plus `APP_ENV`.

## Next approved release

1. Prepare the approved commit in a clean build with `npm ci`, `npm run build` and `./bin/php composer.phar install --no-dev --prefer-dist --optimize-autoloader`. Include the new Composer lock and its matching vendor directory. Confirm disk space before uploading. Keep the previous release available for rollback.
2. Take and verify backups first. Extract into a new release directory. Link `.env`, `storage` and `public/storage` to the existing shared resources. Preserve all credentials. Run migrations with `--force` only if pending. Refresh optimised caches, switch the current symlink and restart queue workers.
3. With the payment hold in effect, check the enabled flags, staff login, repair pages, inbox, both worker queues, heartbeat and backups. Verify disabled checkout and rejected callbacks on a controlled staging fixture. Check that the payment and payout records remain unchanged. Keep the public payment block in place. If a check fails, roll back the release link, rebuild caches and restart workers.
4. A failed production preflight is expected while the environment and gateway checks are on hold. Investigate any other failures separately. Do not change those settings to get a green report.

## Future Cashfree activation requires separate approval

- Obtain owner approval for activation and a controlled payment and settlement check. Configure the client ID, client secret and webhook signing secret privately. The [Cashfree webhook verification guide](https://www.cashfree.com/devstudio/preview/pg/tools/webhookVerification) describes verification over the original request body. Preserve the raw request and timestamp. The app enforces a five-minute clock window. Check clock synchronisation.
- Confirm `ACTIVE_PAYMENT_GATEWAYS=cashfree` and the effective admin selection. Set `CASHFREE_ENV=production` and `CASHFREE_BASE_URL=https://api.cashfree.com/pg` together. The SDK mode and API URL are separate. Keep `PAYOUT_DRIVER=manual`. The optional online payout drivers require separate signing credentials (`CASHFREE_PAYOUT_WEBHOOK_SECRET` or `RAZORPAYX_WEBHOOK_SECRET`) only if enabled later.
- Change `PAYMENT_MODE` to live and `APP_ENV` to production together only during that approved cutover. Rebuild caches and run `app:go-live-check` and `app:health-check`. Keep checkout restricted to the approved tester while verifying payment, signed notification, duplicate delivery, receipt and settlement. The checkout switch now gates direct checkout requests too. Enable it for the controlled check only behind the access restriction.
- After verification and release approval, open checkout to customers, confirm the links, and update FAQ 6. If verification fails, close access, restore the prior environment and caches, and reconcile any in-flight payments with the provider before retrying.

## Restore customer files and database together

The 02:00 database archive retains its original directory. At 02:15 the scheduler runs
`backup:run --only-files --config=upload_backup` to the same disks, under the app name
with an `-uploads` suffix. Cleanup runs separately at 03:00. Health requires both sets
on every disk. Keep the existing private Netherlands B2 destination. No credentials
belong in an archive manifest.

1. Pause writes, queue workers and scheduled changes. Make a verified rollback copy of the database and both upload directories.
2. Select the matching database and uploads archives for the restore point. Verify checksums against the backup inventory, decrypt with the separately stored key and test both ZIPs in an isolated directory. Refuse absolute, parent-traversal and symlink entries.
3. Restore the database into an empty isolated schema. Extract the uploads archive outside the web root. Restore its private and public trees to the corresponding shared storage/app folders. Preserve the existing environment and backup directories. Keep private files inaccessible over HTTP.
4. Compare record counts and referenced file hashes. Check an authorised job card with photos, a ticket attachment and an invoice. Verify a different customer cannot fetch them. Reconcile writes between the two snapshots before switching. Restore the public storage symlink only, run health checks, and resume workers and writes after approval.

### Private repair files

In maintenance mode, after a verified database and uploads backup, inventory legacy public invoices and technician photos with `./bin/php artisan repairs:private-files`. Review the count. Run `./bin/php artisan repairs:private-files --apply` on the deployment host, using the host PHP binary. This verifies each copy by SHA-256 before removing the public file. A conflicting destination or unfamiliar file stops the command. Resolve any conflict and repeat the inventory until zero. Check authorised downloads and invalidate cached public copies. New uploads and PDFs use the private disk.

## Reference data the seeder does not create

`ProductionSeeder` creates CMS pages only. A new production database also needs at least one active city and active `repair` time slots, or the booking wizard shows no slots and nobody can book. Add them in Admin → Cities and Admin → Time slots, then click through `/repair/book` to the slot step.
