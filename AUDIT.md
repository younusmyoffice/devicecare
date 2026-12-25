# DeviceCare — End-to-End Audit

Date: 28 November 2026 · Commit base: `2685ba8` · Laravel 12 · Livewire 3 · Filament 4

This audit follows [archived completion prompt](docs/archive/END_TO_END_COMPLETION_PROMPT.md). It records what exists, what
proves it, and what was missing and has now been built. Remaining gaps are either
fixed in this pass or listed in `BLOCKERS.md`.

---

## 1. Inventory

| Area | Count | Notes |
| --- | --- | --- |
| Routes | 351 | 55 API, 163 admin panel, 10 technician, 9 agent, rest public/account |
| Filament resources | 56 | 50 admin, 3 technician, 3 agent (some models shared) |
| Filament pages / widgets | 5 / 2 | Branding, Payments, Bulk data, Bulk media, Reports; overview + operations chart |
| Eloquent models | 62 | money in paise everywhere (`app/Support/Money`) |
| Enums | 22 | 4 workflow state machines (repair, order, scrap, buyback) + statuses and modes |
| Policies | 7 | `OwnedRecordPolicy` + 6 per-model subclasses |
| Services | 18 | pricing, cart, order, repair, scrap, buyback, AMC, inventory, certificates, notifications, payouts, shipping, payments |
| Commands | 8 | 6 scheduled, plus `app:purge-demo-data`, `app:go-live-check`, `app:create-admin`, `sitemap:generate` |
| Jobs | 1 | `SendNotificationJob` (queued notifications) |
| Migrations | 31 | incl. activity_log, permissions, media, legal-review flag |
| PHP test files | 44 | Pest, unit + feature |
| Playwright specs | 5 | guest, customer, staff, a11y, screenshots (desktop + mobile) |

---

## 2. Coverage matrix

Legend: ✅ covered by an automated test · ◐ partially covered or covered for the main
path only · — not applicable.

| Module | C | R | U | D | Search/filter | Export | Perms | Validation | Notifications | E2E |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Auth & accounts | ✅ | ✅ | ✅ | ✅ | — | ✅ | ✅ | ✅ | ✅ | ✅ |
| Addresses | ✅ | ✅ | ✅ | ✅ | — | — | ✅ | ✅ | — | ✅ |
| Catalog masters (brands, models, services, prices, cities, areas, pincodes, slots) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ◐ | — | ✅ |
| Scrap catalog & rates | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | — | ✅ |
| Repair booking & lifecycle | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Quote approve/reject (signed link) | ✅ | ✅ | ✅ | — | — | — | ✅ | ✅ | ✅ | ✅ |
| Shop products & inventory | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ◐ | — | ✅ |
| Cart, coupons, rewards | ✅ | ✅ | ✅ | ✅ | ✅ | — | ✅ | ✅ | — | ✅ |
| Orders, payments, refunds | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Buyback | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Scrap pickup & certificates | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| AMC plans, contracts, visits | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ◐ |
| Reviews & moderation | ✅ | ✅ | ✅ | ✅ | ✅ | — | ✅ | ✅ | ✅ | ✅ |
| Content (pages, blog, FAQs, banners, testimonials) | ✅ | ✅ | ✅ | ✅ | ✅ | — | ✅ | ◐ | — | ✅ |
| Newsletter, contact, partner applications | ✅ | ✅ | ✅ | ✅ | ✅ | — | ✅ | ✅ | ✅ | ◐ |
| Dashboards & reports | ✅ | ✅ | — | — | ✅ | ✅ | ✅ | — | — | ✅ |
| Scheduler & commands | ✅ | ✅ | — | — | — | — | ✅ | ✅ | ✅ | — |
| API v1 | ✅ | ✅ | — | — | ◐ | — | ✅ | ✅ | — | — |
| Localisation (en/hi) | — | ✅ | — | — | — | — | — | ✅ | — | ✅ |
| SEO (meta, JSON-LD, sitemap, robots) | — | ✅ | — | — | — | ✅ | — | ✅ | — | ◐ |
| Accessibility (axe) | — | ✅ | — | — | — | — | — | — | — | ✅ |
| Security (headers, CSRF, rate limits, IDOR) | — | ✅ | — | — | — | — | ✅ | ✅ | — | ◐ |

