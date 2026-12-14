# mydeviceservice — Admin Guide

This guide is for the owner and the office team. Everything below happens in the admin panel at **`/admin`** (sign in with email + password).

The left menu is grouped as: **Repairs & Service · Shop · Buyback & Scrap · Customers & Growth · Finance · Locations · Content · Reports · Settings**.

---

## 1. First-time setup (do this once, in this order)

| Step | Where | What to do |
|---|---|---|
| 1 | Settings → **Branding** | Business name, logo, favicon, share image, brand colours, address, GSTIN, phone, WhatsApp number, support email, social links, store locations and opening hours. These appear on the website, invoices, certificates and emails. |
| 2 | Settings → **Payments & payouts** | Turn on Razorpay and/or Cashfree, set the COD limit, choose the payout method (Manual / Cashfree / RazorpayX). API keys go in the server `.env` file, not here. |
| 3 | Locations → **Cities, Areas, Pincodes** | Add every pincode you serve and tick which services work there (doorstep repair, pickup & drop, scrap pickup, buyback, delivery). |
| 4 | Locations → **Time slots** | Slots per city and service with a capacity (how many bookings fit in each slot). |
| 5 | Settings → **Bulk data** | Import your real price lists (see section 2). |
| 6 | Content → **Pages** | Check the policy pages (Terms, Privacy, Refund, Warranty, Shipping, Cancellation, E-waste, Buyback T&C). Have a lawyer review them. |
| 7 | Customers & Growth → **Users** | Create staff accounts and give each one a role (admin, store manager, technician, pickup agent). Staff can be limited to their cities. |

---

## 2. Bulk import and export (prices, rates, pincodes, products)

**Settings → Bulk data**

1. Choose the data type (for example *Service prices* or *Scrap rates*).
2. Click **Download template** to get a CSV with the right columns.
3. Fill it in Excel or Google Sheets and save it as CSV or XLSX.
4. Upload it with **Dry run** ticked first. You get a row-by-row report of what would change and any errors.
5. Fix any errors, then upload again without dry run.

Supported types: brands, device models, services, service prices, buyback base prices and deductions, scrap items and city rates, cities, areas and pincodes, time slots, products, inventory units, spare parts.

Each list page also has an **Export CSV** button. Orders, repairs, pickups, payouts and the GST report can all be exported.

**Product photos in bulk:** Settings → **Bulk media**. Upload a zip of images named by product SKU (for example `DC-LAP-0012-1.jpg`, `DC-LAP-0012-2.jpg`). They are attached to the matching products and converted to WebP automatically.

---

## 3. Daily work

### Repairs (Repairs & Service → Repair jobs)
1. New bookings arrive with status **Booked**. Open one and use **Assign technician**.
2. The technician diagnoses the device and sends a quote from their panel, or you can send it from here. The customer gets a WhatsApp/SMS link to **approve or reject** it. No work starts until it is approved.
3. Follow the status: In progress → Quality check → Ready. When it reaches **Ready**, the customer receives a delivery code, and the technician enters that code on handover.
4. Download the **job card** or **invoice** from the job page.
5. Warranty claims are under **Warranty claims** and are linked to the original job.

### Shop orders (Shop → Orders)
- **Confirm → Packed → Shipped** (add courier and tracking number) **→ Delivered**.
- Returns: open the order and use **Approve return**, then **Refund**. The refund goes back through the gateway that took the payment. COD refunds are recorded as manual.
- A GST invoice is created automatically and can be downloaded from the order.

### Adding a laptop for sale
- **From a buyback or purchase:** Buyback & Scrap → **Inventory units**. Move the unit through Testing → Refurbishing → QC, then click **List for sale**. That creates or attaches the product, and profit per unit is tracked.
- **Directly:** Shop → **Products → New**. Fill in the specs, grade, battery health, warranty and price, and upload real photos.

#### How to add a laptop step by step

