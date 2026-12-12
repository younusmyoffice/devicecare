# Production deployment — mydeviceservice.com

First deployed 10 December 2026 from `main` at `99eb589` (release archive SHA-256
`cc612f40eca63e2d8e6ea17e7350e810dffd489a9fb20d3149504e96b57432c4`).

## Current mode: private pre-launch

The site runs with `APP_ENV=staging` behind Basic Auth with `X-Robots-Tag: noindex`.
`APP_ENV=production` deliberately refuses to boot until real payment, SMS, WhatsApp
and shipping credentials are set (`AppServiceProvider::guardProductionServices`), so
production mode is switched on only after those keys are entered. Payments are fake,
OTP uses the staging fixed code, mail is logged and AI is disabled.

The database is new and separate from staging: production skeleton only
(`ProductionSeeder`), one super admin, zero products. Nothing was copied from staging.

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

1. Enter live credentials in `shared/.env` (see `.env.production.example`, `docs/PRODUCTION-PLAN.md`).
2. Set `APP_ENV=production`, `OTP_STAGING_FIXED_CODE=false`, `APP_STAGING_BASIC_AUTH=0`, `APP_STAGING_NOINDEX=false`; run `optimize`.
3. `app:go-live-check` must pass; then submit the sitemap.
