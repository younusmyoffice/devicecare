# Hostinger staging

Backups are production-only. Staging runs no scheduled database or upload backups, cleanup or backup monitoring. Historical staging archives were removed on 25 December 2026.

For repeat releases from the Mac, follow [local deployment](LOCAL-DEPLOY.md).

**Current as of 25 December 2026.** [Release 52231ad](DEPLOY-LOG.md) passed 6/6 staging health checks. Staging is https://staging.mydeviceservice.com (no site password since 15 December 2026 at the owner's request; every page still sends `X-Robots-Tag: noindex`; `APP_ENV=staging`, mail/SMS/WhatsApp `log` drivers). It mirrors the production layout:

```
~/domains/mydeviceservice.com/staging/current         -> releases/<sha>
~/domains/mydeviceservice.com/staging/releases/<sha>  release; .env and storage link to ../../shared
~/domains/mydeviceservice.com/staging/shared/.env     staging settings (DB HOST_ACCOUNT_dcstage)
~/domains/mydeviceservice.com/staging/shared/storage  uploads, private files, logs
~/domains/mydeviceservice.com/public_html/staging     subdomain root: .htaccess + public -> staging/current/public
```

The subdomain's `.htaccess` returns 404 for any other host, so `mydeviceservice.com/staging/` never serves staging. Crons: `schedule:run`, the default queue and the `notifications` queue, each from `staging/current`. Deploy a release exactly like production, but into `staging/`, and set secrets with `TARGET=staging bash deploy/set-production-env.sh KEY`.

The old staging at `digiscrap.mytechpark.com` was removed on 15 December 2026 (files, subdomain, crons and database). Its final database dump was deleted on 25 December 2026. Everything below is the history of that old staging.

---

# Hostinger staging deployment — 2026-11-30

Site: https://digiscrap.mytechpark.com/
Repository: https://github.com/younusmyoffice/devicecare
Branch: `dev`; application revision deployed: `ec8325e`.

## Live layout

Account root: `/home/HOST_ACCOUNT/domains/mytechpark.com/public_html/digiscrap`.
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

## Release 4dbb653, 6 December 2026

SSH on port 65002 works with the deploy key, so the release published. The fresh
dump `2026-12-06-01-30-40.zip` (349 KB, SHA-256
`2e2aae86f3be1f3220fd3992bc4bd4f61ace06ecb95972c9201c6af1c644502e`) passed ZIP
integrity, all 95 tables were present and the SQL was 3.8 MB. The new release was
built locally with `git archive`, uploaded and its dependencies installed on the
server; unchanged packages are symlinked to the shared vendor directory. `.env`,
storage and uploads stayed shared, `migrate --force` had nothing to run and no
seed was used. The public and scheduler pointers now both serve
`releases/4dbb653a8a2b`.

HTTP checks returned 200 for `/up`, `/robots.txt` and `/sitemap.xml`; the
storefront stayed behind Basic Auth. Cron advanced the scheduler heartbeat to the
current minute, the queue reported 0 failed jobs, the 5 December nightly archive
passed integrity and the regenerated sitemap lists 3,341 URLs. Browser smoke
covered support chat, online checkout (fake gateway), a contact ticket answered by
staff and visible to the customer, a staff refund and Customer 360. Each passed at
least once; repeated full runs hit host-load timeouts on navigation, the ticket
modal and AI replies, with no server errors and with the resulting payments,
replies and refunds persisted. Details are in `FINAL_REPORT.md`.

### Public path verification

On 6 December 2026 the public pointer was found targeting the release root and the release's upload symlink was dangling. The runtime preflight caught the missing upload path. After a verified backup, both links were corrected on staging. Run these assertions over SSH after preparing a release and after switching the pointers. A healthy HTTP response alone does not verify the document root.

```sh
site="$HOME/domains/mytechpark.com/public_html/digiscrap"
release=$(readlink -f "$site/releases/dev")
test "$(readlink -f "$site/public")" = "$release/public" &&
test "$(readlink -f "$release/.env")" = "$site/.env" &&
test "$(readlink -f "$release/storage")" = "$site/storage" &&
test "$(readlink -f "$release/public/storage")" = "$site/storage/app/public" &&
test -d "$release/public/storage" &&
test -s "$release/public/index.php"
```

### Applying the approved repair and AMC settings

After verifying a fresh private database backup, run the following from the staged release with Hostinger PHP 8.3. The script updates the inspection fee and annual visits in one database transaction. It refuses a visit-count change for a plan with existing contracts, since the scheduler uses the plan when revisiting those contracts.

```sh
/opt/alt/php83/usr/bin/php deploy/staging-service-terms.php
```

Verify a new repair booking, a declined quote and its invoice. Purchase a test contract for each tier and run the scheduler a second time. The expected annual counts are 2, 4 and 12, with zero additional visits on the second run. Use a rolled-back transaction for these checks. Compare catalog publication counts and policy content and flags before and after.

## Day-one review release fb1f3dc, 10 December 2026

A verified 371.25 KB database dump (`2026-12-10-17-03-31.zip`, SHA-256
`d85d0da93461b0dead56e3ae6ddfdeb3130f7b8bece8038337736c8466cedbf6`) was taken
before the switch. It passed ZIP integrity, contained 95 tables and 60 INSERT
statements, and nothing was seeded.

Release `fb1f3dc` was built with `git archive`. The new directory hard-links the
unchanged previous release files, reuses the existing vendor tree and keeps the
shared `.env`, storage and uploads links. `migrate --force` had nothing to run.
The public and scheduler pointers now serve `releases/fb1f3dc/public`. The
public path, environment, storage and upload assertions above passed.

The 12 day-one candidates are published with stock 2 each, matching two
available serial units per SKU; the other 3,245 imported previews remain
unpublished. All 12 use the photo-unavailable placeholder. The product CSV
export now returns 200 with 12 DCL rows after the enum-conversion fix. The
staging check created two COD orders, drove stock to zero, observed **Out of
stock**, and cancelled both orders to restore stock 2. Admin staff also created,
photographed, stocked, published, unpublished and deleted a temporary product;
all temporary records, suppliers and images were removed.

Temporary staging scripts and the release archive were removed from the account.
This remains a staging preview: photos, physical counts, supplier setup and final
price/warranty terms need owner approval before production.
