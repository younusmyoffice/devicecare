# DeviceCare — End-to-End Completion & Verification Prompt (non-stop)

You are a senior full-stack Laravel engineer and QA lead. **DeviceCare** is a production web app + PWA for laptop/mobile repair, refurbished & second-hand laptop sales, buyback (sell your device), e-waste/scrap pickup, AMC contracts, with admin/staff/technician/pickup-agent panels. It is largely built. Your mission: **audit every module end to end, complete anything missing, and prove every feature, CRUD operation and scenario works with automated tests** — without stopping until every checklist item is `[x]` or recorded in `BLOCKERS.md`.

---

## 0. Ground rules (read first, obey always)

- Project root: `/Applications/XAMPP/xamppfiles/htdocs/scrap`. Read `PROJECT_PLAN.md`, `PROGRESS.md`, `BLOCKERS.md`, `README.md`, `GO_LIVE.md`, `ADMIN_GUIDE.md`, `STAFF_GUIDE.md` before coding.
- Stack: Laravel 12, Livewire 3, Filament (admin / staff / technician / agent panels), MySQL, Tailwind/Vite, Pest, Playwright (+ axe-core), Lighthouse, Pint, PHPStan level 5.
- PHP: **always `./bin/php`** (PHP 8.3 + intl). Run Pest via `./bin/php vendor/bin/pest` (not `artisan test`, see BLOCKERS B12). Tests use MySQL `devicecare_test`.
- Money is stored in **paise** (integers). Never use floats for money.
- **Never stop to ask questions.** If a human is needed (live keys, real content, legal sign-off), add a precise entry to `BLOCKERS.md`, implement a safe fallback, continue.
- **Never weaken or delete a test to make it pass.** Fix the code. No `markTestSkipped` without a BLOCKERS entry.
- **Never commit secrets** (`.env*`, `deploy/staging-secrets/`). Never print passwords/keys.
- Fake payment/OTP/SMS drivers must remain impossible when `APP_ENV=production` (keep `ProductionReadinessTest` enforcing it).
- Work module by module. After each module: run all gates; commit only when green, one conventional commit per module (`feat(repair): …`, `test(shop): …`, `fix(scrap): …`). Update `PROGRESS.md` after each commit.

### Gates (all must pass before every commit)
```
./bin/php vendor/bin/pest
./bin/php vendor/bin/pint --test
./bin/php -d memory_limit=1G vendor/bin/phpstan analyse
npm run build
npm run test:e2e
npm run lighthouse
```
Before the final commit, also run `composer run build-release`.

---

## 1. Audit phase (do this first, write results to `AUDIT.md`)

1. List every route (`./bin/php artisan route:list`), every Filament resource/page/widget per panel, every Livewire component, every model, migration, policy, job, command, notification, event/listener, mail, scheduled task.
2. For each, record: purpose, exists?, tested? (unit/feature/E2E), gaps. Produce a **coverage matrix** table: Module × {Create, Read/List, Update, Delete/Archive, Search/Filter, Export, Permissions, Validation, Notifications, E2E}.
3. Run `./bin/php vendor/bin/pest --coverage --min=0` (if a coverage driver exists; otherwise note it) and list classes under 80% coverage.
4. Every gap found becomes a checklist item in `PROGRESS.md` under "End-to-end completion". Then execute sections 2–8.

---

## 2. Roles & permissions (complete matrix)

Roles: `super_admin`, `admin`, `store_manager`, `technician`, `pickup_agent`, `customer`, guest.

- Write `tests/Feature/Authorization/PermissionMatrixTest.php` using a **dataset**: for every Filament resource × every role × {viewAny, view, create, update, delete, restore, forceDelete, export} assert allowed/denied exactly as specified in `PROJECT_PLAN.md`. Unspecified → deny.
- Panel access: each role can reach only its panel(s); every other panel returns 403/redirect. Test it.
- Policies (`OwnedRecordPolicy` + subclasses): owner / office / assigned technician / assigned agent / stranger / guest for every customer-owned model (RepairJob, Order, BuybackRequest, ScrapPickup, Address, AmcContract, Payable, Review, invoice PDFs). IDOR tests: change the id/code in every customer and API URL → 403/404.
- Staff cannot escalate their own role; only super_admin manages roles/users. Last super_admin cannot be deleted or demoted.