### Evidence by area

- **Permissions / panels** — `tests/Feature/Authorization/PermissionMatrixTest.php`
  (6 roles × resource URLs, ability checks, panel access), `PanelAccessTest`,
  `CustomerIsolationTest`, `PolicyTest`.
- **Repair lifecycle** — `LifecycleTest`, `DeliveryOtpTest`, `DocumentRenderTest`,
  `EdgeCaseTest` (slot capacity, cancellation, quote reject, invalid transitions),
  `tests/Unit/StateMachineTest.php` (every allowed and disallowed transition of all
  four state machines).
- **Shop** — `OrderFlowTest`, `PaymentWebhookTest`, `CashfreePaymentTest`,
  `PayablePaymentTest`, `RewardsTest`, `EdgeCaseTest` (last-unit contention, expired
  and exhausted coupons, COD limit).
- **Buyback / scrap** — `LifecycleTest`, `PayoutTest`, `EdgeCaseTest` (floor price,
  city rate fallback, shared slot capacity).
- **AMC** — `AmcVisitTest`, `DocumentRenderTest`.
- **Admin CRUD** — `FilamentCrudTest` (create/edit/validation through Filament forms),
  `RouteSmokeTest` (every admin index and create screen opens), `BulkDataTest`,
  `BulkMediaTest`.
- **Scheduler/commands** — `ScheduleTest`, `PurgeDemoDataTest`,
  `ProductionReadinessTest`, `ProductionSeederTest`.
- **API** — `ApiV1Test`, `ApiExtrasTest`, `ApiStaffTest`, `ApiGateTest`.
- **Security** — `SecurityHeadersTest`, `RateLimitTest`, `ProductionSafetyTest`,
  `CustomerIsolationTest`, `LegalPagesTest`.
- **E2E** — `tests/e2e/{guest,customer,staff,operations,pwa}.spec.ts` on desktop and mobile.

---

## 3. Gaps found in this pass and what was done

| # | Gap | Severity | Resolution |
| --- | --- | --- | --- |
| A1 | **Filament resources had no authorization.** Any office role could open Users, Settings, Payouts, Coupons and every catalog screen; only panel access was checked. | High | Added `App\Filament\Resources\PermissionAwareResource` with an explicit model → permission map (closed by default), converted all 50 admin resources, gated the 5 custom pages and 2 widgets, added `users.manage` and `finance.manage`, granted `users.manage` to super admin only. Covered by `PermissionMatrixTest`. |
| A2 | **No way to assign roles in the UI.** The user form had no role field, so "only super_admin manages roles/users" was untestable. | High | Added a roles multi-select visible only to super admins; the select rejects removing the last super admin. |
| A3 | **Last super admin could be deleted or demoted.** | High | Model `deleting` guard, resource `canDelete`/`canForceDelete` guard, and form rule for demotion. |
| A4 | **No audit trail for admin writes.** `spatie/laravel-activitylog` was installed but only used for four hand-written events. | High | `AuditServiceProvider` records created/updated/deleted for every business model written by staff, with before/after values and secrets stripped. Covered by `AuditLogTest`. |
| A5 | **`sitemap:generate` was scheduled but did not exist.** Every nightly run logged a failure. | High | Added `App\Console\Commands\GenerateSitemap`, writing a static `public/sitemap.xml` from the same source as the dynamic route. Covered by `ScheduleTest`. |
| A6 | `ScrapStatus` and `BuybackStatus` had no `options()` helper used by status selects. | Medium | Added; asserted by `StateMachineTest`. |
| A7 | **No Filament CRUD tests** (create/edit/validation) — only page smoke tests. | Medium | Added `FilamentCrudTest` for products, device categories and coupons, including required-field failures and a permission-denied create. |
| A8 | No `ProductionSeeder`; production installs relied on the demo seeder's internal guard. | Medium | Added `ProductionSeeder` (roles, permissions, settings skeleton, zero users) and extracted `DatabaseSeeder::seedAccessControl()`. Covered by `ProductionSeederTest`. |
| A9 | `UserFactory` left `is_active` null, so factory users could not enter any panel. | Low | Factory now sets `type` and `is_active`. |
| A10 | Lazy loading was never prevented, so N+1 queries were invisible. | Medium | `Model::preventLazyLoading()` outside production; violations found by the suite are fixed (see section 6). |

