# DeviceCare day-one staging checklist

**Prepared 5 December 2026** from a read-only inspection of Hostinger staging revision `4910869`, the deployed configuration and the launch report. All amounts below are INR. **Pending** means DeviceCare still needs an owner decision. To approve a section, tick its box and enter the approver, date and any row-level exceptions. No approval or stock count has been inferred.

## Files to approve

The proposals below are ready for your decision. Each draft records the staging values separately. Enter your name, decision and effective date in the relevant register.

| File | What needs your decision |
| --- | --- |
| [Inventory](day-one/inventory.md) | Confirm or amend the four conditional candidates and eight holds. For each inclusion, attach the dated serial-matched count, grade and actual photos, then approve the listed price, GST and warranty. |
| [Business details](day-one/business-details.md) | Staging approval covers ₹0 diagnosis for all modes and 2 / 4 / 12 annual AMC visits for Essential / Business / Enterprise. Identify the production effective date, staffing and supported response commitments. Other commercial and provider decisions remain pending in that file. |
| [Policies](day-one/policies.md) | Accept, amend or defer the proposal for each of the eight pages. Supply the requested contact, processor, fulfilment and recycler details where applicable, with reviewer, owner and effective date. |

The source previews remain unpublished. Production cutover has a separate approval.

## 1. Business identity

| Field | Current staging value | Owner decision |
|---|---|---|
| Brand and artwork | DeviceCare · Repair. Buy. Sell. Recycle. · [current logo](../public/images/logo.svg) · colors `#0F766E` and `#F59E0B` | Pending — approve public identity and logo |
| Phone and WhatsApp | +91 80 4718 2200 for both | Pending — confirm both are staffed and owned |
| Email | Public contact care@devicecare.in · outgoing mail sender care@mytechpark.com | Pending — confirm monitored address, sender and reply-to |
| Address and hours | Brand address Bengaluru, Karnataka. City addresses appear in §3. Contact page advertises Mon–Sat, 09:00–20:00. App timezone Asia/Kolkata. | Pending — confirm registered address, service locations and actual public hours |
| Invoicing | Configured GSTIN 29ABCDE1234F1Z5 and default GST rate 18% | Pending — supply legal invoice name, verified GST details and inclusive/exclusive pricing |

- [ ] **Pending** — business approval, name/date and corrections: __________

## 2. Products customers can buy

Staging contains **3,257 products**. The **3,245 imported previews** have zero total stock. Of these, 2,525 have a source photo entry and 720 lack one. Their stock, condition, warranty, selling price and image approval are **Pending**. Current behaviour keeps previews non-purchasable.

The other 12 staging products are listed below so you can select individual SKUs. Quantities are database values, not a physical stock count. None has a primary product photo configured. Warranty figures are durations only.

| SKU | Model and specs | Condition / grade | Qty | Price ₹ | Warranty months |
|---|---|---|---|---|---|
| DCL-FM15IN2N | Dell Latitude 5420 · Intel Core i5 11th Gen, 16GB DDR4, 512GB | refurbished / A | 2 | 33,999 | 6 |
| DCL-GL12DKHC | HP EliteBook 840 G8 · Intel Core i7 11th Gen, 16GB DDR4, 512GB | refurbished / A | 3 | 44,999 | 6 |
| DCL-MHQOIBWJ | Lenovo ThinkPad T14 Gen 2 · Intel Core i5 11th Gen, 16GB DDR4, 512GB | refurbished / A_PLUS | 4 | 39,999 | 6 |
| DCL-WYXUK225 | Asus VivoBook 15 · AMD Ryzen 5 5500U, 8GB DDR4, 512GB | second_hand / B | 2 | 24,999 | 6 |
| DCL-TV4LSWUV | MacBook Air M1 · Apple M1, 8GB Unified, 256GB | refurbished / A | 3 | 54,999 | 6 |
| DCL-GF0PIHUA | MacBook Pro 13 M1 · Apple M1, 8GB Unified, 512GB | refurbished / A_PLUS | 4 | 69,999 | 6 |
| DCL-1QZ4XDCJ | Dell XPS 13 9310 · Intel Core i7 11th Gen, 16GB LPDDR4, 512GB | refurbished / A | 2 | 54,999 | 6 |
| DCL-BVYTXAY9 | HP Pavilion 15 · AMD Ryzen 5 5500U, 8GB DDR4, 512GB | second_hand / B | 3 | 26,999 | 6 |
| DCL-TPIFNJNE | Lenovo IdeaPad Slim 5 · AMD Ryzen 5 7530U, 16GB DDR4, 512GB | open_box / A_PLUS | 4 | 34,999 | 12 |
| DCL-QQ53IWST | Acer Aspire 5 · Intel Core i5 11th Gen, 8GB DDR4, 256GB | second_hand / C | 2 | 18,999 | 6 |
| DCL-AX8BU46B | Asus ZenBook 14 · Intel Core i7 11th Gen, 16GB LPDDR4, 512GB | refurbished / A | 3 | 42,999 | 6 |
| DCL-VPGEBP20 | Dell Inspiron 15 3511 · Intel Core i5 11th Gen, 8GB DDR4, 512GB | second_hand / B | 4 | 22,999 | 6 |

