# Production deployment — mydeviceservice.com

First deployed 10 December 2026 from `main` at `99eb589` (release archive SHA-256
`cc612f40eca63e2d8e6ea17e7350e810dffd489a9fb20d3149504e96b57432c4`).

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

The launch is repairs and AMC only. Shop, buyback and scrap stay built but hidden;
their public routes return 404 and their staff menus are absent for non-super-admins.

```dotenv
FEATURE_REPAIRS=true
FEATURE_AMC=true
FEATURE_SHOP=false
FEATURE_BUYBACK=false
FEATURE_SCRAP=false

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
MAIL_HOST=smtp.zoho.in        # or smtp.zoho.com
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


## Layout (Hostinger account u972902690, SSH 145.79.58.70:65002)

```text
~/domains/mydeviceservice.com/
  public_html/.htaccess      PHP 8.3, HTTPS and www→apex redirects, rewrite to public/
  public_html/public  ->     devicecare/current/public
  devicecare/current  ->     releases/<sha>
  devicecare/releases/<sha>  full release with its own vendor (no shared vendor)
  devicecare/shared/.env     600; linked into each release
  devicecare/shared/storage  linked into each release; public/storage -> shared/storage/app/public
  devicecare/hostinger-default/  Hostinger's placeholder page, moved aside
```

Database `u972902690_dcprod` (user of the same name) on 127.0.0.1. Cron (Hostinger API):
`schedule:run` and `queue:work --stop-when-empty --max-time=50` every minute from
`devicecare/current`. Let's Encrypt certificate covers the apex and `www`.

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
upload, extract to `devicecare/releases/<sha>`, link `.env`, `storage` and `public/storage`, take and
verify a backup, `migrate --force` (never seed), `optimize`, then switch `devicecare/current`. Roll back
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