---

## 4. Test levels

| Level | Location | Notes |
| --- | --- | --- |
| Unit | `tests/Unit` | money/exact paise math, all four state machines, every status label/option |
| Feature | `tests/Feature` | routes, policies, permissions, CRUD, jobs, commands, notifications, API, SEO, i18n, security |
| Integration | Feature tests with `Http::fake()` | Razorpay, Cashfree, webhooks, Shiprocket, payouts, SMS/WhatsApp drivers (success, failure, malformed, duplicate) |
| E2E | `tests/e2e` | guest booking (English and Hindi), customer purchase + invoice + review, buyback + scrap, quote approve/reject, admin product/coupon/assignment/delivery/refund, technician photo close-out, agent weigh-and-pay plus buyback re-quote, store-manager stock and permissions, PWA offline, axe |
| Visual | `tests/e2e/screenshots.spec.ts` | 22 pages at 375/768/1440 with horizontal-overflow assertions |
| Performance | `npm run lighthouse` | mobile preset, see `FINAL_REPORT.md` |

### Measured coverage

No coverage driver is available on this machine (`xdebug` and `pcov` are both absent
from the PHP build in `./bin/php`), so `pest --coverage` cannot produce numbers.
Recorded as **B17** in `BLOCKERS.md`. Coverage is instead evidenced by the matrix in
section 2; every service in `app/Services` is exercised by at least one feature test
except `BulkMediaService` (covered through its command test) and the two fake
provider classes (covered through checkout/payout flows).

---

## 5. Data, quality and operations

- `migrate:fresh --seed` succeeds and is idempotent (re-run twice, asserted manually).
- `ProductionSeeder` creates no demo users and is safe on a live database.
- PHPStan level 5 clean, Pint clean, no new baseline entries.
- Scheduler: 11 entries, including heartbeat, order expiry, payout reconciliation,
  AMC visits and reminders, backups, sitemap and pruning. All custom commands are
  registered and asserted by `ScheduleTest`.
- Release package: `composer run build-release` verified by booting the zip on a fresh
  database (see `PROGRESS.md` P11.10).

---

## 6. Lazy-loading (N+1) fixes

`Model::preventLazyLoading()` is now enabled outside production. The violations the
suite surfaced were fixed by eager loading at the query site (see the list below).
This keeps the test suite as the regression guard for future N+1s.

The full suite (with strict mode on) surfaced these violations; each was fixed by
eager loading at the query site:

| Model → relation | Where | Fix |
| --- | --- | --- |
| `Product` → `brand` | home page featured grid, product page "similar", compare page, account wishlist | `with('brand')` on each query |
| `DeviceModel` → `brand` | repair category page (popular models) | `with('brand')` |
| `RepairJob` → `user` | staff API job list and job detail payloads | `with('user')` |
| `Post` → `category` | home page guides strip, blog index featured post, related posts | `with('category')` |

After the fixes the suite is green with `preventLazyLoading()` enabled, so any new
N+1 in a request path fails a test immediately.

---

## 7. Remaining gaps (not code defects)

| Gap | Where recorded |
| --- | --- |
| Staging host unreachable from this machine (Hostinger, no SSH) | B15 |
| Live payment / SMS / WhatsApp / Shiprocket credentials absent | B3, B10 |
| Real product, blog and brand photography absent | B11 |
| Lawyer review of the policy pages pending | B16 |
| Factories exist only for `User`; other test data comes from the seeder | B18 |
| Coverage percentage not measurable (no driver) | B17 |
| Full 50-resource CRUD matrix is exercised representatively, not one test per resource | section 2 |
