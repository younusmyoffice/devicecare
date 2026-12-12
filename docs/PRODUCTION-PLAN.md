# Production cutover plan — Hostinger

Prepared 10 December 2026. This is a plan, not a deployment record. No production deployment was performed during preparation. Times are IST. Replace bracketed names before the rehearsal.

## 0. Roles and rules

| Code | Role | Named person | Responsibilities |
| --- | --- | --- | --- |
| **O** | Owner / release approver | [NAME] | Approves launch, prices, policies and any rollback |
| **E** | Release engineer | [NAME] | Builds, uploads, migrates, switches pointers, runs checks |
| **S** | Store / operations lead | [NAME] | Supplies counted stock, staff roster, pickup capacity |
| **P** | Support lead | [NAME] | Staff accounts, support inbox, SLA roster, customer replies |
| **L** | Legal / privacy reviewer | [NAME] | Signs off policy pages and retention schedule |
| **F** | Finance | [NAME] | GST, gateway KYC, refunds, payout process |

**Rules**

- One person (E) runs commands; one person (O) approves each gate. Do not run commands in parallel on the server.
- No real payment, SMS or WhatsApp is sent until O approves the live provider switch. Use the gateway test mode for smoke tests where possible.
- Secrets are entered on the server or in the secret store, never in git, chat or this document.
- Keep the previous release and a verified pre-cutover database dump until at least seven days after launch.
- If a gate fails, stop. Do not "fix forward" on the production database without a fresh backup and O's approval.

## 1. Preconditions (must all be true before T-0)

- [ ] Owner inputs returned: `business-details.xlsx`, `inventory.csv`, `policy-decisions.csv`.
- [ ] Legal reviewer has approved all eight pages; `/privacy-policy` flag cleared only by L.
- [ ] GSTIN, legal entity, registered address and invoice details verified.
- [ ] Payment gateway live KYC complete; webhook secrets issued.
- [ ] SMS DLT entity, header and templates approved; test number ready.
- [ ] WhatsApp templates approved if enabled; inbound route tested if enabled.
- [ ] Courier account and pickup origin configured if shipping is enabled.
- [ ] Recycler agreement and authorisation number supplied; e-waste collections limited to covered territory.
- [ ] AI budget, model price and privacy wording approved, or AI stays disabled.
- [ ] Off-site backup destination created and a restore tested into an isolated database.
- [ ] Domain A record and SSL plan ready; TTL lowered 24 hours before cutover.
- [ ] Production database name, user and strong password created in hPanel.
- [ ] Staff trial signed off in `docs/STAFF-TRIAL.md`; trial accounts removed or renamed.
- [ ] `sha256sum` of the release archive recorded in the change log.

## 2. Cutover schedule

Target window: **21:00–00:30 IST**, low storefront traffic. Total elapsed about 3.5 hours including verification.