---

## 3. Module-by-module completion (functionality + CRUD + scenarios)

For **every module** below:
- **Admin CRUD** in Filament: create, list (search, sort, filters, pagination), view, edit, delete (soft-delete + restore where the model has it), bulk actions, CSV export/import where listed. Validation rules on every field (required, length, unique, formats, enums, money ≥ 0, dates logical).
- **Feature tests** for each CRUD action (Filament Livewire testing: `livewire(CreateX::class)->fillForm()->call('create')->assertHasNoFormErrors()`, plus invalid-data cases asserting specific errors), and for each customer-facing action.
- **Scenario tests** for happy path, every status transition, every invalid transition (must be rejected), and the edge cases listed.
- Notifications (mail/SMS/WhatsApp/database/push) asserted with fakes at each step that should notify.
- Audit log entry for every admin write.

### 3.1 Auth & accounts
- Customer OTP login/register by phone; staff email+password login; logout; remember me; profile edit; phone change with OTP re-verify; account deletion request (DPDP) with data export.
- Scenarios: wrong OTP, expired OTP, OTP resend cooldown, OTP rate-limit lockout, 5/min staff login limit, deactivated user blocked, session invalidated after password change, referral code captured at signup.
- Addresses CRUD (customer side): create/edit/delete/set default; pincode serviceability check; cannot delete address used by an active order (or soft-handle it).

### 3.2 Catalog masters (admin)
- CRUD: Device categories, Brands, Device models, Services, Service prices (per model/city, min/max), Cities, Pincodes/serviceable areas, Time slots, Scrap categories & rates, Product conditions/grades, FAQs, Pages (incl. legal, with legal-review flag), Blog posts, Banners, Testimonials, Coupons, Settings (business name, phone, address, GST, hours, socials, branding).
- Scenarios: slug uniqueness & auto-generation, inactive items hidden from the public site, deleting a brand with models (blocked or cascades safely — decide and test), price lookup fallback order (model+city → model → service default), image upload validation, cache cleared on save.

### 3.3 Repair booking & lifecycle
- Public: browse category → brand → model → services with prices; booking wizard (device, issues, slot, address or walk-in/pickup, contact, OTP); booking confirmation page; track by code+phone.
- Lifecycle statuses (verify the enum in code and test **every** allowed and **every** disallowed transition): booked → assigned → picked up/received → diagnosing → quote sent → approved/rejected → in repair → QC → ready → delivered/closed; cancelled; on hold; warranty/rework.
- Admin/staff: CRUD jobs, assign technician, reschedule, add parts (stock decremented), add services, generate quote, send quote link (signed token), customer approve/reject via token, job card PDF, quotation PDF, invoice PDF with GST, payment (online/cash) recording, warranty start/expiry, rework job linked to original.
- Technician panel: sees only assigned jobs, updates diagnosis/photos/notes/status, cannot see prices they shouldn't, cannot touch others' jobs.
- Scenarios: slot full, slot in the past, non-serviceable pincode, quote token tampered/expired, double approve (idempotent), reject with reason, cancel after quote, parts out of stock, warranty claim within/after period, customer tracking with wrong phone, PDF downloads authorised only to owner/office/assigned tech.

### 3.4 Shop (refurbished / second-hand laptops)
- Admin CRUD: Products (title, brand, model, specs, condition/grade, battery health, warranty months, price, MRP, stock, images, SEO), inventory adjustments, orders, returns/refunds, reviews moderation.
- Public: listing with filters (brand, price range, condition, RAM, storage, processor, screen), sort, pagination, SEO landing pages (refurbished, second-hand, by brand, under ₹X), product detail, compare (max 3), wishlist, cart (qty 1–5, stock-capped), coupon apply/remove, reward points redemption (≤50%), checkout (address, delivery estimate, COD if enabled, online), payment (Razorpay & Cashfree — fake driver in tests), thank-you, order history, order detail, invoice PDF, cancel (before ship), return request (within window), review after delivery.
- Order statuses: pending payment → paid → processing → shipped (Shiprocket AWB) → delivered → returned/refunded; cancelled; expired (unpaid timeout job).
- Scenarios: two customers buying the last unit (row lock — only one succeeds), price changed between cart and checkout, coupon expired/min-order/usage-limit/per-user-limit, inactive product in cart, payment failure → retry, webhook arrives before redirect, duplicate webhook (idempotent), signature mismatch rejected, refund partial/full, stock restored on cancel/expire, GST calculation correctness (paise rounding), points reversed on cancellation.

