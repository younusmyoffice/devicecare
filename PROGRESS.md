# PROGRESS

Status: ✅ done and verified · 🟡 partial · ⛔ not built

_Last updated: 2026-11-28_

## Phase 0 — Foundation ✅
Git, Laravel 12, MySQL, Filament 4, Livewire 3, Tailwind 4, Pest, Pint, Larastan, state files, money/codes/settings, OTP auth, three panels, public layout and SEO components.

## Phase 1 — MVP ✅
Locations and serviceability; device catalogue with price matrix; repair booking wizard; repair operations (status guard, quote link, job card, invoice, warranty, rating); technician panel; public tracking; shop catalogue and product pages; scrap rates, household wizard and business quotes; content and city pages; notification system with log/mail drivers.

## Phase 2 — Commerce & operations ✅
Cart with guest merge, coupons, wishlist, compare; checkout with Razorpay + COD, unit reservation, expiry command; orders with shipping/refunds and GST invoice; customer account area; buyback questionnaire → inspection → payout → inventory intake; agent panel with scoped queries and weighing flow; refurbishment pipeline and list-for-sale; spare parts and stock; moderated reviews and review requests; dashboard widgets, reports page and GST CSV export.

## Phase 3 — B2B, growth and scale
| Item | Status | Notes |
| --- | --- | --- |
| Business accounts and bulk quotes | ✅ | GSTIN fields, quote workflow, certificate issuance |
| Certificates + QR verification | ✅ | Recycling and data-destruction PDFs, `/verify/{number}` |
| AMC | ✅ | Plans, purchase flow, contracts in account, expiry reminder command |
| Programmatic SEO | ✅ | Repair model pages, city/area pages, JSON-LD, sitemap, robots |
| Blog | ✅ | Posts, categories, related posts, SEO |
| Partner onboarding | ✅ | Application form and admin review |
| Referral + rewards | ✅ | Referral capture on signup, code sharing, points statement, points redemption at checkout (1 point = ₹1, cap 50%) |
| Localisation | ✅ | `lang/hi.json` (515 keys), locale middleware, EN/हिं switcher. Every public page, Livewire and shared component string is wrapped in `__()` and translated; account pages verified in both locales |
| REST API v1 | ✅ | 40 routes, Sanctum OTP, catalog/products/repair/buyback/scrap/cart/orders/account/tracking, resources, docs, tests |
| Hardening | ✅ | Security headers, rate limiters, upload validation, activity log, backup schedule, indexes, cache |
| Deployment kit | ✅ | `deploy.sh`, Supervisor config, cron, `.env.production.example`, GitHub Actions CI |

## Phase 4 — Production Readiness
| Item | Status | Notes |
| --- | --- | --- |
| P4.1 Filament relationship selects | [x] | Every FK field uses a searchable, preloaded relationship select with a human-readable label (time slots, repair codes, serial numbers); missing relations added (`NotificationLog::user`, `WarrantyClaim::user`, `ProductUnit::order`, `User::referrer`) |
| P4.2 Razorpay web checkout | [x] | checkout.js on `/checkout/pay`, server order creation, signature verification, webhook with replay-safe paid/failed/refund handling; works with TEST keys, fake gateway in local |
| P4.3 Edge-case test coverage 150+ | [x] | **319 tests / 633 assertions**: slot capacity, pincode, quote rejection, cancellation, COD limit, stock/unit reservation, webhook replay, coupon expiry, buyback floor, scrap rates, 219 panel authorization checks |
| P4.4 Production safety | [x] | fixed OTP and fake gateways restricted to local/testing, production boot guard for payment/SMS/WhatsApp/shipping keys, no demo users seeded in production, `app:create-admin` command |
| P4.5 Manual-QA crawl | [x] | Browser QA at desktop and 390px mobile. Fixed: missing Filament assets (unstyled panels), blocked Google Fonts CSP, invalid `m-recycle` icon, literal `\u2192` escapes, config-only brand phone, raw FK columns in tables. Panels verified with searchable selects and dashboard widgets |
| P4.6 Docs, gates, final commit | [x] | README (Razorpay testing, production checklist, server/intl note), BLOCKERS B1/B3/B7/B10 updated, all gates green |