| Time | Duration | Step | Owner | Gate / evidence |
| --- | --- | --- | --- | --- |
| T-7 days | 60 min | Freeze catalogue and price changes; confirm owner inputs and legal sign-off | O | Signed intake files |
| T-24 h | 15 min | Lower DNS TTL to 300 seconds; confirm SSL issuance method | E | DNS screenshot |
| T-24 h | 30 min | Build release archive locally; record SHA-256; scan for secrets | E | Archive hash, `git status` clean |
| T-24 h | 45 min | Rehearse cutover on staging with the same archive | E, S | Staging smoke pass |
| T-2 h | 30 min | Final off-site backup of existing production/staging database; verify dump | E | Dump size, checksum, table count |
| T-1 h | 15 min | Announce maintenance window to staff; stop catalogue edits | O, S | Message sent |
| 21:00 | 10 min | Put site in maintenance mode; stop cron/queue temporarily | E | `/up` reports maintenance |
| 21:10 | 20 min | Upload and extract release above `public_html`; verify checksum | E | Extracted tree hash |
| 21:30 | 20 min | Link shared `.env`, `storage`, uploads; set permissions; install vendor if changed | E | Link assertions pass |
| 21:50 | 15 min | Write production `.env` from template; enter secrets; `key:generate` if new | E | `config:show` spot checks |
| 22:05 | 10 min | `migrate --force`; `db:seed --class=ProductionSeeder --force` | E | Migration output, zero errors |
| 22:15 | 10 min | `storage:link`; `optimize`; `app:create-admin` | E | Admin login works |
| 22:25 | 20 min | Import approved cities, pincodes, slots, brands, models, services, prices, rates | E, S | Row counts match approval sheet |
| 22:45 | 20 min | Import approved inventory and photos; verify zero unapproved active rows | E, S | Count and spot-check |
| 23:05 | 15 min | Publish approved policy pages; clear review flag only if L signed | E, L | Page content and flag check |
| 23:20 | 15 min | Configure live providers one at a time; test each with a controlled request | E, P | Provider dashboard evidence |
| 23:35 | 10 min | Run `app:go-live-check` | E | All PASS or documented exception |
| 23:45 | 20 min | Smoke test: home, catalog, OTP, order to payment, repair, buyback, scrap, support | E, P, S | Completed smoke sheet |
| 00:05 | 10 min | Restore cron and queue; confirm heartbeat and worker | E | Heartbeat < 5 min |
| 00:15 | 10 min | Switch DNS/public pointer if not already; verify HTTPS and redirects | E | 200 on `/up`, `/robots.txt`, `/sitemap.xml` |
| 00:25 | 5 min | Remove maintenance mode; announce live | O, E | Customer-facing check |
| 00:30 | 15 min | Watch logs, failed jobs and uptime; record result | E, P | Launch log |

## 3. Release build (local)

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/scrap
git fetch origin
git checkout dev
git pull --ff-only
git status --short
./bin/php vendor/bin/pest
./bin/php vendor/bin/pint --test
./bin/php vendor/bin/phpstan analyse --memory-limit=1G
npm ci
npm run build
git archive --format=zip --output=storage/releases/devicecare-$(date +%Y%m%d%H%M).zip HEAD
shasum -a 256 storage/releases/devicecare-*.zip | tail -1
```

If the lockfile changed, build a production vendor directory and include it; do not update the server's shared vendor in place. If dependencies are unchanged, reuse the existing server vendor and only upload application files.

Before upload, search the archive for secrets:

```bash
unzip -l storage/releases/devicecare-<stamp>.zip | rg -i "\.env$|\.pem$|\.key$|credential|secret"
```

The archive must contain no filled `.env`, private key or credential file.

## 4. Server release preparation

Hostinger layout used on staging:

```sh
site="$HOME/domains/mytechpark.com/public_html/digiscrap"
release="$site/releases/<git-sha>"
```

1. Create `$release` and extract the archive there.
2. Link the shared environment and storage:
   ```sh
   ln -sfn "$site/.env" "$release/.env"
   ln -sfn "$site/storage" "$release/storage"
   ln -sfn "$site/storage/app/public" "$release/public/storage"
   ```
3. If dependencies changed, install them in the release. If not, link unchanged packages to the shared vendor as documented in `docs/HOSTINGER-STAGING.md`.
4. Set `chmod -R u+rwX` on `storage` and `bootstrap/cache`; do not make them world-writable.
5. Run the public-path assertions from `docs/HOSTINGER-STAGING.md` before switching pointers.

## 5. Production `.env`

Copy `.env.production.example` to `.env` and fill it. Minimum blocking values:

| Group | Required |
| --- | --- |
| Application | `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL=https://...` |
| Database | `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`; host `127.0.0.1` |
| Mail | A real mailer, host, credentials and `MAIL_FROM_ADDRESS` on an owned domain with SPF/DKIM; Zoho uses port 465 and `MAIL_SCHEME=smtps` |
| Payments | `PAYMENT_MODE=live`, `ACTIVE_PAYMENT_GATEWAYS=cashfree`, Cashfree live keys and webhook secret; Razorpay keys stay blank |
| Payouts | `PAYOUT_DRIVER=manual` at launch; provider credentials only for approved automatic payouts |
| OTP and SMS | `OTP_DRIVER=email`; `SMS_DRIVER=disabled` (owner decision) or MSG91 with DLT approval |
| WhatsApp | `WHATSAPP_DRIVER=disabled` (owner decision) or token and phone number ID |
| Shipping | `SHIPPING_DRIVER=disabled` (owner decision) or Shiprocket with a token |
| Features | `FEATURE_REPAIRS=true`, `FEATURE_AMC=true`, `FEATURE_SHOP=false`, `FEATURE_BUYBACK=false`, `FEATURE_SCRAP=false` |
| GST | `BUSINESS_GST_REGISTERED=false` until a GSTIN is issued |
| Backups | `BACKUP_DISKS` includes an off-site disk; `BACKUP_ARCHIVE_PASSWORD` |
| Monitoring | `MONITOR_ALERT_EMAIL`; optionally an external uptime check |

