# Production deployment — mydeviceservice.com

First deployed 10 December 2026 from `main` at `99eb589` (release archive SHA-256
`cc612f40eca63e2d8e6ea17e7350e810dffd489a9fb20d3149504e96b57432c4`).

**Current release: `ff719aa`, deployed 15 December 2026** (see [DEPLOY-LOG.md](DEPLOY-LOG.md); earlier notes below describe `bfb82c0`, 13 December 2026) (still private: `APP_ENV=staging`,
Basic Auth, noindex). Repair-only flags set, `PAYMENT_MODE=fake` until the Cashfree live keys
are entered, `OTP_DRIVER=email`, `BACKUP_DISKS=local,s3` (Backblaze B2) with an encrypted
archive password (copy kept in the owner's private file on the deploy Mac). Catalogue loaded
(3 categories, 14 brands, 83 models, 53 services), the six approved legal pages published, and a
B2 backup downloaded, decrypted and checked. Vendor was copied from the previous release and
completed with `composer install --prefer-dist`, because a fresh install on the server falls
back to git clones and is killed. `MAIL_URL=` and `MAIL_EHLO_DOMAIN=` must not be present-but-empty
(they break SMTP); `MAIL_HOST=smtppro.zoho.in`. **Open:** Zoho rejects the mailbox login, so email
(and email OTP) does not work until a Zoho app password is entered with
`deploy/set-production-env.sh MAIL_PASSWORD`.

## Current mode: private pre-launch

The site runs with `APP_ENV=staging` behind Basic Auth with `X-Robots-Tag: noindex`.
`APP_ENV=production` deliberately refuses to boot until the active payment gateway,
mail, OTP and any enabled messaging or shipping credentials are set
(`AppServiceProvider::guardProductionServices`), so production mode is switched on
only after those keys are entered. Payments are fake, OTP uses the staging fixed
code, mail is logged and AI is disabled.

The database is new and separate from staging: production skeleton only
(`ProductionSeeder`), one super admin, zero products. Nothing was copied from staging.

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

BRAND_EMAIL=support@mydeviceservice.com
MAIL_FROM_ADDRESS=support@mydeviceservice.com

BUSINESS_GST_REGISTERED=false

PAYMENT_MODE=live
ACTIVE_PAYMENT_GATEWAYS=cashfree
# Leave Razorpay keys blank; only active gateways are validated.
CASHFREE_CLIENT_ID=...
CASHFREE_CLIENT_SECRET=...
CASHFREE_WEBHOOK_SECRET=...
CASHFREE_ENV=production

OTP_DRIVER=email
SMS_DRIVER=disabled
WHATSAPP_DRIVER=disabled
SHIPPING_DRIVER=disabled

MAIL_MAILER=smtp
MAIL_HOST=smtppro.zoho.in     # Zoho mailbox on our own domain; use an app password
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=...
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

## Layout (Hostinger account u972902690, SSH 145.79.58.70:65002)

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

Database `u972902690_dcprod` (user of the same name) on 127.0.0.1. Cron (Hostinger API):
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

## Next release

Build locally from `main` (`git archive`, `npm ci && npm run build`, `composer install --no-dev -o`),
upload, extract to `mydeviceservice/releases/<sha>`, link `.env`, `storage` and `public/storage`, take and
verify a backup, `migrate --force` (never seed), `optimize`, then switch `mydeviceservice/current`. Roll back
by pointing `current` at the previous release (restore the database too if the schema changed).

## Going public

1. Enter the Cashfree live keys and Zoho mailbox credentials in `shared/.env`; keep
   the Razorpay keys blank and `ACTIVE_PAYMENT_GATEWAYS=cashfree`.
2. Confirm the repair-only flags, `BUSINESS_GST_REGISTERED=false`,
   `OTP_DRIVER=email`, and `SMS_DRIVER` / `WHATSAPP_DRIVER` / `SHIPPING_DRIVER=disabled`
   unless the owner has approved those channels.
3. Set `APP_ENV=production`, `OTP_STAGING_FIXED_CODE=false`,
   `APP_STAGING_BASIC_AUTH=0`, `APP_STAGING_NOINDEX=false`; run `optimize`.
4. `app:go-live-check` must pass; then submit the sitemap.
5. Keep shop, buyback and scrap off until their stock, payouts and legal inputs are
   approved; enabling a flag restores its routes, menus, sitemap entries and AI tools.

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