- [ ] **Pending** — list approved SKUs, counted quantities and count date, final prices and tax treatment, verified grades and warranty coverage. Attach the approved photo folder or stock sheet: __________
- [x] **Owner direction, 6 December 2026** — keep previews unpublished. All 3,245 previews and all 12 sample listings are now drafts on staging.
- [ ] **Pending** — approved day-one inventory and the treatment of any approved SKU without a photo: __________

## 3. Services, rates and capacity

**Pending for each offering** — mark Offer or Deferred: repair ____ · buyback ____ · household scrap ____ · business e-waste ____ · AMC ____ · refurbished sales ____. Confirm effective date, GST treatment and exceptions: __________

### Repair

The approved inspection fee for new staging bookings is ₹0. The range column spans recorded model/city overrides. A dash means no override found for that service.

| Service | Base ₹ | Recorded range ₹ | Warranty days |
|---|---|---|---|
| Screen replacement | 2,500 | 2,000–3,375 | 30 |
| Battery replacement | 3,500 | 2,800–4,725 | 30 |
| Keyboard replacement | 2,200 | 1,760–2,970 | 30 |
| Motherboard repair | 4,500 | — | 90 |
| Charging port repair | 1,900 | 1,520–2,565 | 30 |
| Data recovery | 4,000 | — | 30 |
| OS installation & tune-up | 899 | 719–1,214 | 30 |
| Liquid damage treatment | 5,000 | — | 90 |
| Thermal repaste | 1,499 | — | 30 |
| Fan replacement | 1,800 | — | 30 |
| Storage upgrade | 3,999 | 3,199–5,399 | 180 |
| RAM upgrade | 2,499 | — | 180 |

### Buyback, scrap and AMC

Buyback uses base and floor amounts per model/variant, subject to condition assessment. Scrap rates below span the recorded city rates. Business e-waste follows a quote workflow.