1. Open **Shop → Products → New**. Enter the title, slug, brand, model, condition, grade, specs, warranty and description. Price and MRP are entered in **paise** (₹33,999 = 3399900). Start `stock_qty` at 0; it is recalculated from serial units.
2. In **Product photos**, upload up to eight real unit photos. The first photo is the primary image; drag to reorder. Images are stored on the public disk and resized to 1600px wide. Alt text is generated from the title. Use **Settings → Bulk media** when you need WebP conversion or many photos at once.
3. Save the product. In the Products list, use **Add serial unit** on that row (or the same action on the edit page). Enter the serial number, **purchase cost in paise**, supplier and acquired date. Repeat once for every physical unit. Each available serial unit increases stock; duplicate serials are rejected. If the supplier is missing, add it first under **Repairs & Service → Suppliers**; only active suppliers appear in the serial-unit form.
4. Use **Sync stock** after adding units, after a return is received, or whenever the count looks wrong. It sets stock to the number of serial units marked available. Never publish a stock number that is higher than the units you can actually ship.
5. Use **Publish** or **Unpublish** on the product row. The `is_active` switch on the edit form does the same thing. A sold-out product can stay published to show **Out of stock**; unpublish it if it should disappear from the catalogue.
6. Use **Internal note (not shown on the site)** for stock discrepancies, review status or staff instructions. It is visible only in the admin panel. Products loaded for staging review carry the note **staging review — not yet approved for production**.

To load many products at once, fill [docs/day-one/forms/inventory.csv](docs/day-one/forms/inventory.csv), run `./bin/php artisan catalog:validate-inventory`, then use **Settings → Bulk data → Products**. Upload with **Dry run** first, then import. Prices in the CSV are rupees; the validator converts them to paise. Add photos through **Bulk media**, then publish only rows with a counted quantity and approved photos.

### Buyback (Buyback & Scrap → Buyback requests)
Assign a pickup agent. The agent inspects the device, sets the final offer, and pays the customer when they accept. The device then appears in Inventory units.

### Scrap pickups (Buyback & Scrap → Scrap pickups)
Assign an agent. The agent weighs each item on site, the amount is calculated from that city's current rate, and the agent records the payout. Update rates under **Scrap rates**: give each new rate an *effective from* date and keep the old rates for history.

### Business e-waste and certificates
- **Business quotes:** price the quote and send it. The customer can accept and pay online.
- After processing, issue a **Certificate** (recycling or data destruction). Anyone can verify it at `/verify/{number}` or by scanning its QR code.

### AMC contracts (Repairs & Service → AMC contracts)
Create the contract from a plan. Visits are scheduled automatically from the contract's visit frequency and assigned to technicians. Expiry reminders go out 30 days before the end date.

### Payouts (Finance → Payouts)
All money paid out to customers for buyback and scrap is listed here. Failed online payouts can be retried, or marked as paid manually.

### Partners (Customers & Growth → Partner applications)
Review technician and agent applications from `/become-a-partner`. **Approve** creates their staff login.

---

## 3A. Roles and what each role can open

Every admin screen now checks a permission, not just "is signed in". **Customers & Growth → Users** and the roles selector are visible only to the **super admin** (the owner account, `admin@devicecare.in` in the demo data). Everything else follows this table:

| Permission | Opens | super_admin | admin | store_manager | technician | pickup_agent |
| --- | --- | --- | --- | --- | --- | --- |
| `users.manage` | Users, roles | ✅ | — | — | — | — |
| `settings.manage` | Settings, branding, payments, notification templates/logs | ✅ | ✅ | — | — | — |
| `finance.manage` | Payouts, reward transactions | ✅ | ✅ | — | — | — |
| `content.manage` | Pages, blog, FAQs, banners, testimonials, coupons, reviews, enquiries, contact messages, newsletter, partner applications | ✅ | ✅ | — | — | — |
| `catalog.manage` | Brands, device categories/models, services and prices, cities/areas/pincodes, time slots, products, inventory, parts, suppliers, purchases, scrap items/rates, buyback pricing, AMC plans, bulk data/media | ✅ | ✅ | ✅ | — | — |
| `repair.view` | Repair jobs, warranty claims, AMC contracts, parts | ✅ | ✅ | ✅ | technician panel only | — |
| `order.view` | Orders, invoices, payments | ✅ | ✅ | ✅ | — | — |
| `buyback.view` | Buyback requests | ✅ | ✅ | ✅ | — | agent panel only |
| `scrap.view` | Scrap pickups, business quotes, certificates | ✅ | ✅ | ✅ | — | agent panel only |
| `reports.view` | Business reports and dashboard widgets | ✅ | ✅ | ✅ | — | — |

The super admin can never be locked out: the account bypasses the permission checks, the last super admin cannot be deleted or have the role removed, and every panel action is written to the audit log (Admin → Settings → Notification logs shows messages; the audit trail lives in the `activity_log` table and is visible to developers).