`app:go-live-check` fails on demo users, fake/log drivers, `APP_DEBUG`, missing mail, a missing sitemap, an old scheduler heartbeat and no recent backup. Do not use `--allow-demo` in production.

## 6. DNS and SSL

1. Lower the A record TTL to 300 seconds at least 24 hours before cutover.
2. Create or confirm the A record for the production host pointing at the Hostinger server IP. Remove conflicting AAAA/CNAME records.
3. In hPanel, issue the free Let's Encrypt certificate for the host and the `www` variant. Force HTTPS.
4. Confirm `APP_URL` matches the canonical host and that `SESSION_DOMAIN` is blank unless subdomain sharing is intended.
5. Do not enable HSTS until HTTPS has been stable for at least a week and every subdomain is HTTPS-ready.
6. Verify from outside the server:
   ```sh
   curl -I https://<host>/up
   curl -I http://<host>/ | rg -i "301|308|location"
   ```
7. Submit the sitemap after launch and confirm `robots.txt` does not block production.

## 7. Backups and off-site copy

Before migration:

```sh
mysqldump --single-transaction --routines --triggers --set-gtid-purged=OFF \
  -h 127.0.0.1 -u <user> -p <database> | gzip -9 > ~/devicecare-private/prelaunch-$(date +%Y%m%dT%H%M%SZ).sql.gz
gzip -t ~/devicecare-private/prelaunch-*.sql.gz
shasum -a 256 ~/devicecare-private/prelaunch-*.sql.gz
```

- Store the dump outside the web root, readable only by the account (`chmod 600`).
- Download a copy to the owner's encrypted storage before migration.
- Record the checksum and table count. A successful `mysqldump` exit code is not enough.
- Confirm the nightly backup destination is off-site (S3-compatible or R2), encrypted and versioned.
- Restore the dump into an isolated database and run a count query before launch. Do not test restore over production.
- Keep 7 most recent, 16 daily and 8 weekly copies. Keep the pre-cutover dump for at least 7 days after launch.

## 8. Smoke test (production, controlled data)

Use O's approved test customer, a real low-value order only if O approves a live ₹1 payment and refund, and staff accounts. Record the order, repair, buyback and pickup codes.

| Check | Expected |
| --- | --- |
| `/up` | 200 or healthy JSON |
| Home, catalog, product detail | 200, images load, correct price and warranty |
| Pincode check | Only approved pincodes serviceable |
| OTP login | Real OTP received; wrong code rejected; rate limit works |
| Checkout | GST, shipping, COD cap and total correct; no unapproved gateway shown |
| Payment | Gateway opens; webhook updates order; no duplicate capture |
| Refund | Staff-initiated refund reaches the gateway; credit note created |
| Repair booking | Slot capacity respected; confirmation sent; staff sees job |
| Quote decline | ₹0 inspection fee; no charge beyond recorded work |
| Buyback | Estimate, inspection, accepted amount, payout record; ID proof private |
| Scrap pickup | Weighed amount and receipt; no unapproved collection claim |
| Support chat | AI or staff reply; ticket handoff; customer sees public reply only |
| Staff panels | `/admin`, `/technician`, `/agent` role access is correct |
| Scheduler | Heartbeat advances within 5 minutes |
| Queue | Test job consumed; zero failed jobs |
| Backup | Latest archive within 48 hours and passes integrity |
| Sitemap | Contains production URLs, no staging host |
| Email | Order and ticket mail arrive; SPF/DKIM pass |