| Buyback model | Variant | Base ₹ | Floor ₹ |
|---|---|---|---|
| MacBook Air M1 | default | 62,000 | 27,900 |
| MacBook Air M2 | default | 49,000 | 22,050 |
| MacBook Pro 13 M1 | default | 82,000 | 36,900 |
| MacBook Pro 14 M3 | default | 38,000 | 17,100 |
| XPS 13 9310 | default | 16,500 | 7,425 |
| Inspiron 15 3511 | default | 9,000 | 4,050 |
| Latitude 5420 | default | 10,500 | 4,725 |
| Vostro 3510 | default | 12,000 | 5,400 |
| Pavilion 15 | default | 13,500 | 6,075 |
| EliteBook 840 G8 | default | 15,000 | 6,750 |
| ProBook 450 G9 | default | 16,500 | 7,425 |
| ThinkPad T14 Gen 2 | default | 9,000 | 4,050 |
| IdeaPad Slim 5 | default | 10,500 | 4,725 |
| ThinkBook 14 | default | 12,000 | 5,400 |
| VivoBook 15 | default | 13,500 | 6,075 |
| ZenBook 14 | default | 15,000 | 6,750 |
| Aspire 5 | default | 16,500 | 7,425 |
| Swift 3 | default | 9,000 | 4,050 |
| iPhone 13 | default | 22,000 | 9,900 |
| iPhone 13 | 256GB | 23,500 | 10,575 |
| iPhone 14 | default | 12,000 | 5,400 |
| iPhone 14 | 256GB | 13,500 | 6,075 |
| Galaxy S22 | default | 14,500 | 6,525 |
| Galaxy S22 | 256GB | 16,000 | 7,200 |
| Galaxy A54 | default | 17,000 | 7,650 |
| Galaxy A54 | 256GB | 18,500 | 8,325 |
| Redmi Note 12 | default | 19,500 | 8,775 |
| Redmi Note 12 | 256GB | 21,000 | 9,450 |
| iPad Air 4 | default | 9,000 | 4,050 |
| iPad Air 4 | 256GB | 10,500 | 4,725 |
| iPad 9th Gen | default | 11,000 | 4,950 |
| iPad 9th Gen | 256GB | 12,500 | 5,625 |
| Galaxy Tab S7 FE | default | 13,000 | 5,850 |
| Galaxy Tab S7 FE | 256GB | 14,500 | 6,525 |

| Scrap item | Unit | Recorded rate ₹ per unit |
|---|---|---|
| Air conditioner | kg | 50–55 |
| Charger / adapter | piece | 54–60 |
| Copper wire & cables | kg | 378–420 |
| CPU / processors | kg | 585–650 |
| Hard disk / SSD | kg | 72–80 |
| Laptop — complete, working | kg | 162–180 |
| Laptop — dead / no display | kg | 108–120 |
| Laptop battery | kg | 81–90 |
| Laptop screen panel | kg | 34–38 |
| LCD / LED monitor | kg | 41–45 |
| Lithium-ion cells | kg | 135–150 |
| MacBook body (aluminium) | kg | 189–210 |
| Mixed e-waste | kg | 20–22 |
| Mobile phone (scrap) | piece | 135–150 |
| Motherboard — laptop | kg | 288–320 |
| Printer / scanner | kg | 27–30 |
| RAM sticks | kg | 252–280 |
| Refrigerator | kg | 29–32 |
| UPS battery | kg | 59–65 |
| Washing machine | kg | 25–28 |

| AMC plan | ₹ per device | Minimum devices | Months | Approved staging visits |
|---|---|---|---|---|
| Essential AMC | 1,499 | 5 | 12 | 2 |
| Business AMC | 2,499 | 10 | 12 | 4 |
| Enterprise AMC | 3,999 | 25 | 12 | 12 |

- [ ] **Pending** — approve the rate card or attach changes, production fees, deductions, quote conditions, business pickup minimums, repair warranty and AMC coverage: __________

### Service areas and appointments

All 50 active pincode records enable doorstep repair, pickup/drop, scrap pickup, buyback and delivery. City addresses are staging entries requiring confirmation.

| City | Configured address | Enabled pincodes |
|---|---|---|
| Bengaluru | No. 42, 2nd Floor, 80 Feet Road, Indiranagar, Bengaluru 560038 | 560001, 560002, 560003, 560004, 560005, 560006, 560007, 560008, 560025, 560038 |
| Chennai | New No. 7, Velachery Main Road, Chennai 600042 | 600042, 600043, 600044, 600045, 600046, 600047, 600048, 600049 |
| Delhi | B-14, Hauz Khas Enclave, New Delhi 110016 | 110016, 110017, 110018, 110019, 110020, 110021, 110022, 110023 |
| Hyderabad | Plot 18, HITEC City Main Road, Madhapur, Hyderabad 500081 | 500081, 500082, 500083, 500084, 500085, 500086, 500087, 500088 |
| Mumbai | Unit 5, Powai Industrial Estate, Mumbai 400076 | 400076, 400077, 400078, 400079, 400080, 400081, 400082, 400083 |
| Pune | Office 302, Kharadi Bypass, Pune 411014 | 411014, 411015, 411016, 411017, 411018, 411019, 411020, 411021 |