## Phase 5 — Cashfree payments and payouts
| Item | Status | Notes |
| --- | --- | --- |
| P5.1 Cashfree PG driver | [x] | Server-side order creation (PG API 2023-08-01), JS SDK v3 checkout, authoritative status fetch before paid, HMAC-SHA256(timestamp+body) webhook verification, replay-safe paid/failed/refund handling, sandbox/production base URLs |
| P5.2 Gateway selection | [x] | Admin Settings page toggles Razorpay/Cashfree; checkout lets the customer choose; repair quotes, AMC contracts and business quotes pay through `/pay/{type}/{code}`; payments store the gateway and refunds use the capturing gateway |
| P5.3 Payout gateways | [x] | `PayoutGateway` with Cashfree Payouts, RazorpayX, Manual and Fake drivers; beneficiary validation, idempotent send, retry, status webhook + scheduled polling, audit log, PDF receipt, duplicate guard |
| P5.4 Tests | [x] | 15 new tests: order create, verify success/pending, webhook valid/invalid/replay, refund, gateway switching, payout manual/fake/retry/webhook/receipt permissions |
| P5.5 Docs | [x] | README sandbox keys, test cards/UPI, webhook URLs, payout setup; `.env.example` entries |

## Phase 6 — Remaining features & admin data tools
| Item | Status | Notes |
| --- | --- | --- |
| P6.1 AMC completion | [x] | `amc:schedule-visits` builds visit calendars from plan frequency and assigns technicians; check-in issues a sign-off OTP, completion validates it and stores checklist/photos/notes; technician AMC resource, PDF visit report, customer visit history + report links, renewal quotation paid through the payable checkout |
| P6.2 Bulk import/export | [x] | Admin Bulk data page: CSV/XLSX templates, dry-run validation report per row, import for 14 catalogue datasets with FK resolution by slug, CSV + XLSX exports; operational exports (orders, repairs, pickups, payouts, GST) |
| P6.3 Bulk media upload | [x] | ZIP or multi-file upload mapped by SKU, GD WebP conversion, per-photo alt text (`photo_alts`), skipped-file report |
| P6.4 Branding settings | [x] | Admin Branding page: logo, favicon, OG image, colours, business name/address/GSTIN/phone/WhatsApp/emails, social links, store locations with map + hours; consumed by site meta, PDFs, emails and schema |
| P6.5 Branded emails + preview | [x] | Branded HTML transaction email (logo, colours, contact footer) for every mail notification; template preview action renders mail and SMS/WhatsApp bodies with sample data |
| P6.6 Admin QoL | [x] | Global search on orders/repairs/products/users/parts/units (codes, phones, SKUs, serials, IMEI); filters persisted in session; CSV/XLSX export on list pages; staff city scoping on repairs, scrap pickups and buyback requests |

