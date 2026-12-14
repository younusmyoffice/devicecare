# mydeviceservice — Go-Live Checklist (Hostinger)

Follow this top to bottom. Go to **staging** first (for example `staging.yourdomain.com`), run real test jobs there for about a week, then repeat the same steps for **production**.

---

## 0. Applications to start early (they take days or weeks)
- [ ] GST registration (deferred for the repair-only launch; set `BUSINESS_GST_REGISTERED=false` until the GSTIN is issued)
- [ ] Cashfree account, KYC and live activation (policy pages must be live on your domain)
- [ ] Cashfree Payouts only if automatic customer payouts are approved; `PAYOUT_DRIVER=manual` otherwise
- [ ] Zoho mailbox on the owned domain with SPF/DKIM (email OTP and notifications)
- [ ] MSG91 account + **DLT** registration, only if SMS is enabled later
- [ ] WhatsApp Business API, only if WhatsApp is enabled later
- [ ] Shiprocket account, only if courier shipping is offered
- [ ] E-waste: an agreement with a **CPCB/SPCB-authorised recycler**, or your own authorisation, before scrap is enabled
- [ ] A lawyer's review of all policy pages
- [ ] Google Business Profile for each store

## 1. Hosting
- [ ] Hostinger plan with **PHP 8.3+**, SSH and cron (Business/Cloud for shared hosting, KVM for a VPS)
- [ ] PHP extensions: `intl`, `gd` or `imagick`, `zip`, `bcmath`, `exif`, `pdo_mysql`, `mbstring`
- [ ] Create a MySQL database and user in hPanel. From the app, the database host is **`127.0.0.1`** (not the `srvXXXX.hstgr.io` host).
- [ ] Domain or subdomain pointed at the hosting, with **SSL enabled** (free Let's Encrypt in hPanel)
- [ ] Optional: Cloudflare in front for CDN and caching

## 2. Upload the code
On your computer, in the project folder:
```bash
composer run build-release
```
This produces `storage/releases/devicecare-<version>.zip`. It contains no `.env`, `node_modules` or tests, and includes the built CSS/JS and production `vendor`.

On the server:
1. Upload and unzip **above** `public_html`, for example `~/domains/yourdomain.com/devicecare/`.
2. Point the web root at `devicecare/public`. Either:
   - **(recommended)** replace `public_html` with a symlink: `ln -s ~/domains/yourdomain.com/devicecare/public public_html`, or
   - copy `public_html.htaccess` into `public_html/.htaccess` and adjust the path inside it.
3. Copy `.env.production.example` (or `.env.staging.example`) to `.env` and fill it in (section 3).
4. Run:
```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan storage:link
php artisan optimize
php artisan app:create-admin
```
`ProductionSeeder` creates roles, permissions and an empty settings skeleton — no
demo users, products, orders or sample repairs. Load the real catalogue afterwards
from **Admin → Settings → Bulk data** (cities, areas, pincodes, time slots, brands,
models, services, prices, scrap rates, products) or enter it by hand. Do **not** run
plain `db:seed` on a live database: that is the demo seeder.

## 3. `.env` values
| Key | Value |
|---|---|
| `APP_ENV` | `production` (or `staging`) |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://yourdomain.com` |
| `DB_HOST` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `127.0.0.1` / your database / your user / a strong password |
| `PAYMENT_MODE` | `live` in production (`fake` is local/staging only) |
| `ACTIVE_PAYMENT_GATEWAYS` | `cashfree`; leave the Razorpay keys blank at launch |
| `CASHFREE_CLIENT_ID`, `CASHFREE_CLIENT_SECRET`, `CASHFREE_WEBHOOK_SECRET`, `CASHFREE_ENV=production`, `CASHFREE_BASE_URL=https://api.cashfree.com/pg` | live Cashfree account and webhook secret |
| `PAYOUT_DRIVER` | `manual` at launch; `cashfree` or `razorpayx` only if automatic payouts are approved |
| `OTP_DRIVER=email` | free email sign-in through the configured mailer |
| `SMS_DRIVER=disabled` | SMS is an owner decision; set `msg91` with DLT approval to enable |
| `WHATSAPP_DRIVER=disabled` | set `http` with token and phone number ID only if approved |
| `SHIPPING_DRIVER=disabled` | set `shiprocket` with a token only if courier shipping is offered |
| `FEATURE_REPAIRS=true`, `FEATURE_AMC=true`, `FEATURE_SHOP=false`, `FEATURE_BUYBACK=false`, `FEATURE_SCRAP=false` | repair-only launch |
| `BUSINESS_GST_REGISTERED=false` | no GST until `BRAND_GSTIN` is issued |
| `MAIL_*` | Zoho `smtp.zoho.in` or `smtp.zoho.com`, port `465`, `MAIL_SCHEME=smtps`, or another owned-domain SMTP |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | web push (optional) |
| `API_ENABLED` | `false` (no mobile app) |
| `STAGING_BASIC_AUTH` | `user:password` **on staging only** (also adds `noindex`) |

The app **refuses to boot in production** if a required driver or key is missing, and the fixed test OTP is disabled.

## 4. Webhooks (set them in each dashboard)
| Service | URL | Events |
|---|---|---|
| Cashfree PG | `https://yourdomain.com/webhooks/cashfree` | payment success, payment failed, refund status |
| Payouts | `https://yourdomain.com/webhooks/payouts` | transfer status |

Razorpay endpoints remain implemented but are inactive while
`ACTIVE_PAYMENT_GATEWAYS=cashfree` and its keys are blank.

## 5. Cron and queue
In hPanel → **Cron jobs**, every minute:
```
cd ~/domains/yourdomain.com/devicecare && php artisan schedule:run >> /dev/null 2>&1
```
On shared hosting the scheduler also runs `queue:work --stop-when-empty` every minute, so notifications are sent. On a VPS, use `deploy/supervisor-devicecare.conf` instead.

## 6. Backups
- [ ] Set a backup disk (S3-compatible or Cloudflare R2) in `.env`. Backups run daily and keep 7 daily and 4 weekly copies.
- [ ] Enable Hostinger's own daily backups as well.
- [x] Restore both a staging nightly backup and a fresh staging dump into an isolated database. Verified 5 December 2026. See FINAL_REPORT.md.

## 7. Final check
```bash
php artisan app:go-live-check
```
Every line must show **PASS**. If the staging copy was seeded with demo data, run the guarded purge before launch:
```bash
php artisan app:purge-demo-data --force
```
It removes demo users, orders, repairs, buybacks, scrap pickups and demo leads, but keeps the catalogue, pages and settings. Refuses to run without `--force`.

`app:go-live-check` fails on: demo users, fake/log drivers, `APP_DEBUG`, missing mail configuration, a missing sitemap, a scheduler heartbeat older than 5 minutes and no backup in the last 48 hours.

Then:
- [ ] Remove any demo or test data, and change any temporary passwords
- [ ] Enter real prices, scrap rates, pincodes, slots, products and photos (Admin → Bulk data)
- [ ] Place one small live Cashfree payment or refund only with owner approval; otherwise verify the Cashfree sandbox and webhook before launch
- [ ] Book one real repair and one AMC visit end-to-end with your staff
- [ ] Enable and test buyback, scrap and shop only after their stock, payout and recycler inputs are approved
- [ ] Submit `https://yourdomain.com/sitemap.xml` in Google Search Console, and add GA4
- [ ] Check `https://yourdomain.com/up` returns OK and set up uptime monitoring (for example UptimeRobot)

## 8. Updating later
Build a new release zip locally, upload it, unzip it over the old code (keep `.env` and `storage/`), then run:
```bash
php artisan migrate --force && php artisan optimize
```
**Rollback:** keep the previous release folder, and switch the symlink back if something breaks.

## Support and CRM rollout

Back up the staging database and verify the dump before migrations. Preserve the shared environment and uploads. Run migrations and the CRM backfill without seeding. Use the fake driver for staging unless a live key, model pricing and an approved budget have been configured. Smoke-test chat handoff, staff reply and Customer 360 behind the staging access controls.

Before a production launch, the owner must approve the AI budget, token prices, privacy wording, retention periods, staffing hours and SLA policies. Configure and test authorized inbound email and WhatsApp providers before advertising either channel. Check scheduler execution for SLA checks, lead capture and retention pruning. Record approval and a rollback plan before enabling live service.

## Staging release verification

Back up the current staging database to account-private storage, validate the compressed stream, verify the checksum and confirm application tables are present before migrating. Preserve shared configuration and uploads. Use the staging runbook to prepare a separate release and switch its public and cron links. Keep fake payment, messaging and AI drivers for smoke tests.

Check an advancing scheduler heartbeat, a harmless job consumed by the configured worker, a recent valid nightly database archive and the generated public sitemap. Confirm the deployed Git revision, protected staging access and the catalog row count. Test the new customer and staff journeys using synthetic data. Business approval of stock, warranties and service capacity remains a production prerequisite.
