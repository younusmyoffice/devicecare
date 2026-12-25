# DeviceCare — End-to-End Completion Prompt (based on the code as of 2026-12-01, commit d18424f)

You are a senior Laravel engineer and QA lead. **DeviceCare** (laptop/mobile repair, refurbished & second-hand laptop shop, buyback, e-waste/scrap pickup, AMC, with Admin / Technician / Agent Filament panels and a PWA) is feature-built and its gates are green. This prompt lists **what the code audit found missing or under-tested**. Close every item, without stopping, until each is `[x]` in `PROGRESS.md` or recorded in `BLOCKERS.md`.

---

## 0. Rules (always)

- Root: `/Applications/XAMPP/xamppfiles/htdocs/scrap`. Read `PROGRESS.md`, `BLOCKERS.md`, `README.md`, `GO_LIVE.md` first.
- PHP: **`./bin/php` only**. Run tests with `./bin/php vendor/bin/pest` (not `artisan test`, BLOCKERS B12). Test DB is MySQL `devicecare_test`.
- Money is integer **paise**. Never floats.
- **Do not ask questions, do not stop.** Anything needing a human (live keys, real photos/prices, legal review) → `BLOCKERS.md` entry + safe fallback, then continue.
- Never weaken, skip or delete a test to make it pass; fix the code. Every bug fixed gets a test that failed before the fix.
- Never commit secrets (`.env*`, `deploy/staging-secrets/`), never print passwords/keys.
- Fake payment/OTP/SMS drivers must stay impossible in production (`ProductionReadinessTest`, `ProductionSafetyTest` stay green).
- Don't rewrite working code. Extend existing tests/files where they exist (named below).
- One conventional commit per section when all gates pass:
  ```
  ./bin/php vendor/bin/pest
  ./bin/php vendor/bin/pint --test
  ./bin/php -d memory_limit=1G vendor/bin/phpstan analyse
  npm run build
  npm run test:e2e
  npm run lighthouse
  ```

## What already exists (verify, don't rebuild)

- **Panels:** Admin (50 resources + pages BrandingSettings, BulkData, BulkMedia, PaymentSettings, Reports; widgets BusinessOverview, OperationsChart), Technician (AmcVisits, Parts, RepairJobs), Agent (BuybackRequests, ScrapPickups). There is **no separate staff panel**; `store_manager` uses Admin.
- **Status enums with transition maps** (`RepairStatus`, `OrderStatus`, `BuybackStatus`, `ScrapStatus`, `InventoryStage`), covered by `tests/Unit/StateMachineTest.php`.
- **Services:** Order, Cart, Repair, Buyback(+Pricing), Scrap, Amc, Inventory, Invoice, Certificate, Otp, Pricing, BookingCapacity, Serviceability, Notification, WebPush, BulkData/Media, GrowthAnalytics, Payments (Razorpay, Cashfree, fake), Payouts, Shipping.
- **Tests:** 409 Pest tests (194 feature `it` blocks across 40 files, only 3 unit files), E2E specs guest / customer / staff / operations / analytics / pwa / a11y / screenshots.
- Policies, security headers (Razorpay + Cashfree CSP), rate limits, `app:purge-demo-data`, `app:go-live-check`, backups config, `preventLazyLoading` outside production.

---

## 1. Stock oversell race: ALREADY FIXED (commit d18424f), verify only

`OrderService::place()` claims stock, coupon usage and reward points inside the order transaction using atomic conditional updates, and it locks product units. `OrderFlowTest` has race tests for all three. Keep them green. Apply the same pattern to **Part stock on repair jobs** and **StockMovement adjustments** so neither can go below 0, with tests.

## 2. Admin CRUD tests: 3 of 50 resources covered

`tests/Feature/FilamentCrudTest.php` covers only Coupons, DeviceCategories and Products. Create `tests/Feature/Filament/` with one test file per resource group and cover **every** Admin, Technician and Agent resource:

- **List page:** renders, search works, each table filter works, sort works.
- **Create:** valid data saves; required/unique/format/enum/money ≥ 0 errors appear on the right fields.
- **Edit:** saves and persists.
- **Delete:** deletes, or soft-deletes and restores where the model uses `SoftDeletes`. Deleting a parent that has children (Brand → DeviceModels, DeviceCategory → Services, City → Areas/Pincodes, Supplier → Purchases) is either blocked with a message or cascades safely. Decide per model, document in ADMIN_GUIDE, and test it.
- **Custom actions:** every table/record action (assign technician/agent, send quote, mark paid, refund, issue certificate, approve/reject application/review/warranty claim, stock movement, export CSV) runs and has the right effect.
- **Pages:** BrandingSettings and PaymentSettings save and are read back. BulkData import/export round-trips. BulkMedia upload validates. Reports totals equal seeded known data.
- **Widgets:** BusinessOverview and OperationsChart numbers match seeded data.
- **Technician panel:** sees only their own RepairJobs and AmcVisits; updates diagnosis, status and photos; can't edit prices or others' jobs.
- **Agent panel:** sees only assigned pickups and buybacks; records weights and inspection; can't open others' records (direct URL returns 403/404).