## Phase 7 — Launch hardening
| Item | Status | Notes |
| --- | --- | --- |
| P7.1 Go-live checklist | [x] | `php artisan app:go-live-check`: env/debug/key/HTTPS/URL, database + pending migrations, queue + failed jobs, scheduler heartbeat, writable storage, mail transport, gateway keys, messaging drivers, demo users/default passwords, backup freshness, sitemap, policy pages. Non-zero exit on failures; `--allow-demo` for staging. Tested in `ProductionReadinessTest` |
| P7.2 Deployment kit | [x] | `.env.staging.example`, `public_html.htaccess` for Hostinger shared hosting, staging middleware (noindex + HTTP basic auth via `APP_STAGING_*`), VPS `deploy.sh`, queue/worker + cron instructions in README |
| P7.3 Optional infrastructure | [x] | Every service is env-gated with a safe default: Redis cache/queue (`CACHE_STORE`, `QUEUE_CONNECTION`), S3/R2 media (`MEDIA_DISK`, `AWS_*`), Meilisearch (`SCOUT_DRIVER`, Product is searchable with database/collection fallback), Sentry (`ERROR_REPORTING_DRIVER` + `SENTRY_LARAVEL_DSN`, logs when the SDK or DSN is absent) |
| P7.4 Backups | [x] | `backup:run --only-db` nightly, `backup:clean`, `backup:monitor` daily, mail notifications on failure/unhealthy, `BACKUP_DISKS` (local or s3), restore procedure documented in README |
| P7.5 Security review | [x] | IDOR regression tests for orders, repairs, invoices and addresses; rate limits on OTP/login/webhooks; signed/expiring document links; upload MIME/size validation; `SecurityHeaders` CSP/HSTS; staging basic auth in constant-time compare |
| P7.6 Performance | [x] | Index review: every hot query (repair status/technician/slot, orders, products price/stock, scrap status, buyback status, notifications) is covered by an index from the original migrations. API product detail is cached 10 minutes. Product, cart and blog images now carry `loading`/`decoding` and intrinsic `width`/`height` (CLS). `preventLazyLoading` is intentionally not enforced globally (see DECISIONS) because Filament panels legitimately lazy-load relations. Lighthouse was not measured — this machine has no Lighthouse CLI/Chrome automation, recorded in README and BLOCKERS |
| P7.7 Legal pages & data rights | [x] | Privacy (DPDP rights + grievance officer), terms, refunds, warranty, shipping, cancellation, e-waste and buyback terms seeded; essential-only cookie banner (no tracking cookies); `/account/data-export` JSON download; `/account/delete-request` records deletion with audit log |

## Phase 8 — PWA, install and web push
| Item | Status | Notes |
| --- | --- | --- |
| P8.1 Manifest + icons | [x] | Dynamic `/manifest.webmanifest` from branding (name, colours, icons, three shortcuts), 192/512 PNG icons, apple-touch icon, theme-color |
| P8.2 Service worker + offline | [x] | `public/sw.js` caches the public shell only; admin, account, cart, checkout, pay, API, webhook and payout paths are never cached; network-first navigation with `/offline` fallback; versioned cache cleanup on activate |
| P8.3 Install prompt + update notice | [x] | Dismissible install banner driven by `beforeinstallprompt` (hidden when already installed), service-worker update event (`app-update-available`) for the update notice |
| P8.4 Web push | [x] | VAPID env-gated (`VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY`); subscription endpoint per user/device, key endpoint, unsubscribe, push/notificationclick handlers in the service worker, opt-in on the profile page; logs instead of sending when keys are absent |

## Phase 9 — Mobile app and API v1 — ⚠️ Removed (scope change, see Phase 10)

_Phase 9 was built and shipped, then removed in Phase 10: the PWA replaced the native Flutter app. The API v1 code and tests remain, now gated behind `API_ENABLED`._
| Item | Status | Notes |
| --- | --- | --- |
| P9.1 API additions | [x] (device tokens removed in P10.2) | payment init/verify for Razorpay **and** Cashfree (order create also accepts Cashfree now), notifications list, reviews, AMC contracts, plus the staff endpoints. Covered by `ApiExtrasTest` (5 tests) and `ApiStaffTest` (6 tests) |
| P9.2 API docs | [x] | `docs/api.md`: payments for both gateways, devices/notifications/reviews/AMC and the full staff-mode table |
| P9.3 Flutter app | ❌ removed in P10.1 | Was `mobile/`: Riverpod, go_router (4-tab shell), dio with Sanctum token in secure storage, English + Hindi (`l10n/strings.dart`), OTP login, home, catalogue/search/sort, product, cart + coupons, checkout with COD/Razorpay/Cashfree, orders, repair booking wizard with live price matrix, tracking timeline, buyback quote + pickup, scrap rate card + pickup, account (summary, AMC, addresses, notifications, language), branded theme. `test/models_test.dart` covers parsing and en/hi string parity |
| P9.4 Staff mode | [x] (API only from P10) | `/api/v1/staff/*`: scoped jobs, status transitions validated by the repair state machine, multipart photo upload, AMC visits with check-in + customer OTP sign-off, scrap weighing and payout. Flutter staff screens: job list (active/today), job detail with status chips/photos/timeline, visits, pickups with weigh + pay dialogs. Customers and non-assigned staff get 403 (`ApiStaffTest`) |