| Slot type | Local times (Asia/Kolkata) | Capacity per city per slot | Weekday setting |
|---|---|---|---|
| pickup | 10:00–13:00, 13:00–16:00, 16:00–19:00 | 6 | No weekday restriction set |
| repair | 09:00–11:00, 11:00–13:00, 14:00–16:00, 16:00–19:00 | 8 | No weekday restriction set |

- [ ] **Pending** — confirm which services each city actually fulfils, valid pincodes, working days, staff capacity, booking lead times, cut-offs and closures: __________

## 4. Providers

Record **Enable**, **Manual** or **Deferred** beside each row. Use a secret-store reference when available. Keep credential values out of this checklist.

| Capability | Verified staging state | Day-one approval / input |
|---|---|---|
| Collections and refunds | Razorpay selected, fake payment driver. Staging preflight found no Razorpay live key, secret or webhook secret. | Pending — gateway choice, activation and signing/credential references |
| Customer payouts | Manual | Pending — confirm manual or provide approved payout provider |
| Transactional email | Log transport, sender care@mytechpark.com | Pending — verified sender, reply-to, mail provider and secret reference |
| Login OTP and SMS | Both use log drivers | Pending — MSG91 activation, DLT entity/header, OTP and status template IDs, credential reference |
| WhatsApp outbound | Log driver | Pending — enable/defer, business number, provider, approved templates and token reference |
| WhatsApp and email inbound | Twilio token and Mailgun signing key absent | Pending separately — sender, Mailgun route/domain, exact signed webhook URLs and secret references |
| Courier shipping | Shiprocket integration uses log driver | Pending — enable/defer, account, pickup location and token reference |
| AI support | Fake driver | Pending — live AI or defer. If enabled, provide model, input/output pricing and currency, daily ₹ cap and secret reference |

The existing production check expects WhatsApp and shipping drivers to be configured. If either is deferred, engineering must verify a disabled configuration before production sign-off.

- [ ] **Pending** — approved day-one provider choices, approver/date and secret references: __________

## 5. Policies, staff and business approvals

| Item | Current DeviceCare reference | Owner input |
|---|---|---|
| Policy pages | Staging slugs: `/buyback-terms`, `/cancellation-policy`, `/ewaste-policy`, `/privacy-policy`, `/refund-policy`, `/shipping-policy`, `/terms`, `/warranty`. Return window defaults to 7 days from delivery. | Pending — reviewed text, return window, warranty exclusions and approver |
| Grievance and recycling | Seed privacy wording lists grievance@devicecare.in. Business e-waste quotes are supported. | Pending — named grievance officer, monitored contact and recycler agreement/authorization |
| Support availability | SLA clock runs Mon–Fri, 09:00–18:00, Asia/Kolkata. The public contact hours in §1 differ. | Pending — confirm advertised hours, SLA clock and escalation owner |
| First response / resolution (business time) | low 480/1920 min · normal 240/960 min · high 60/480 min · urgent 30/240 min | Pending — approve targets per priority |
| Retention | Inactive chats 180 days · completed tickets 365 days · closed buyback proof 90 days | Pending — policy owner sign-off or replacements |
| Staff trial | Admin, technician and pickup agent panels available on staging | Pending — named trial lead, staff roster/roles, follow-up contact and approver |
| Infrastructure and QA | Staging digiscrap.mytechpark.com · backup restore verified · GitHub Actions billing block last recorded · native iPhone QA open | Pending — production domain, off-host backup destination/access owner, billing resolution and a trusted iPhone or device-lab contact |

- [ ] **Pending — staging configuration sign-off.** Approver: __________  Date: __________  Approved sections and exceptions: __________

This checklist authorizes no production cutover or live payment. [Launch blockers](../BLOCKERS.md) · [Staging verification](../FINAL_REPORT.md)