## 9. Rollback

Rollback if any of these is true and cannot be fixed within 20 minutes:

- Migration fails or leaves the schema inconsistent.
- Checkout, payment or refund cannot complete safely.
- Customer data or prices are visibly wrong.
- Security exposure or secret leak.
- Scheduler or queue cannot run.

**Application-only rollback** (no schema/data change since cutover):

1. O approves rollback.
2. Put the site in maintenance mode.
3. Point `public` and the cron entry back to `releases/<previous-release>`.
4. Re-run `php artisan optimize:clear && php artisan optimize` on the previous release.
5. Verify `/up`, home, catalog and staff login; restore traffic.
6. Keep the failed release for diagnosis; do not delete logs.

**Database rollback** (migration or data change cannot be reversed):

1. Stop writes: maintenance mode, disable cron and queue.
2. Take a fresh dump of the current production database for forensics.
3. Restore the verified pre-cutover dump into production.
4. Switch the application pointer to the previous release that matches the restored schema.
5. Re-enable cron and queue; verify heartbeat, failed jobs and a smoke order.
6. Reconcile any payments captured after cutover manually with F before reopening.

The old application may not understand a newly introduced enum or column. If the schema changed, restoring the application without the matching database can break; restore both together.

## 10. Post-launch

| When | Check | Owner |
| --- | --- | --- |
| +15 min | Logs, failed jobs, uptime, checkout error rate | E |
| +2 h | First real orders/repairs/pickups; refund queue; support inbox | P, S |
| Day 1 morning | Backup ran; scheduler heartbeat; provider balances; error threshold | E, F |
| Day 1 | Staff review of pricing, stock, slots and policy pages | S, O |
| Day 3 | First weekly audit report; review npm/composer findings | E |
| Day 7 | Remove trial accounts; review incidents; decide on HSTS and monitoring tuning | O, E |
| Day 7 | Confirm off-site backup retention and a restore drill date | E |
| Day 30 | Review refunds, warranty claims, SLA breaches and AI spend | O, F, P |

## 11. One-page launch-day runbook

```text
T-2h  E  Take and verify pre-cutover dump; copy off-site; record checksum.
T-1h  O  Freeze catalogue and prices; staff announcement.
21:00 E  Maintenance mode; stop cron and queue.
21:10 E  Extract release; verify archive hash; link .env and storage.
21:30 E  Confirm public-path assertions; permissions.
21:50 E  Write .env; key:generate if needed; config spot checks.
22:05 E  migrate --force; ProductionSeeder; storage:link; optimize; create admin.
22:25 E  Import approved catalogue and inventory; verify counts.
23:05 L  Confirm policy approval; publish pages; clear flag only with sign-off.
23:20 E  Enable providers one at a time; test each.
23:35 E  app:go-live-check. Every line PASS.
23:45 E  Smoke: order, payment, refund, repair, buyback, scrap, support.
00:05 E  Restore cron and queue; heartbeat and zero failed jobs.
00:15 E  DNS/pointer switch; HTTPS and redirect checks.
00:25 O  Remove maintenance mode; announce live.
00:30 E  Watch logs and uptime; record launch result.
```

**Stop and call O if:** migrations fail, a payment is captured twice, a refund cannot be issued, customer data is exposed, prices are wrong, the scheduler is stale, or the backup cannot be verified.