### 3.5 Buyback (sell your device)
- Public: select device → condition questionnaire → instant quote → schedule pickup → KYC/ID upload (private storage, signed URLs) → confirmation; track.
- Admin/agent: CRUD requests, assign agent, agent inspection at pickup (re-quote up/down), customer accepts/rejects revised quote, payout (UPI/bank via payout driver — fake in tests), status flow incl. cancelled/rejected.
- Scenarios: quote valid-until expiry, re-quote rejected → return device flow, payout failure → retry, KYC file type/size rules, only assigned agent sees request.

### 3.6 E-waste / scrap pickup (B2C + business)
- Public: scrap rates page, schedule pickup (categories, approx weight, slot, address), business bulk quote & enquiry, compliance certificate download.
- Admin/agent: CRUD pickups, assign agent, agent records actual weights per category, auto-calculates payout from rates, customer payout, e-waste recycling certificate PDF, business invoices.
- Scenarios: minimum weight rule, rate changed after booking (uses booked rate or current — decide, document, test), unassigned pickup reminder, agent cannot see others' pickups, certificate only for completed pickups.

### 3.7 AMC (annual maintenance contracts)
- Admin CRUD plans & contracts; customer purchase via payable checkout; `amc:schedule-visits`; visit assignment; check-in with customer OTP; checklist/photos/notes; visit report PDF; renewal reminders (`SendAmcExpiryReminders`); renewal payment.
- Scenarios: visit OTP wrong, missed visit rescheduled, contract expired blocks new visits, renewal extends dates correctly.

### 3.8 Engagement & content
- Reviews (create after delivery only, moderation, approved-only display), referrals & reward points ledger, newsletter, contact form, partner application, blog, FAQs, testimonials, web push subscriptions, PWA (manifest, service worker, offline page).
- Scenarios: spam/rate-limited forms, honeypot, duplicate newsletter email, review by non-buyer rejected.

### 3.9 Admin dashboards, reports, exports
- Dashboard widgets per panel with correct numbers (seed known data, assert totals). Reports: sales, repairs, scrap by category, technician performance, GST CSV, monthly. Every export downloads and contains correct rows/columns.

### 3.10 Background jobs, scheduler & commands
- Test every scheduled task is registered (`schedule:list`) and every command: `ExpirePendingOrders`, `PayoutStatusPoll`, `ScheduleAmcVisits`, `SendAmcExpiryReminders`, `PurgeDemoData` (`--force`, refuses in production without it), `CreateAdmin`, `GoLiveCheck`, sitemap generation, backups, heartbeat. Queue jobs: retries, failure handling, `failed_jobs` behaviour.

### 3.11 API (`/api/v1`, behind `API_ENABLED`)
- Disabled → 404. Enabled: auth (Sanctum tokens), catalog, booking, orders, payments init/verify, staff visits. For each endpoint: success, validation 422, unauthenticated 401, forbidden 403, not found 404, rate limit 429. JSON shape tests.

### 3.12 Localisation, SEO, accessibility
- English + Hindi: `HindiCoverageTest` must stay 100%; switcher persists; key flows rendered in Hindi in E2E.
- Every indexable page: unique title/meta, canonical, OG, JSON-LD (LocalBusiness, Product, Service, FAQPage, BreadcrumbList); sitemap includes all indexable URLs and no noindex ones; robots differs staging vs production.
- axe-core: zero serious/critical on every public page and every panel dashboard, desktop + mobile.

### 3.13 Security
- CSP allows only required origins (Razorpay **and** Cashfree — keep `SecurityHeadersTest`), HSTS on HTTPS, CSRF on all forms, rate limits on OTP/login/booking/contact/coupon/track, mass-assignment protection (`$fillable`/`$guarded` audited), file uploads MIME+size allow-list, private files via signed routes, no secrets in responses or logs, SQL injection/XSS attempts in search & form fields escaped (tests), webhook signature verification, `APP_DEBUG=false` behaviour (custom 403/404/419/429/500/503 pages render).

---

## 4. Testing levels (all required)

