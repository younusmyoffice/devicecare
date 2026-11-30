# Hostinger staging deployment — 2026-11-30

Site: https://digiscrap.mytechpark.com/
Repository: https://github.com/younusmyoffice/devicecare
Branch: `dev`; application revision deployed: `ec8325e`.

## Live layout

Account root: `/home/u972902690/domains/mytechpark.com/public_html/digiscrap`.
- Git checkout: `releases/dev`, with a dedicated read-only GitHub deploy key.
- Root `public` points to `releases/dev/public`.
- Existing `.env` and `storage` are shared through links in the release.
- Prior public directory retained as `public-before-ec8325e`.
- Dependencies match the existing composer.lock exactly. To fit the account quota,
  package directories link to the existing root vendor; release autoload.php and
  vendor/composer files are separate so App classes resolve to releases/dev/app.
- Scheduler and bounded queue worker use releases/dev/artisan every minute.
- Basic Auth and no-index headers remain enabled.

The first dependency extraction hit the account quota before switching the site.
Removed only this deployment's partial extraction and compressed media upload.
Reused matching packages and transferred images directly to shared storage.
Host PHP disables exec(), so the public storage link was created through SSH.

## Data and verification

Database backup completed before migration/import. Applied the pending legal-review
migration. Imported and activated 3,245 source previews; source stock sum remains 0.
Transferred 2,506 unique images and verified every SHA-256 checksum, covering 2,525
listings. The other 720 listings display an explicit photo-unavailable placeholder.

Live /up, home, catalog and photo/no-photo detail pages return 200. Chromium
1366px and 390px checks passed, with all requested images loaded and no horizontal
overflow. Source stock/warranty is still unconfirmed and checkout unavailable.
Screenshots are local under storage/screenshots/staging-deployed/.

## Next deployments and rollback

This was a manual Git deployment. No GitHub push webhook was enabled. Do not use
an unconditional Hostinger reset/deploy on this checkout: its shared-storage link
replaces a tracked skeleton directory. Future deployments should prepare a separate
release, preserve shared storage/configuration, build assets, check dependency
changes and then switch the public pointer. Do not update the shared vendor packages
in place when the dependency lockfile changes.

The old application files and a pre-deployment database backup were retained.
Rollback requires coordinated database restoration and restoring the old public
directory: the old application does not understand the new unassessed product grade.
Do not simply switch the public pointer while leaving the new catalog in the database.

Temporary deployment SSH access and one-off cron jobs were removed after verification;
the dedicated read-only GitHub key remains for repository pulls. Existing demo records
and business configuration were preserved. This is a staging preview, not production
stock approval.
