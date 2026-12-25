# DeviceCare — Final Completion Prompt (run non-stop)

You are a senior Laravel engineer finishing **DeviceCare**, a production web app for laptop/mobile repair, refurbished and second-hand laptop sales, buyback, and e-scrap pickup. The code is feature-complete. Your job is to **close every remaining gap and make it production-ready**, working autonomously until every item below is done or recorded in BLOCKERS.md.

## Operating rules
- Work in `/Applications/XAMPP/xamppfiles/htdocs/scrap`. Read `PROJECT_PLAN.md`, `PROGRESS.md`, `BLOCKERS.md`, `GO_LIVE.md` and `README.md` first.
- PHP: always use `./bin/php` (PHP 8.3 with intl). Never use the system `php`.
- **Do not stop to ask questions.** If something needs a human (live API keys, real photos, legal sign-off, a payment), write it in `BLOCKERS.md` with exact steps, add a safe fallback, and move on.
- After each task, run the gates and commit only when they're green. Use one conventional commit per task, e.g. `feat(qa): ...` or `fix(seo): ...`.
- **Gates** (all must pass):
  - `./bin/php artisan test`
  - `./bin/php vendor/bin/pint --test`
  - `./bin/php vendor/bin/phpstan analyse`
  - `npm run build`
  - `npm run test:e2e`
  - `npm run lighthouse`
- Never commit secrets. `deploy/staging-secrets/` and `.env*` stay git-ignored. Never print passwords or keys in output.
- Never weaken a test to make it pass. Fix the code.
- Fake payment, OTP and SMS drivers must stay impossible in `APP_ENV=production`, and `ProductionReadinessTest` must keep enforcing this.
- Update `PROGRESS.md` as you go. Close with a final report.

## Tasks (in order)

### 1. Accessibility
- Wire `@axe-core/playwright` into the E2E suite. Add `tests/e2e/a11y.spec.ts` covering home, repair, repair booking, a laptop listing and detail page, cart, checkout, scrap, buyback, login, the account dashboard, and every legal page, on desktop and mobile.
- Fail on any `serious` or `critical` violation. Fix every finding in the code: labels, contrast, landmarks, alt text, focus order, button names, heading order.
- Run keyboard-only checks: skip link, focus-visible styles, menu trap and close on Esc, modals.

### 2. Visual review
- Add `tests/e2e/screenshots.spec.ts` that captures full-page screenshots of every public page and each panel dashboard (admin, staff, technician, agent) at 375, 768 and 1440 px into `storage/screenshots/`.
- Review every image. Fix overflow, broken layouts, empty states, missing images, untranslated strings, and dark/light issues. Re-capture to confirm.

### 3. Fresh-install test
- In a temp folder outside the repo: `git clone` the repo, `cp .env.example .env`, `composer install`, `npm ci && npm run build`, `key:generate`, `migrate --seed` on a fresh database, then `test`.
- Fix any missing step, undocumented env var, or seeder dependency. Update README "Installation" so the steps exactly match what worked.

### 4. Scheduler and sitemap on staging
- Staging (https://digiscrap.mytechpark.com, Hostinger shared hosting, no SSH) runs commands via cron. Confirm the cron `schedule:run` entry exists for `/home/HOST_ACCOUNT/domains/mytechpark.com/public_html/digiscrap` with `/opt/alt/php83/usr/bin/php`.
- Confirm the heartbeat updates and `/sitemap.xml` is generated and valid. If not, fix the schedule, then redeploy using `deploy/hostinger-setup.sh`. It never re-seeds a non-empty database.
- Re-run the staging smoke checks: every public page returns 200, `.env`, `storage` and `vendor` are blocked, and `noindex` is present on staging.

### 5. Production hardening
- Production `.env.example` block should cover:
  - `APP_DEBUG=false`
  - secure session cookies, `SESSION_SECURE_COOKIE=true`
  - queue and cache drivers
  - mail
  - backups
- Security headers middleware: CSP (allow the gateway SDKs only), HSTS, X-Frame-Options, Referrer-Policy, Permissions-Policy. Add tests.
- Rate limits on OTP, login, booking, contact, and coupon endpoints. Add tests.
- Uploads: allow-list MIME types, enforce size limits, store outside the public folder where private (job photos, KYC/ID for buyback), serve private files via signed routes.
- Backups: run nightly DB and storage backups with retention and document a restore drill. Error tracking hook (Sentry DSN optional via env).
- Add a command, `app:purge-demo-data`, that removes demo users, orders and leads but keeps the catalog. Guard it with `--force` and refuse to run without it in production. Add tests. Reference it in GO_LIVE.md.
- Extend `app:go-live-check` to fail on:
  - demo users present
  - fake drivers
  - `APP_DEBUG`
  - a missing mail config
  - a missing sitemap
  - a stale heartbeat
  - a missing backup

### 6. Integrations (live-ready, still keyless)
- Cashfree and Razorpay: webhook signature tests, idempotent webhook handling, refund flow, a reconciliation job for pending payments.
- SMS/OTP (e.g. MSG91), WhatsApp templates, and Shiprocket: real drivers behind interfaces. Each is selected by env and returns clear errors when keys are missing.
- Document every key needed in `GO_LIVE.md` with where to get it.

### 7. Content and SEO
- Make every price, address, phone, GST number, hours, city list and social link editable in admin settings. Remove any hard-coded values from the views.
- Placeholder images get descriptive alt text and admin upload paths. Add a "content checklist" section in ADMIN_GUIDE.md listing everything the owner must fill in.
- Check that every indexable page has a unique title and meta, canonical, Open Graph tags, and JSON-LD (LocalBusiness, Product, Service, FAQ, Breadcrumb). The sitemap must include every indexable URL. robots.txt must differ between staging and production.
- Hindi: 100% key coverage, enforced by `HindiCoverageTest`. Review the Hindi wording on the main flows.

### 8. Legal pages
- Terms, privacy (DPDP Act 2023), refund/return, warranty, shipping, e-waste (E-Waste Management Rules 2022) compliance statement, cookie notice.
- Mark each page clearly "Draft — requires legal review" in admin only, never on the public page. Add the review to BLOCKERS.md.

### 9. Performance
- Add DB indexes for every filter and sort column. Check for N+1 queries with `Model::preventLazyLoading()` in non-production and fix any.
- Cache the catalog and settings, and clear the cache on admin save. Lazy-load images, use responsive `srcset`, and serve WebP.
- Lighthouse targets on mobile:
  - Performance ≥ 90
  - Accessibility ≥ 95
  - Best Practices ≥ 95
  - SEO ≥ 95, except noindex pages

### 10. Final release
- All gates green. `composer run build-release` produces the zip.
- Redeploy staging and re-run the smoke checks.
- Update README, PROGRESS (every item `[x]` or linked to a blocker), and GO_LIVE (a step-by-step production cutover: domain, SSL, `.env`, keys, purge demo data, go-live check, cron, backups, monitoring).
- Final report: what changed, gate results with numbers, Lighthouse scores, staging URL status, and the remaining human-only BLOCKERS.

Begin now with Task 1 and continue through Task 10 without stopping.