## Phase 10 — Scope change: web app + PWA only
| Item | Status | Notes |
| --- | --- | --- |
| P10.1 Remove Flutter app and push-token code | [x] | Delete `mobile/`, every reference, FCM/APNs code; keep web push |
| P10.2 Gate API v1 behind `API_ENABLED` | [x] | Default false → 404; tests enable it; drop `device_tokens` via new migration; docs |
| P10.3 PWA as the app | [x] | Branding manifest, maskable icons, Android + iOS install, offline, update notice, install sections, staff panel PWAs |
| P10.4 Docs and phase closure | [x] | PROGRESS/DECISIONS/BLOCKERS/README rewritten for web-only scope |

## Phase 11 — Web app completion & real-browser verification
| Item | Status | Notes |
| --- | --- | --- |
| P11.1 Fresh-clone install test | [~] | Verified in place and by booting the release zip; a literal `git clone` install has not been run |
| P11.2 Playwright E2E suite | [x] | `npm run test:e2e`: guest (including Hindi booking), customer, staff, operations (admin product/coupon/assign/deliver/refund, technician photo close-out, agent payout and buyback re-quote, store manager) and PWA offline; desktop + mobile, each on a fresh `devicecare_e2e` DB and its own server (:8898) |
| P11.3 Visual & UX review | [~] | 22 pages × 375/768/1440 captured in storage/screenshots with automated horizontal-overflow assertions; fixed dark-hero heading colour and low-contrast text. Full human review of every image not done |
| P11.4 Content completeness | [x] | No placeholders; unique titles/meta/canonical/OG (SeoMetaTest); Hindi complete, enforced by HindiCoverageTest |
| P11.5 Accessibility | [x] | `tests/e2e/a11y.spec.ts` wires axe-core and fails serious/critical violations; 29 checks per viewport green (storefront, account, checkout, legal, skip-link) |
| P11.6 Performance & SEO measurement | [x] | `npm run lighthouse`: all targets met (scores in README); LocalBusiness + Product JSON-LD added |
| P11.7 Documents & notifications check | [x] | DocumentRenderTest: invoices, job card, quotation, certificates, AMC report, branded email; quotation PDF now downloadable; job-card route fixed |
| P11.8 Security re-check | [x] | CustomerIsolationTest (repairs, orders, invoices, buyback, addresses, payments, export, headers); technicians limited to their own job cards |
| P11.9 Handover documentation | [x] | ADMIN_GUIDE.md, STAFF_GUIDE.md, GO_LIVE.md |
| P11.10 Deployment package | [x] | `composer run build-release` → storage/releases/devicecare-*.zip (31 MB). Unzipped clean and booted on a fresh database: `migrate --seed`, 351 routes, 15 key pages 200, hashed CSS served, no fatal errors; key never ships. Fixed while booting it: `.env.production.example` quoted values containing spaces (the file previously failed to parse), build no longer ships a `storage/logs/*.log`, and the footer/login policy links now point at real slugs (`privacy-policy`, `refund-policy`, `warranty`) |