Grouping: Catalog (categories, brands, models, services, service prices, parts), Locations (cities, areas, pincodes, time slots), Repair (jobs, warranty claims), Shop (products, product units, inventory units, stock movements, purchases, suppliers, orders, invoices, payments, coupons, reviews), Buyback (requests, base prices, questions, options, payouts), Scrap (pickups, items, rates, certificates, business quotes, enquiries), AMC (plans, contracts), Content (pages, posts, post categories, FAQs, banners, testimonials), CRM (users, contact messages, newsletter, partner applications, reward transactions), System (settings, notification templates, notification logs).

## 3. Permission matrix: confirm full coverage

Open `tests/Feature/Authorization/PermissionMatrixTest.php`. Make sure its dataset covers **every resource × every role** (`super_admin`, `admin`, `store_manager`, `technician`, `pickup_agent`, `customer`) × {viewAny, view, create, update, delete, restore, forceDelete}, matching the intended access. Add the missing rows. Also cover:

- A user can't change their own role, and only `super_admin` manages users and roles.
- The last `super_admin` can't be deleted or demoted. Implement this guard if it's missing.
- A customer gets 403 from every panel. Each staff role reaches only its own panel(s), matching `PanelAccessTest`.

## 4. Scenario tests per module (workflows that are currently thin)

Use the real enums. Test each happy path end to end, plus these specific cases.

**Repair (`RepairStatus`: booked → technician_assigned → picked_up → diagnosed → quote_sent → approved|rejected → in_progress → quality_check → ready → delivered → completed; also cancelled, on_hold)**
- on_hold → resume to the previous state.
- Quote token: tampered → 403; approve twice is idempotent; reject with a reason.
- Parts added to a job decrement Part stock and refuse to go below 0.
- Warranty claim (`WarrantyClaimStatus`) inside and outside the warranty period. Approve, reject and resolve from admin.
- Job card, quotation and invoice PDFs: owner, office staff and the assigned technician are allowed; others are refused.
- Delivery OTP (`OtpPurpose::delivery`) wrong or expired.

**Shop (`OrderStatus`: placed → confirmed → packed → shipped → delivered → return_requested → returned → refunded; cancelled)**
- Customer return request: only after delivery and within the return window. Implement the window from settings if it's missing.
- Admin approves the return → returned → `refund()` full and partial (`PaymentStatus::partially_refunded`). Stock is restored. Reward points are reversed. The invoice gets a credit note or is marked refunded.
- Cancel before shipping restores stock, coupon usage and points.
- `ExpirePendingOrders` expires unpaid online orders and restores stock.
- Price changes between cart and checkout: the checkout uses the current price and tells the customer.
- An inactive or deleted product in the cart is removed with a message.
- Coupon: min order, per-user limit, expired, inactive, not applicable to the item.
- Payment webhooks (Razorpay + Cashfree): duplicate is idempotent, bad signature rejected, webhook before redirect, failure then retry, amount mismatch rejected.
- Shiprocket (Shipping driver, faked): AWB created when packed → shipped; failure is logged and retryable.
- GST: `tax = round(lineTotal × 18/118)`. Check paise rounding across multi-item orders and the invoice totals.
- `ProductBrowser` filters: test each `#[Url]` filter (brand, price, condition, grade, specs, sort) individually and combined, plus pagination and empty results.

**Inventory (`InventoryStage`: acquired → testing → refurbishing → qc → listed → sold | parts | scrap)**
- Every allowed and disallowed transition through `InventoryService`. A listed unit creates or updates the Product. Sold is linked to the order. `InventoryStageLog` rows are written.
- A buyback received becomes an acquired InventoryUnit (extend the existing lifecycle test).

**Buyback (`BuybackStatus`: requested → agent_assigned → inspected → offer_final → accepted|rejected → paid → received; cancelled)**
- Questionnaire answers adjust the price. The floor price is respected (exists; keep it).
- Inspection re-quote up and down. Customer rejects → cancelled, and the device return is noted.
- Payout (`PayoutStatus`): pending → processing → paid; failed → retry; reversed; manual. Covers `PayoutStatusPoll`.
- KYC/ID upload: MIME and size allow-list, private disk, served only through a signed URL to owner, office staff or the assigned agent.

**Scrap (`ScrapStatus`: requested → scheduled → agent_assigned → collected → paid → delivered → processed → certificate_issued; cancelled)**
- Actual weights entered by the agent recalculate the payout from the booked rate. Decide booked versus current rate, document it, and test it.
- Minimum weight or amount rule, if configured.
- The certificate (`CertificateType` recycling or data_destruction) can only be issued for a processed pickup, and the PDF downloads.
- Business quote (`BusinessQuoteStatus`) full flow, and enquiry types.

