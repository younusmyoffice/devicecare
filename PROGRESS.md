# PROGRESS

Status: ✅ done and verified · 🟡 partial · ⛔ not built

_Last updated: 2026-11-23_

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
| P7.6 Performance | [ ] | Pending: query/index review, lazy-loading audit, response caching for public catalogue pages, Lighthouse run |
| P7.7 Legal pages & data rights | [x] | Privacy (DPDP rights + grievance officer), terms, refunds, warranty, shipping, cancellation, e-waste and buyback terms seeded; essential-only cookie banner (no tracking cookies); `/account/data-export` JSON download; `/account/delete-request` records deletion with audit log |

## Phase 8 — PWA, install and web push
| Item | Status | Notes |
| --- | --- | --- |
| P8.1 Manifest + icons | [x] | Dynamic `/manifest.webmanifest` from branding (name, colours, icons, three shortcuts), 192/512 PNG icons, apple-touch icon, theme-color |
| P8.2 Service worker + offline | [x] | `public/sw.js` caches the public shell only; admin, account, cart, checkout, pay, API, webhook and payout paths are never cached; network-first navigation with `/offline` fallback; versioned cache cleanup on activate |
| P8.3 Install prompt + update notice | [x] | Dismissible install banner driven by `beforeinstallprompt` (hidden when already installed), service-worker update event (`app-update-available`) for the update notice |
| P8.4 Web push | [x] | VAPID env-gated (`VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY`); subscription endpoint per user/device, key endpoint, unsubscribe, push/notificationclick handlers in the service worker, opt-in on the profile page; logs instead of sending when keys are absent |

## Phase 9 — Mobile app and API v1
| Item | Status | Notes |
| --- | --- | --- |
| P9.1 API additions | [ ] | Pending: device tokens, notifications, reviews, AMC, payment init/verify for both gateways |
| P9.2 API docs | [ ] | Pending |
| P9.3 Flutter app | [ ] | Pending (codename `devicecare_mobile`, Riverpod, go_router, dio, English + Hindi) |
| P9.4 Staff mode | [ ] | Pending |

## Final verification
| Check | Result |
| --- | --- |
| `migrate:fresh --seed` | ✅ |
| Tests (`./bin/php vendor/bin/pest`) | ✅ 319 passed, 633 assertions |
| Pint | ✅ |
| PHPStan level 5 | ✅ no errors |
| `npm run build` | ✅ |
| Blade cache | ✅ |
| Route crawl (F.3) | ✅ public pages, all admin resource index/create screens, technician/agent panels |
| Lifecycles (F.2) | ✅ repair, online + COD order, buyback→listed, scrap→paid→certificate, business quote |
| F.4 README | ✅ updated |
| F.5 final commit | ✅ |

## Known gaps
1. Hindi covers all 468 public view strings plus navigation, footer and account copy (see BLOCKERS B4).
2. Generated Filament forms for secondary resources still use raw FK inputs for some models (B7).
3. No live Razorpay/Shiprocket/SMS credentials; fake drivers active (B10).
4. Media files are placeholders (B11).