# Project Plan — Device Repair, Refurbished Laptop Store & E-Waste Collection Platform

> Working name: **[Your Brand]** (replace everywhere)
> Market: India (₹, GST, Razorpay, WhatsApp-first, city-based service)
> Document version: 1.0 — 23 Nov 2026

---

## Table of Contents
1. [Business Overview](#1-business-overview)
2. [Reference Sites & What We Borrow](#2-reference-sites--what-we-borrow)
3. [User Roles](#3-user-roles)
4. [Tech Stack Decision](#4-tech-stack-decision)
5. [System Architecture](#5-system-architecture)
6. [Sitemap & Pages](#6-sitemap--pages)
7. [Module Specifications & User Flows](#7-module-specifications--user-flows)
8. [Admin Panel](#8-admin-panel)
9. [Database Design](#9-database-design)
10. [Third-Party Integrations](#10-third-party-integrations)
11. [Notifications Matrix](#11-notifications-matrix)
12. [UI / Design Guidelines](#12-ui--design-guidelines)
13. [SEO & Marketing](#13-seo--marketing)
14. [Security & Compliance](#14-security--compliance)
15. [Project Folder Structure](#15-project-folder-structure)
16. [Development Workflow](#16-development-workflow)
17. [Build Phases & Timeline](#17-build-phases--timeline)
18. [Testing Plan](#18-testing-plan)
19. [Hosting & Deployment](#19-hosting--deployment)
20. [Launch Checklist](#20-launch-checklist)
21. [Post-Launch & Growth](#21-post-launch--growth)
22. [Estimated Running Costs](#22-estimated-running-costs-approx-india-per-month)
23. [Open Decisions](#23-open-decisions)

---

## 1. Business Overview

One platform, four revenue streams:

| # | Service | Customer gets | Business earns from |
|---|---|---|---|
| 1 | **Repair** (laptop, MacBook, mobile, tablet) | Doorstep / pickup / walk-in repair, live tracking, warranty | Service charge + parts margin |
| 2 | **Buy refurbished & second-hand laptops** | Graded, tested laptops with warranty | Sale margin |
| 3 | **Sell your old device** (buyback) | Instant price estimate, free pickup, instant payment | Feeds stock for #2 (refurbish & resell) or #4 (scrap) |
| 4 | **E-waste / scrap collection** | Doorstep pickup, transparent rates, recycling certificate | Scrap resale margin, corporate disposal fees |

Plus **B2B**: AMC (annual maintenance contracts) for offices, bulk laptop sales/rentals, corporate e-waste with compliance documents.

**The loop:** Buyback → Refurbish → Sell. What can't be refurbished → parts or scrap. This connection is the core business advantage, and the system must track a device through this lifecycle.

---

## 2. Reference Sites & What We Borrow

| Site | Idea to borrow |
|---|---|
| scrapuncle.com | Public scrap **rate list** (₹/kg, ₹/piece), 3-step pickup flow, instant payment at doorstep, household vs business split, testimonials |
| zolopik.com | E-waste **quote form** (type + city), compliance trust signals (CPCB/SPCB, certificates, data wiping), city & area SEO pages, drop-off centres |
| selsmart.in | **Sell old device** with instant price + free pickup + instant cash |
| techbuddyonsite.in | **Doorstep laptop repair "starting ₹299"** — price-led headline |
| errorkart.com | City selector, 30-day service warranty, "approval before repair", AMC & enterprise services, floating WhatsApp |
| doorstephub.com | Location picker, service category grid, "How it works" in 3 steps, "Become a Partner" for technicians, real-time tracking |
| ifixit.com | Device category grid, repair guides/blog (SEO), spare parts store (later phase) |

---

## 3. User Roles

| Role | Access |
|---|---|
| **Guest** | Browse, see prices/rates, start a booking (login via OTP at final step) |
| **Customer** | Book repairs, buy laptops, sell devices, request scrap pickup, track everything, download invoices/certificates, wishlist, addresses |
| **Business Customer** | Everything above + bulk e-waste requests, AMC contract view, GST invoices, compliance certificates |
| **Technician** | Mobile-friendly panel: assigned repair jobs, update status, add diagnosis & quote, upload photos, collect payment |
| **Pickup Agent** | Assigned pickups (scrap & buyback), record weights/items, verify device condition, pay customer, upload photos |
| **Store / Inventory Manager** | Products, stock, refurbishment pipeline, orders & shipping |
| **Admin / Owner** | Everything + reports, rates, pricing rules, staff, settings |

Implemented with **spatie/laravel-permission** (roles + permissions).

---

## 4. Tech Stack Decision

### 4.1 Options compared

| Criteria | **Laravel (PHP)** ✅ | WordPress + WooCommerce | Next.js + Node | Django (Python) |
|---|---|---|---|---|
| Fits custom flows (repair tracking, buyback, scrap weighing, staff panels) | ★★★★★ | ★★ (plugin patchwork) | ★★★★★ | ★★★★ |
| Speed to build admin panel | ★★★★★ (Filament) | ★★★★ | ★★ | ★★★★ (Django admin) |
| SEO (server-rendered pages) | ★★★★★ | ★★★★★ | ★★★★ | ★★★★ |
| Cheap Indian hosting (Hostinger, shared/VPS) | ★★★★★ | ★★★★★ | ★★★ | ★★★ |
| Your existing setup (XAMPP/PHP) | ★★★★★ | ★★★★ | ★★ | ★★ |
| Hiring developers in India | ★★★★★ | ★★★★★ | ★★★★ | ★★★ |
| Long-term scaling & mobile app API | ★★★★★ | ★★ | ★★★★★ | ★★★★ |

### 4.2 Recommendation: **Laravel** — yes, go with it.

Reasons:
- The business is **workflow-heavy** (status pipelines, assignments, quotes, weighing, payouts). WordPress would need 10+ plugins that don't talk to each other.
- **Filament** gives a professional admin panel in days, not weeks.
- Works on your current **XAMPP** machine and on **Hostinger** (cheap).
- The same backend later serves a **mobile app** through an API (Laravel Sanctum).

### 4.3 Final stack

| Layer | Choice |
|---|---|
| Language | PHP 8.3+ |
| Framework | **Laravel** (latest stable LTS-style release) |
| Frontend (public site) | **Blade + Livewire 3 + Alpine.js + Tailwind CSS** — server-rendered for SEO, interactive booking wizards without a separate SPA |
| Admin & staff panels | **Filament** (v4) — separate panels: `/admin`, `/technician`, `/agent` |
| Database | **MySQL 8** (or MariaDB 10.6+) |
| Cache / Queue | Database queue to start → **Redis** when on VPS |
| Search & filters | MySQL full-text first → **Meilisearch** (Laravel Scout) later |
| File storage | Local disk → **Cloudflare R2 / AWS S3** for product & job photos |
| Auth | Phone **OTP login** (customers), email + password (staff) |
| Payments | **Razorpay** (UPI, cards, netbanking, COD flag), RazorpayX/UPI payouts later |
| Messaging | **WhatsApp Business API** (via Interakt / AiSensy / Gupshup / Meta Cloud API), SMS via **MSG91** (DLT-registered templates), email via SMTP/Brevo |
| Maps | Google Maps Places autocomplete + pincode serviceability table |
| PDFs | **barryvdh/laravel-dompdf** or Spatie Browsershot (invoices, job cards, certificates) |
| Images | **spatie/laravel-medialibrary** (resizing, WebP) |
| Roles | **spatie/laravel-permission** |
| Audit log | **spatie/laravel-activitylog** |
| SEO | **artesaos/seotools** or custom meta component + **spatie/laravel-sitemap** |
| Backups | **spatie/laravel-backup** |
| Monitoring | Laravel Pulse / Telescope (dev), Sentry (errors) |
| Version control | Git + GitHub (private repo) |
| CI/CD | GitHub Actions → deploy to server |

---

## 5. System Architecture

```
                ┌────────────────────────────────────────────┐
  Customers ──► │  Public Website (Blade + Livewire)         │
  (mobile web)  │  Home · Repair · Shop · Sell · E-Waste     │
                └──────────────┬─────────────────────────────┘
                               │
 Technicians ──► /technician ──┤
 Pickup Agents ─► /agent ──────┤     ┌───────────────────────┐
 Admin ────────► /admin ───────┼────►│  Laravel Application  │
                               │     │  Services / Actions   │
 Mobile App (later) ─► /api ───┘     │  Events & Jobs (queue)│
                                     └──────┬────────────────┘
                                            │
         ┌──────────────┬──────────────┬────┴─────────┬──────────────┐
         ▼              ▼              ▼              ▼              ▼
      MySQL        Redis/Queue    File Storage    Razorpay     WhatsApp/SMS/Email
                                  (S3/R2)        (webhooks)    (notifications)
```

Key design rules:
- **Domain modules**: Repair, Shop, Buyback, Scrap, Catalog (devices), Customers, Payments, Notifications.
- Every status change fires an **Event** → listeners send notifications + write a status log.
- All money values stored in **paise (integer)** to avoid rounding errors.
- Every job/order/request has a human-friendly code: `RPR-24001`, `ORD-24001`, `SEL-24001`, `SCR-24001`.

---

## 6. Sitemap & Pages

### 6.1 Public website

```
/
├── /repair
│   ├── /repair/laptop
│   ├── /repair/macbook
│   ├── /repair/mobile
│   ├── /repair/tablet
│   ├── /repair/data-recovery
│   ├── /repair/{brand}                 e.g. /repair/laptop/dell
│   ├── /repair/{brand}/{model}         price list per model (SEO)
│   └── /repair/book                    booking wizard
├── /laptops                            shop listing + filters
│   ├── /laptops/refurbished
│   ├── /laptops/second-hand
│   ├── /laptops/brand/{brand}
│   ├── /laptops/under-{price}
│   └── /laptops/{slug}                 product detail
├── /cart · /checkout · /order/{code}/thank-you
├── /sell                               sell your device (buyback)
│   └── /sell/{category}/{brand}/{model}  instant quote wizard
├── /e-waste
│   ├── /e-waste/household
│   ├── /e-waste/business               corporate quote form
│   ├── /e-waste/data-destruction
│   └── /e-waste/schedule-pickup
├── /scrap-rates                        public rate list (by city)
├── /business                           AMC, bulk purchase, rentals, corporate e-waste
├── /track                              track by booking code + phone
├── /locations/{city}                   city landing pages
│   └── /locations/{city}/{area}        area pages (SEO)
├── /blog · /blog/{slug}                repair tips & guides
├── /become-a-partner                   technician / pickup agent sign-up
├── /about · /contact · /faq · /reviews
└── /warranty · /return-policy · /privacy · /terms · /shipping-policy
```

### 6.2 Customer account (`/account`)
Dashboard · My Repairs · My Orders · My Sell Requests · My Pickups · Invoices & Certificates · Addresses · Wishlist · Profile

### 6.3 Panels
- `/admin` — Owner/manager (Filament)
- `/technician` — Technician jobs (Filament, mobile-optimised)
- `/agent` — Pickup agent jobs (Filament, mobile-optimised)

### 6.4 Homepage section order
1. Top bar: 📍 city picker · phone · WhatsApp
2. Header + menu
3. **Hero**: "Repair, Buy, Sell or Recycle Your Devices" + 4 CTA tiles
4. Trust strip: customers served · Google rating · warranty · authorised recycler
5. Service category grid (Laptop, MacBook, Mobile, Tablet, Data Recovery, E-Waste, AMC)
6. Repair "How it works" (3 steps) + "starting ₹299" prices
7. Featured refurbished laptops (carousel)
8. Sell-your-device banner with quick estimate
9. Popular scrap rates → "See full rate list"
10. Household vs Business section
11. Why choose us (warranty, approval-before-repair, verified technicians, data safety)
12. Testimonials + Google reviews
13. Cities & areas served
14. FAQ
15. Final CTA + footer + floating WhatsApp button

---

## 7. Module Specifications & User Flows

### 7.1 Device Catalog (shared foundation)
Used by Repair, Sell and Shop.

- **Categories**: Laptop, MacBook, Mobile, Tablet, Desktop, Printer…
- **Brands**: Dell, HP, Lenovo, Apple, Asus, Acer, Samsung, Xiaomi…
- **Models**: per brand + category, with image, release year, specs (JSON)
- **Problems / Services**: Screen replacement, Battery, Keyboard, Motherboard, OS install, Water damage, Charging port, Data recovery…
- **Price matrix**: `model × service → price (min–max)`, with fallback to `category × service` default price.

### 7.2 Repair Module

**Booking flow (wizard, Livewire):**
1. Select **device type** → **brand** → **model** (searchable; "I don't know my model" option)
2. Select **problem(s)** → shows estimated price range per problem
3. Choose **service mode**: Doorstep repair · Pickup & drop · Walk-in at store
4. Enter **address/pincode** → serviceability check
5. Choose **date & time slot** (slots configurable per city, capacity-limited)
6. Phone **OTP verification** (creates account silently)
7. Optional: add notes, photos of damage, coupon
8. Confirmation → booking code `RPR-xxxxx` + WhatsApp confirmation

**Status pipeline:**
```
Booked → Technician Assigned → On the way / Picked Up → Diagnosed
  → Quote Sent → (Customer Approves | Rejects)
  → Repair In Progress → Quality Check → Ready → Delivered / Completed → Closed
  (also: Cancelled, On Hold – waiting for part)
```

**Key features:**
- **Approval before repair**: technician sends a final quote; customer approves on a link (WhatsApp) — no work without approval.
- **Job card** PDF with device condition, accessories received, photos (before/after).
- Inspection/diagnosis charge (configurable, waived if repair approved).
- Parts used are deducted from **parts inventory**.
- **Warranty** per job (e.g. 30/90 days) with warranty claim flow linked to the original job.
- Payment: online (Razorpay link) or cash/UPI collected by technician (recorded in panel).
- Customer rating after completion.
- Public **/track** page (code + phone).

### 7.3 Shop Module (Refurbished & Second-hand Laptops)

**Product fields:** title, brand, model, condition type (Refurbished / Second-hand / Open-box), **grade** (A+ / A / B / C with clear definitions), processor, generation, RAM, storage (type + size), screen size & resolution, GPU, battery health %, OS, warranty months, accessories included, cosmetic notes, photos (real unit photos), price, MRP, stock qty, **serial number(s)** (unit-level tracking), SKU.

**Listing filters:** brand, condition, grade, price range, processor, RAM, storage, screen size, usage (student / office / gaming / design), in-stock.

**Product page:** gallery, key specs, **condition report** (what's tested: 40-point checklist), battery health, warranty badge, EMI info, delivery estimate by pincode, "Buy now", "Ask on WhatsApp", similar laptops, reviews.

**Checkout flow:** Cart → Login (OTP) → Address → Delivery option (shipping / store pickup) → Payment (Razorpay / COD with limit / partial advance) → Order placed → invoice (GST) emailed + WhatsApp.

**Order statuses:** Placed → Confirmed → Packed → Shipped (tracking no.) → Delivered → (Return Requested → Returned → Refunded).

**Extras:** coupons, wishlist, compare (up to 3), 7-day replacement policy, EMI via Razorpay.

### 7.4 Sell / Buyback Module

**Flow:**
1. Select device → brand → model (and variant: RAM/storage)
2. **Condition questionnaire** (each answer adjusts price):
   - Does it power on? Screen condition? Body dents? Battery OK? Keyboard/touch working? Charger available? Bill available? Age?
3. Show **instant price estimate** (range)
4. Pickup address + slot + OTP
5. Agent visits → inspects with same checklist in agent panel → **final price**
6. Customer accepts → payment (UPI/cash) → device moves to **Refurbishment Inventory**
7. Customer declines → request closed (optional visit fee rule)

**Pricing engine:** `base_price(model, variant)` minus deductions per answer (fixed ₹ or %), with floor price. Admin edits base prices and deduction rules.

**Statuses:** Requested → Agent Assigned → Inspected → Offer Final → Accepted/Rejected → Paid → Received at Warehouse.

### 7.5 E-Waste / Scrap Module

**A) Household pickup**
1. Select items from categories (Laptop, Mobile, TV, Fridge, AC, Battery, UPS, Cables, Printers, Copper, Iron, Paper…) or upload photos
2. Approximate quantity / weight
3. Address + slot + OTP
4. Agent visits → **weighs/counts** each item in agent panel → amount auto-calculated from current **rate list** for that city
5. Customer paid instantly (UPI/cash) → digital receipt
6. Optional free gift / reward points

**B) Business / corporate e-waste**
1. Quote form: company name, GSTIN, contact, city, item list / upload excel, approx quantity, data-destruction needed?
2. Admin sends quotation (PDF) → accepted → pickup scheduled (vehicle)
3. After processing: **Recycling certificate**, **Data destruction certificate** (with serial numbers), weight slip — all downloadable in business account
4. Supports annual collection contracts

**Rate list:** item, unit (kg / piece), price per city, last updated; shown publicly on `/scrap-rates` with note "rates may vary".

**Statuses:** Requested → Scheduled → Agent Assigned → Collected (weighed) → Paid → Delivered to Warehouse → Processed → Certificate Issued.

### 7.6 Refurbishment & Inventory (internal)
Tracks each physical unit (by serial number) through:
```
Acquired (buyback / bulk purchase / trade-in)
  → Testing → Refurbishing (parts used, cost) → Quality Check
  → Listed for Sale → Sold
  or → Parts Harvest → Scrap
```
- Records **purchase cost + refurbishment cost** → shows **profit per unit**.
- Spare parts inventory (screens, batteries, keyboards, RAM, SSD…) with stock alerts.

### 7.7 Business / B2B Module
- **AMC plans** (per device/month), enquiry form → contract record, scheduled visits, contract expiry reminders.
- **Bulk laptop purchase / rental** enquiry → quotation PDF.
- Business accounts with GSTIN → GST invoices with company details.

### 7.8 Location & Serviceability
- Cities → Areas → **Pincodes** table with flags: repair_doorstep, pickup_drop, scrap_pickup, buyback, delivery.
- City picker stored in session/cookie; prices, slots and scrap rates can differ by city.

### 7.9 Content & Marketing Module
Blog (categories, tags, authors), FAQs per page, testimonials, banners/offers, city/area landing page content, coupon codes, referral codes (phase 3).

### 7.10 Partner Onboarding
`/become-a-partner` form (technician / pickup agent / store partner) → admin review → approve → staff account created with role.

---

## 8. Admin Panel

**Dashboard widgets:** today's repairs / pickups / orders, revenue today & month, pending quotes awaiting approval, low-stock parts, unassigned jobs, conversion chart, top-selling laptops.

**Menus:**
- **Repairs**: jobs (kanban + table), assign technician, quotes, warranty claims
- **Shop**: products, units/serials, orders, returns, coupons, reviews
- **Buyback**: requests, pricing matrix, deduction rules
- **Scrap**: pickups, rate list (per city), business quotes, certificates
- **Inventory**: refurbishment pipeline, spare parts, suppliers, purchase entries
- **Catalog**: categories, brands, models, services, price matrix
- **Customers**: customers, business accounts, addresses
- **Staff**: technicians, agents, schedules, partner applications
- **Locations**: cities, areas, pincodes, time slots & capacity
- **Content**: pages, blog, FAQs, testimonials, banners, SEO meta
- **Finance**: payments, refunds, payouts to customers (buyback/scrap), invoices, expenses
- **Reports**: sales, repairs by type/technician, buyback margin, scrap kg collected, GST report, technician performance
- **Settings**: business info, GSTIN, invoice series, payment keys, WhatsApp/SMS templates, tax rates, policies

**Technician panel:** Today's jobs · Job detail (customer, address with Maps link, device, problem) · Update status · Add diagnosis + parts + quote · Upload before/after photos · Collect payment · Customer signature/OTP on delivery.

**Agent panel:** Today's pickups · Inspection checklist (buyback) · Item weighing entry (scrap) · Auto-calculated payout · Mark paid · Photos · Customer OTP confirmation.

---

## 9. Database Design

### 9.1 Core tables

| Table | Key columns |
|---|---|
| `users` | id, name, phone (unique), email, password (staff), type (customer/business/staff), gstin, company_name, city_id, is_active |
| `addresses` | id, user_id, label, line1, line2, landmark, area_id, pincode, lat, lng, is_default |
| `cities` / `areas` / `pincodes` | id, name, slug, city_id, area_id, pincode, service flags (json/booleans) |
| `time_slots` | id, city_id, service_type, day_of_week, start, end, capacity |

### 9.2 Catalog

| Table | Key columns |
|---|---|
| `device_categories` | id, name, slug, icon |
| `brands` | id, name, slug, logo |
| `device_models` | id, category_id, brand_id, name, slug, image, year, specs (json) |
| `services` | id, category_id, name, slug, description, warranty_days |
| `service_prices` | id, service_id, device_model_id (nullable), city_id (nullable), min_price, max_price |

### 9.3 Repair

| Table | Key columns |
|---|---|
| `repair_jobs` | id, code, user_id, device_model_id, device_details (serial, color, password_note), service_mode, address_id, slot_date, slot_id, technician_id, status, diagnosis, quote_amount, approved_at, inspection_fee, total, payment_status, warranty_until, rating, notes |
| `repair_job_services` | id, repair_job_id, service_id, price |
| `repair_job_parts` | id, repair_job_id, part_id, qty, cost, price |
| `repair_status_logs` | id, repair_job_id, status, note, changed_by, created_at |
| `warranty_claims` | id, repair_job_id, issue, status |

### 9.4 Shop

| Table | Key columns |
|---|---|
| `products` | id, slug, title, brand_id, device_model_id, condition_type, grade, specs (cpu, gen, ram, storage, screen, gpu, os), battery_health, warranty_months, price, mrp, is_active, is_featured, seo fields |
| `product_units` | id, product_id, inventory_unit_id, serial_no, status (available/reserved/sold) |
| `carts` / `cart_items` | user/session, product_id, qty |
| `orders` | id, code, user_id, address snapshot, subtotal, discount, shipping, tax, total, payment_method, payment_status, status, courier, tracking_no |
| `order_items` | id, order_id, product_id, product_unit_id, price, tax |
| `coupons` | code, type, value, min_order, usage_limit, valid_from/to |
| `reviews` | id, user_id, reviewable_type/id, rating, comment, is_approved |

### 9.5 Buyback

| Table | Key columns |
|---|---|
| `buyback_base_prices` | id, device_model_id, variant, base_price, floor_price |
| `buyback_questions` | id, category_id, question, type |
| `buyback_answers_options` | id, question_id, label, deduction_type (fixed/percent), deduction_value |
| `buyback_requests` | id, code, user_id, device_model_id, variant, answers (json), estimated_price, final_price, agent_id, address_id, slot, status, payout_method, paid_at |

### 9.6 Scrap / E-Waste

| Table | Key columns |
|---|---|
| `scrap_items` | id, name, category, unit (kg/piece), icon |
| `scrap_rates` | id, scrap_item_id, city_id, rate, effective_from |
| `scrap_pickups` | id, code, user_id, type (household/business), address_id, slot, agent_id, status, estimated_amount, final_amount, payout_method, paid_at |
| `scrap_pickup_items` | id, pickup_id, scrap_item_id, qty_estimated, qty_actual, rate, amount |
| `business_quotes` | id, code, user_id, details (json), attachment, quoted_amount, status |
| `certificates` | id, certifiable_type/id, type (recycling/data_destruction), number, file, issued_at |

### 9.7 Inventory & Finance

| Table | Key columns |
|---|---|
| `inventory_units` | id, source_type (buyback/purchase/trade_in), source_id, device_model_id, serial_no, purchase_cost, refurb_cost, stage, grade, notes |
| `inventory_stage_logs` | id, unit_id, stage, note, by |
| `parts` | id, name, sku, compatible_models (json), stock, min_stock, cost, price |
| `suppliers` / `purchases` | supplier details, purchase entries |
| `payments` | id, payable_type/id, gateway, gateway_id, amount, method, status, raw (json) |
| `payouts` | id, payable_type/id, amount, method (upi/cash/bank), reference, paid_by |
| `invoices` | id, number, invoiceable_type/id, gst breakdown, pdf_path |
| `amc_contracts` | id, user_id, plan, devices_count, start, end, amount, status |

### 9.8 System
`otp_codes`, `notifications`, `activity_log`, `media`, `settings`, `pages`, `posts`, `faqs`, `testimonials`, `banners`, `partner_applications`, `roles/permissions` (spatie).

---

## 10. Third-Party Integrations

| Purpose | Service | Notes |
|---|---|---|
| Payments | Razorpay | Checkout, payment links (repair quote), webhooks, refunds, EMI |
| Payouts (later) | RazorpayX / Cashfree Payouts | Automated UPI payouts for buyback & scrap |
| OTP & SMS | MSG91 / 2Factor | **DLT registration** required in India (entity + templates) |
| WhatsApp | Meta Cloud API via Interakt / AiSensy / Gupshup | Pre-approved templates for status updates |
| Email | Brevo / Amazon SES / Hostinger SMTP | Invoices, certificates |
| Maps | Google Maps Platform | Address autocomplete, technician navigation link |
| Shipping | Shiprocket | Courier booking & tracking for laptop orders |
| Analytics | Google Analytics 4, Google Search Console, Meta Pixel | |
| Reviews | Google Business Profile | Link & embed reviews |
| Live chat (optional) | Tawk.to / WhatsApp widget | |

---

## 11. Notifications Matrix

| Event | Customer | Staff | Channel |
|---|---|---|---|
| Repair booked | ✅ confirmation + code | Admin alert | WhatsApp, SMS, Email |
| Technician assigned | ✅ name & ETA | Technician | WhatsApp |
| Quote sent | ✅ approve link | — | WhatsApp, SMS |
| Repair ready / delivered | ✅ + invoice | — | WhatsApp, Email |
| Order placed / shipped / delivered | ✅ | Store manager | WhatsApp, Email |
| Buyback request / offer final / paid | ✅ | Agent, Admin | WhatsApp |
| Scrap pickup scheduled / paid | ✅ receipt | Agent | WhatsApp |
| Certificate issued | ✅ download link | — | Email |
| Low parts stock | — | Admin | Email / panel |
| AMC expiry (30 days before) | ✅ | Admin | Email, WhatsApp |

All notifications sent through **queued jobs** with templates editable in admin.

---

## 12. UI / Design Guidelines

- **Mobile-first** (80%+ traffic will be mobile in India). Big tap targets, sticky bottom CTA bar on mobile (Call · WhatsApp · Book).
- Brand colours: one primary (e.g. trust blue or eco green), one accent for CTAs; separate tints per service (Repair / Shop / Sell / Recycle).
- Font: Inter / Poppins; icons: Heroicons / Lucide.
- Prices always visible ("Starting ₹299") — transparency is the main trust driver.
- Trust elements everywhere: warranty badges, verified technician, data-safety promise, real photos, Google rating.
- Fast: WebP images, lazy loading, page weight < 1.5 MB, LCP < 2.5s.
- Accessibility: proper contrast, labels on forms, keyboard navigation.
- Languages: English first; **Hindi / regional language** in phase 3 (Laravel localisation ready from day one).

Design deliverables before coding: wireframes → homepage + 3 key flows in Figma (or HTML mockup) → approval.

---

## 13. SEO & Marketing

**Technical SEO**
- Server-rendered pages, clean URLs, `sitemap.xml`, `robots.txt`, canonical tags
- Schema.org: `LocalBusiness`, `Product` (with price & availability), `Service`, `FAQPage`, `Review`, `BreadcrumbList`
- Open Graph tags for WhatsApp sharing previews

**Content SEO (big traffic driver for repair & scrap)**
- Programmatic pages: `/repair/laptop/dell/inspiron-15-3520` with model-specific prices
- City & area pages: "Laptop repair in Koramangala", "E-waste pickup in Whitefield"
- Blog: "Laptop battery replacement cost in 2026", "How to safely dispose of old laptops", "Refurbished vs second-hand"

**Local SEO**
- Google Business Profile per store/city, collect reviews after each completed job (automated WhatsApp review link)

**Marketing**
- Google Ads (repair & scrap pickup keywords), Meta ads (refurbished laptops for students)
- Referral codes, first-repair discount, free gift with scrap pickup
- Corporate outreach for AMC & e-waste (LinkedIn)

---

## 14. Security & Compliance

**Application security**
- HTTPS everywhere, Laravel CSRF, validation on every input, rate limiting on OTP & forms
- Staff panels: strong passwords + **2FA** for admin
- Role-based permissions; technicians see only their own jobs
- Uploaded files validated (type/size), stored outside public root
- Razorpay webhook signature verification
- Daily automatic backups (DB + files) to off-site storage, tested restore
- Activity log for all admin changes (prices, payouts, statuses)

**Legal / business compliance (India)**
- **GST** registration & GST-compliant invoices
- **E-Waste (Management) Rules, 2022**: register/partner with a **CPCB/SPCB-authorised recycler or dismantler**; keep collection records; display authorisation on site only if genuinely held
- **DPDP Act 2023** (data protection): privacy policy, consent for data, data deletion requests
- **Data wiping** policy for buyback devices (customer data destroyed, certificate on request)
- Second-hand goods: record seller ID proof (Aadhaar/PAN copy) and bill where possible to avoid buying stolen devices; IMEI check for phones
- TRAI **DLT** registration for SMS
- Policies: Terms, Privacy, Refund/Return, Warranty, Shipping, Cancellation (required by Razorpay)

---

## 15. Project Folder Structure

```
app/
├── Actions/               # single-purpose business actions (BookRepair, FinalizeBuyback…)
├── Enums/                 # RepairStatus, OrderStatus, ScrapStatus, Grade…
├── Events/ Listeners/     # status changes → notifications & logs
├── Filament/
│   ├── Admin/             # admin panel resources
│   ├── Technician/        # technician panel
│   └── Agent/             # pickup agent panel
├── Http/
│   ├── Controllers/       # public pages, webhooks, API
│   └── Middleware/
├── Livewire/              # booking wizards, filters, cart, sell quote
├── Models/
├── Notifications/         # WhatsApp, SMS, Mail channels
├── Services/              # PricingService, BuybackPricing, ScrapCalculator, Razorpay, WhatsApp
└── Support/               # helpers, code generators
database/
├── migrations/ seeders/ factories/
resources/
├── views/
│   ├── layouts/ components/
│   ├── pages/ repair/ shop/ sell/ ewaste/ account/
│   └── pdf/               # invoice, job card, certificate templates
├── css/ js/
routes/
├── web.php  api.php  webhooks.php
tests/
├── Feature/ Unit/
```

---

## 16. Development Workflow

1. **Local**: XAMPP (PHP 8.3+, MySQL) or **Laravel Herd** (recommended on Mac) + Composer + Node.js
2. Git branches: `main` (production) · `develop` (staging) · `feature/*`
3. Environments: Local → **Staging** (staging.yourdomain.com, password-protected) → Production
4. Coding standards: Laravel Pint (formatting), Larastan (static analysis), Pest (tests)
5. Every feature: migration → model → service/action → admin resource → public UI → tests
6. Secrets only in `.env` on the server (never committed)

---

## 17. Build Phases & Timeline

> Estimates assume **1 full-stack developer** (+ a designer part-time). With 2 developers, reduce by ~35–40%.

### Phase 0 — Discovery & Design (Week 1–2)
- [ ] Finalise brand name, logo, colours, domain
- [ ] Confirm cities/pincodes for launch
- [ ] Collect real data: repair price list, scrap rate list, first 20–50 laptops with photos
- [ ] Register business requirements: GST, Razorpay account, WhatsApp Business, SMS DLT
- [ ] Wireframes → UI design for Home, Repair booking, Product list/detail, Sell, Scrap pickup, Account
- [ ] Sign-off on this plan

### Phase 1 — MVP (Week 3–8) 🚀 *Go live*
**Foundation (W3)**
- [ ] Laravel project setup, Git, Tailwind, Livewire, Filament, roles, OTP login
- [ ] Layouts, header/footer, city picker, settings
- [ ] Catalog: categories, brands, models, services, price matrix + seeders

**Repair (W4–5)**
- [ ] Repair booking wizard, slots, serviceability by pincode
- [ ] Admin: jobs, assignment, status updates, quote + approval link
- [ ] Track page, WhatsApp/SMS notifications (basic templates)
- [ ] Job card & invoice PDF

**Shop – catalog mode (W6)**
- [ ] Products with specs, grades, photos, filters, product page
- [ ] "Buy on WhatsApp" / "Reserve" enquiry + COD order (simple checkout)

**Scrap (W7)**
- [ ] Public scrap rate list (per city)
- [ ] Household pickup request form + admin scheduling
- [ ] Business e-waste quote form

**Content & launch (W8)**
- [ ] Home, About, Contact, FAQ, policies, 3–5 city pages
- [ ] SEO basics (meta, sitemap, schema), GA4, Search Console
- [ ] Testing, deploy to production, Google Business Profile

### Phase 2 — Full Commerce & Operations (Week 9–14)
- [ ] Razorpay checkout, payment links, webhooks, refunds
- [ ] Cart, coupons, wishlist, compare, order tracking, Shiprocket
- [ ] Customer account dashboard (repairs, orders, pickups, invoices)
- [ ] **Sell/Buyback** module with pricing engine & questionnaire
- [ ] **Technician panel** & **Agent panel** (mobile), weighing entry, payout recording
- [ ] Refurbishment inventory pipeline & spare parts stock
- [ ] GST invoices, reports (sales, repairs, scrap, buyback margin)
- [ ] Reviews & automated Google review requests

### Phase 3 — B2B, Growth & Scale (Week 15–22)
- [ ] Business accounts, AMC contracts, bulk quotes, rentals
- [ ] Recycling & data-destruction certificates
- [ ] Programmatic SEO pages (brand/model repair prices, area pages), blog
- [ ] Partner onboarding (become a partner)
- [ ] Referral & reward points
- [ ] Automated UPI payouts, Meilisearch, Redis, S3 storage
- [ ] Multi-language (Hindi/regional)
- [ ] REST API (Sanctum) → **Mobile app** (Flutter or React Native) for customers & staff

### Timeline summary

| Phase | Weeks | Outcome |
|---|---|---|
| 0 – Discovery & Design | 1–2 | Approved designs & data ready |
| 1 – MVP | 3–8 | **Live website** taking repair bookings, laptop enquiries, scrap pickups |
| 2 – Commerce & Ops | 9–14 | Online payments, buyback, staff panels, inventory |
| 3 – B2B & Growth | 15–22 | Corporate services, SEO scale, app-ready API |

---

## 18. Testing Plan

- **Automated (Pest)**: pricing calculations (repair, buyback deductions, scrap totals), status transitions, coupon rules, payment webhook handling, permissions (technician can't see others' jobs)
- **Manual QA checklist** per flow on real phones (Android Chrome, iPhone Safari) and desktop
- **Payment testing** with Razorpay test mode (success, failure, refund, webhook retry)
- **Notification testing** for each template
- **Performance**: Lighthouse score ≥ 85 on mobile; test with 3G throttling
- **Security**: OTP brute-force limits, file upload checks, admin 2FA, `APP_DEBUG=false` in production
- **UAT**: owner + 1 technician + 1 agent run real jobs on staging for 1 week before launch

---

## 19. Hosting & Deployment

| Stage | Hosting | Why |
|---|---|---|
| MVP (Phase 1) | **Hostinger Business / Cloud Startup** (PHP 8.3, MySQL, SSH, Git, cron) | Cheap, enough for early traffic |
| Growth (Phase 2+) | **VPS** (Hostinger KVM 2 / DigitalOcean / AWS Lightsail, Mumbai region) with Laravel Forge or Ploi | Redis, queue workers (Supervisor), better performance |

**Deployment steps**
1. Point domain DNS → server; enable SSL (Let's Encrypt)
2. `git pull` → `composer install --no-dev --optimize-autoloader` → `npm run build` → `php artisan migrate --force` → `php artisan optimize`
3. Cron: `* * * * * php artisan schedule:run`
4. Queue worker (Supervisor on VPS; cron-based `queue:work --stop-when-empty` on shared hosting)
5. Cloudflare in front (CDN, DDoS protection, caching static assets)
6. Daily backups + uptime monitoring (UptimeRobot) + error tracking (Sentry)

---

## 20. Launch Checklist

- [ ] All policies published (Terms, Privacy, Refund, Warranty, Shipping, Cancellation)
- [ ] Razorpay live keys + webhook URL verified
- [ ] WhatsApp & SMS templates approved
- [ ] Real prices, rates, products and photos loaded
- [ ] Pincodes and time slots configured
- [ ] Staff accounts created & trained (technician/agent panels)
- [ ] GA4, Search Console, Meta Pixel, sitemap submitted
- [ ] Google Business Profile verified
- [ ] Favicon, OG images, 404/500 pages
- [ ] Backups running & restore tested
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, strong admin passwords + 2FA
- [ ] Test one real booking, order, buyback and scrap pickup end-to-end

---

## 21. Post-Launch & Growth

- Weekly review: bookings, conversion by page, drop-off step in wizards, top search terms
- Add model-wise repair price pages for the most searched models
- Collect reviews after every job (target 100+ Google reviews in 3 months)
- Expand cities by adding pincodes & slots (no code change needed)
- Monthly: update scrap rates & buyback base prices
- Later: mobile app, franchise/partner model, spare parts online store, extended warranty plans

---

## 22. Estimated Running Costs (approx., India, per month)

| Item | Cost |
|---|---|
| Domain | ~₹1,000/year |
| Hosting (shared → VPS) | ₹300–₹2,500 |
| WhatsApp API (provider fee + per-conversation) | ₹1,000–₹3,000+ |
| SMS / OTP | ~₹0.15–0.25 per SMS |
| Razorpay | ~2% per transaction |
| Google Maps API | Free tier usually enough at start |
| Email (Brevo free tier / SES) | ₹0–₹500 |
| Cloudflare | Free |
| Sentry / UptimeRobot | Free tiers |

*(Prices change — verify before purchase.)*

---

## 23. Open Decisions

| # | Question | Options | Status |
|---|---|---|---|
| 1 | Brand name & domain | — | ⏳ |
| 2 | Launch city / pincodes | — | ⏳ |
| 3 | Scrap model | Pay customers per kg / free collection / paid corporate disposal / all | ⏳ |
| 4 | E-waste authorisation | Own CPCB/SPCB authorisation or partner with authorised recycler | ⏳ |
| 5 | Laptop sales in MVP | Online payment from day 1 or enquiry + COD first | ⏳ |
| 6 | Mobile repair scope | Doorstep, store-only or pickup | ⏳ |
| 7 | Tech stack | **Laravel + Livewire + Filament + MySQL** (recommended) | ✅ Recommended |
| 8 | Design | Figma mockups or HTML clickable mockup first | ⏳ |
| 9 | Team | Solo developer / hire / agency | ⏳ |

---

**Next step:** answer the open decisions → build the homepage + repair booking mockup → start Phase 1 setup.