**AMC (`AmcStatus`)**
- A plan purchase via payable checkout activates the contract. `ScheduleAmcVisits` builds the visits. Visit check-in OTP wrong or right. Report PDF.
- An expired contract blocks new visits. `SendAmcExpiryReminders` fires at the right days. Renewal extends the dates.

**Accounts & engagement**
- OTP: resend cooldown, lockout after too many attempts, expiry.
- Address CRUD, default address, pincode serviceability.
- Account data export and deletion request.
- Reviews: only a buyer after delivery can review; admin moderates; only approved reviews show.
- Partner application approve or reject (`PartnerApplicationStatus`). Does approving create a staff user with the right role? Implement or document it.
- Notifications: for each status change that should notify, assert `SendNotificationJob` is dispatched with the right template and channel (`NotificationChannel`), and a `NotificationLog` row is written. Missing template → logged, no crash.

## 5. Unit tests (only 3 files today)

Add `tests/Unit/` tests for the pure logic in:
- PricingService (model + city → model → default fallback)
- BuybackPricingService
- Scrap payout calculation
- Coupon calculation
- Reward points (earn, redeem cap 50%, reversal)
- GST/Money helpers
- BookingCapacityService
- ServiceabilityService
- CodeGenerator

Use data providers for the boundaries: 0, the limit, limit+1, rounding at .5 paise.

## 6. API (`/api/v1`, behind `API_ENABLED`)

Extend `ApiV1Test`, `ApiStaffTest` and `ApiExtrasTest` so **every** API route has success, 401, 403, 404, 422 and 429 cases, plus a JSON structure assertion. `ApiGateTest` keeps returning 404 when the API is disabled. Leave the intentional unowned-job claim in `Api\RepairBookingController` as it is, and test it.

## 7. E2E gaps (Playwright, desktop + mobile)

Add specs for the journeys that are missing today:
- Online payment with the fake gateway, including success and failure-then-retry (current E2E uses COD only).
- Customer **rejects** a repair quote.
- Order cancel, then return request.
- Admin: full repair lifecycle to delivered. Create and edit a product. Refund an order. Approve a review.
- Technician: update status and upload a photo.
- Agent: complete a scrap pickup with weights; do a buyback inspection re-quote.
- AMC purchase and visit.
- Warranty claim from the account page.

Keep staff logins under 5 per minute per spec (Filament throttle): log in once per role per file.

## 8. Code quality & performance

- Run the whole suite with `preventLazyLoading` and fix any N+1 problems that show up in Filament tables (eager-load the relations each table uses).
- Add indexes for every foreign key and every filter or sort column used in tables and `ProductBrowser`, with a migration.
- Move any business logic sitting in controllers or Livewire components into the Services.
- Remove the default `tests/Feature/ExampleTest.php` and `tests/Unit/ExampleTest.php` if they're trivial.
- Get coverage if a driver is available (`pest --coverage`), aiming for at least 85% on `app/Services`, `app/Policies`, `app/Models` and `app/Http`. Record the numbers.

## 9. Finish the partial items (PROGRESS P11.1, P11.3)

- **P11.1:** in a scratch directory outside the repo, run `git clone`, then `cp .env.example .env`, `composer install`, `npm ci && npm run build`, `key:generate`, `migrate --seed` on a fresh database, and the full suite. Fix every problem you hit, and make README's Installation section match exactly.
- **P11.3:** run `tests/e2e/screenshots.spec.ts`, look at every image in `storage/screenshots/`, fix the layout and empty-state problems you find, then recapture.

## 10. Staging, docs and the final report

- Redeploy staging (Hostinger, no SSH: `deploy/hostinger-setup.sh` through cron; it never re-seeds a non-empty database). Confirm:
  - the `schedule:run` cron job runs, the heartbeat is fresh, and `/sitemap.xml` is generated
  - the CSP includes Cashfree
  - every public route returns 200, `.env` returns 403, and `vendor` and `storage` are blocked
  - `noindex` is set
- Update README, ADMIN_GUIDE (including the deletion rules from Section 2 and the owner content checklist), STAFF_GUIDE, GO_LIVE and PROGRESS.
- Run `composer run build-release`.
- Write `FINAL_REPORT.md` with:
  - each section's result and its commit hash
  - test counts (unit, feature, E2E) and coverage
  - Lighthouse and axe results
  - the bugs found and fixed
  - staging status
  - the human-only blockers: live keys (Razorpay/Cashfree, SMS, WhatsApp, Shiprocket, payouts), real photos and prices, legal review, and running `app:purge-demo-data --force` before launch

---

**Start with Section 1 (verify the fix and extend it to parts and stock movements), then do Sections 2 → 10 in order. Don't stop and don't ask. Record blockers and keep going until everything is done.**
