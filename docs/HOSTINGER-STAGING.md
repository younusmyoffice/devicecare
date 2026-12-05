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

## AI support and CRM release, 3 December 2026

The public pointer now serves `releases/46a99c8f5165/public`. The scheduler and worker entry at `releases/dev` points to the same release. The preceding checkout is retained as `releases/prior-711dcc9`. Both the environment file and the upload store remain shared. Staging runs the fake AI driver with Basic Auth and noindex enabled.

The full dependency copy exceeded the hosting quota before migration. The release reuses matching vendor directories and 2,196 byte-identical checkout files. The four new Composer packages and release autoloader are separate. Prepare future releases in a new directory and replace files atomically because identical source files can share inodes across releases.

The last verified dump before migration was `digiscrap-20261203T144948Z.sql.gz` in the account-private `devicecare-staging-backups` directory. The catalog count was 3,257 before and after deployment. Browser checks passed for the widget, support inbox and Customer 360. The temporary support-agent account used for these checks was removed.

Launch hardening deployed to staging at d278190. A fresh database backup passed compression, table and checksum checks. The new staging workflow, heartbeat, scheduled worker, nightly archive and sitemap passed verification. See FINAL_REPORT.md.

On 5 December 2026 the public and scheduler pointers moved from 53654dc to a97d005 after a verified database dump. The previous release was retained. See FINAL_REPORT.md for backup and staging smoke results.

## Deploy attempt blocked, 5 December 2026

The release after `a97d005` could not be deployed. SSH to
`digiscrap.mytechpark.com` timed out on ports 22, 65002, 2222 and 2200, so the
required fresh backup, shared-storage release switch, migration and authenticated
smoke tests could not run. No server file or database was changed and nothing was
seeded. Staging still serves the previous release; `/up` and `/sitemap.xml` return
200. Re-enable or IP-whitelist SSH (or supply an hPanel API token), then repeat
this document's procedure with a verified dump.