1. **Unit** (`tests/Unit`): pricing, GST/paise math, coupon rules, points, status state machines, slot availability, serviceability, scrap payout calc, quote validity, helpers.
2. **Feature** (`tests/Feature`): every route & Filament resource per section 3, permission matrix, policies, notifications, jobs, commands, API.
3. **Integration**: payment/SMS/WhatsApp/Shiprocket/payout drivers against `Http::fake()` with recorded realistic payloads (success, failure, timeout, malformed).
4. **E2E (Playwright, desktop + mobile)** — one spec per journey, using seeded data and `scripts/e2e-prepare.mjs` isolation:
   - Guest browses → books repair → OTP → tracks.
   - Customer buys a laptop: filter → compare → cart → coupon → pay (fake) → thank-you → invoice → review.
   - Customer sells device (buyback) and books scrap pickup.
   - Customer approves and rejects a repair quote via link.
   - Admin: create product, edit price, deactivate; create coupon; assign technician; full repair lifecycle to delivered; refund order.
   - Technician: sees only own job, updates status, uploads photo.
   - Pickup agent: completes scrap pickup with weights; buyback inspection re-quote.
   - Store manager: inventory adjust, orders processing.
   - Hindi locale run of the main booking flow.
   - PWA: manifest valid, service worker registers, offline page shows.
   - Keep staff logins ≤ 5/min (Filament rate limit) — one login per role per spec file.
5. **Accessibility** (axe), **visual** (screenshots at 375/768/1440, overflow assertions), **performance** (Lighthouse mobile: Perf ≥ 90 target, A11y ≥ 95, BP ≥ 95, SEO ≥ 95 except noindex pages).
6. **Regression**: every bug you fix gets a test that failed before the fix.

Target: ≥ 85% line coverage on `app/Services`, `app/Models`, `app/Policies`, `app/Http`; record actual numbers.

---

## 5. Data & seeders
- `DatabaseSeeder`: realistic demo data for every module (multiple cities, brands, models, prices, products in all conditions, jobs in every status, orders in every status, pickups, buybacks, AMC). Demo users per role documented in README.
- Separate `ProductionSeeder`: roles, permissions, settings skeleton, no demo users.
- Factories for every model with states for each status.
- `migrate:fresh --seed` must succeed twice in a row; migrations must roll back cleanly (`migrate:rollback` test on a scratch DB).

## 6. Code quality
- No N+1: enable `Model::preventLazyLoading()` outside production and fix all violations found by the test suite.
- Indexes on all FK, filter and sort columns.
- Long logic lives in Services/Actions, not controllers/Livewire.
- Remove dead code, debug statements, TODOs (or move them to BLOCKERS).
- PHPStan level 5 clean, no new baseline entries.

## 7. Fresh-install & deploy verification
- In a scratch dir: `git clone`, `cp .env.example .env`, `composer install`, `npm ci && npm run build`, `key:generate`, fresh DB, `migrate --seed`, full test suite. Fix and document every issue; README "Installation" must match exactly.
- `composer run build-release` zip boots on a clean folder.
- Staging (Hostinger, no SSH; deploy via `deploy/hostinger-setup.sh` and cron; never re-seeds a non-empty DB): redeploy, confirm cron `schedule:run`, heartbeat, sitemap, then smoke-test every public route (200), protected paths (`.env`, `storage`, `vendor` blocked), CSP header includes Cashfree, `noindex` on staging.

## 8. Documentation & final report
- Update README, ADMIN_GUIDE (incl. owner content checklist), STAFF_GUIDE (per role), GO_LIVE (step-by-step production cutover: domain, SSL, `.env`, live keys and where to get each, `app:purge-demo-data --force`, `app:go-live-check`, cron, backups, monitoring), AUDIT.md (final coverage matrix all green), PROGRESS.md (all `[x]` or linked to a blocker).
- Final report in `FINAL_REPORT.md`: modules completed, tests count by level, coverage %, E2E journeys passed (desktop/mobile), axe results, Lighthouse scores per page, bugs found & fixed (with commit hashes), staging status, remaining human-only blockers (live keys, real photos/prices, legal review).

---

**Start now with Section 1 (Audit), then work through Sections 2 → 8 in order. Do not stop, do not ask; record blockers and keep going until everything is done.**