## 4. Content and marketing
- **Content:** pages, blog posts, FAQs, testimonials, banners.
- **Reviews:** approve customer reviews before they appear on the site.
- **Coupons:** set a code, percentage or flat amount, minimum order, usage limit and dates.
- **Notification templates:** edit WhatsApp/SMS/email wording, with a live preview. WhatsApp and SMS template text must match what Meta and DLT approved.

## 5. Reports
**Reports** shows revenue, repairs by type and technician, orders, buyback margin, scrap kg collected, technician performance, and a GST report you can export as CSV.

## 6. Good habits
- Update scrap rates and buyback base prices every month.
- Ask every customer for a Google review. The system sends a review request when a job finishes.
- Never share admin logins. Give each staff member their own account and role.
- Check **Finance → Payments** against your Razorpay/Cashfree dashboard once a week.

## 7. Content checklist before launch
Replace every seeded placeholder before the site goes public:

- [ ] **Branding settings:** business name, logo, favicon, OG image, colours, GSTIN, address, phone, WhatsApp number, support/grievance emails, social links and store map/hours.
- [ ] **Catalogue:** every category, brand, model, service and model-wise price you actually offer; remove models you do not service.
- [ ] **Products:** real photos for every refurbished laptop, correct grade, battery health, warranty and serial-tracked stock.
- [ ] **Scrap rates:** this month's rate for every item and city, with an effective date.
- [ ] **Buyback prices:** base price and floor price for every model/variant you buy.
- [ ] **Locations:** only the cities/areas/pincodes you actually serve; time slots and daily capacity.
- [ ] **Content pages:** About, FAQ, testimonials, blog posts and every policy page.
- [ ] **Legal pages:** the seeded policies are marked **Draft — requires legal review** in Admin → Pages (admin-only flag, never shown publicly). Have a lawyer review and edit them, then switch the flag off.
- [ ] **Notification templates:** approved DLT/WhatsApp wording.
- [ ] **Remove demo data:** `php artisan app:purge-demo-data --force` on any seeded staging copy.

## Growth and inventory analytics
Business reports now includes a twelve-month shop customer cohort table. Cohorts use the first currently paid, non-cancelled/non-refunded order's payment month; each cell counts distinct customers purchasing in that month. Future months are blank and the current month is partial. Refunds can restate historical cohorts.

Inventory gross profit uses sold inventory records in the selected month: recorded sale price minus acquisition and refurbishment cost. Missing sale prices are excluded and counted. This is an operational gross-profit estimate, not company net profit: overhead, tax adjustments and refunds are excluded. Check the recorded costs before relying on it.

Inventory age always describes current unsold stock, regardless of the month selector. Buckets are 0–30, 31–60, 61–90 and 91+ calendar days since acquisition; missing/future acquisition dates show Unknown. Sold, scrap and parts records are excluded.

## AI support, service desk and CRM

Open **Settings → AI settings** to enable the chat launcher, select the driver and model, and set token rates and daily budget in paise. Keep the API key in server environment configuration. Turn off the enabled switch to stop new chat turns. Review thumbs-down and refused answers under **Support → AI review**.

Use the Support inbox to review unassigned and overdue tickets. Configure canned replies and SLA policies in the Support group. Customer 360 under CRM brings together service records, lifetime value, activity, tags and follow-ups. Save customer segments using city, tag, recent repairs and purchase history, then export matching members to CSV. Use Leads to assign an owner, record a follow-up date and track conversion. Only a super administrator can merge customer accounts with matching contact details. The destination retains the operational history.

Service dashboards under Reports support city and date filters and CSV download. Funnel counts start when visit tracking is installed. Chat and ticket retention days are available in AI settings.

## Captures, cancellations and credit notes

Open Orders and use the action for the next step. Shipping requires courier and tracking details. Staff with `order.refund` can refund a capture from either Razorpay or Cashfree. Enter the amount in paise and the reason. The default amount is the remaining available capture. Pending refunds reserve their amount. A failed refund releases it. A full settlement marks the payment refunded. Each settlement against an invoiced order produces a numbered credit note linked to the invoice and refund payment.

An urgent support ticket identifies a cancelled order whose payment needs refund review, including a capture received after cancellation. Check the gateway reference and remaining balance before initiating another refund. The audit log records the requested amount, reason and request key.

Use Partner Applications to approve or reject applicants. Approval links a matching phone account and sends a time-limited invitation. The signed-in applicant accepts before gaining their partner role. Reviewers should verify identity and role before approval. In Reviews, approve submissions before publishing them on a product page.