## Final verification
| Check | Result |
| --- | --- |
| `migrate:fresh --seed` | ✅ |
| Tests (`./bin/php vendor/bin/pest`) | ✅ 450 passed, 1983 assertions (strict lazy-loading on; API, staff mode, permissions, audit log, scheduler, state machines, purge and rate limits) |
| Pint | ✅ |
| PHPStan level 5 | ✅ no errors |
| `npm run build` | ✅ |
| Internal link crawl | ✅ 72 unique links from 20 pages, 0 non-2xx |
| Blade cache | ✅ |
| Route crawl (F.3) | ✅ `RouteSmokeTest`: every public page, catalog/model/repair pages, all admin resource index/create screens, technician/agent panels, guest redirects |
| Lifecycles (F.2) | ✅ repair, online + COD order, buyback→listed, scrap→paid→certificate, business quote |
| F.4 `app:go-live-check` | ✅ covered by `ProductionReadinessTest` in a simulated production environment; outstanding items are real credentials only (BLOCKERS) |
| F.4 README | ✅ features, gateways, staging, backups, PWA, Lighthouse scores, install-from-scratch |
| F.5 final commit | ✅ |

## Known gaps
1. Hindi covers all 468 public view strings plus navigation, footer and account copy (see BLOCKERS B4).
2. Polymorphic columns (`payable_id`, `reviewable_id`, `certifiable_id`) still render as raw ids by design (B7).
3. No live Razorpay/Cashfree/Shiprocket/SMS credentials; fake drivers active (B3, B10).
4. Media files are placeholders (B11).
5. Staging site and legal sign-off are human-only items (B15, B16).
6. Lighthouse not measured — no CLI available (B14).
## Phase 12 — End-to-end completion audit
| Item | Status | Notes |
| --- | --- | --- |
| P12.1 Audit & coverage matrix | [x] | `AUDIT.md`: inventory of 351 routes / 56 resources / 62 models / 22 enums, module × capability matrix, gaps, evidence |
| P12.2 Permission matrix | [x] | `PermissionAwareResource` map for all 50 admin resources (closed by default), `users.manage` + `finance.manage`, page/widget gates, roles UI for super admins only, last-super-admin guards. `PermissionMatrixTest` (6 roles × 14 URLs, abilities, panels) |
| P12.3 Admin audit trail | [x] | `AuditServiceProvider` logs staff create/update/delete with before/after, secrets stripped; `AuditLogTest` |
| P12.4 Filament CRUD tests | [x] | `FilamentCrudTest`: create/edit/validation for products, categories, coupons; permission-denied create |
| P12.5 Scheduler | [x] | `sitemap:generate` command added (was scheduled but missing); `ScheduleTest` asserts every scheduled task, every custom command, heartbeat and static sitemap |
| P12.6 State machines | [x] | `StateMachineTest`: every allowed and disallowed transition for repair, order, scrap and buyback |
| P12.7 Production seeder | [x] | `ProductionSeeder` (roles, permissions, settings, the eight publishable policy drafts flagged for legal review, no users); `ProductionSeederTest` |
| P12.8 N+1 prevention | [x] | `Model::preventLazyLoading()` outside production; violations fixed |
| P12.9 Coverage measurement | [~] | No `xdebug`/`pcov` on this PHP build — B17 |
| P12.10 Factories for every model | [x] | Nine factories cover the commerce, repair, scrap, buyback and AMC lifecycles, each with a state per status; `tests/Feature/FactoryTest.php` proves every state and cast. Lookup tables stay seeder-driven |
| P12.11 Release boot verification | [x] | `devicecare-6c8def3.zip` unzipped into a clean folder, fresh DB, `ProductionSeeder`, served: 355 routes, 14 key pages 200, no PHP errors. Caught and fixed the missing policy pages on a production seed |
| P12.12 Gates | [x] | Pest 451/1997, Pint 667 files, PHPStan L5, `npm run build`, E2E desktop 62 / mobile 60+2 skipped, Lighthouse (3-run medians) home 100 · listing 99 · product 100 · repair 99 · scrap 100 |
