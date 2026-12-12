# Cover note for the reviewing lawyer

> **Draft for legal review — not legal advice.** Prepared 13 December 2026 for Mydeviceservice.com (sole proprietor, Coles Road, Frazer Town, Bengaluru 560005). Bracketed items still need an answer. **Launch scope: laptop and desktop computer repair only.** Mobile and tablet repair, AMC, refurbished sales, buyback and e-waste are built but hidden; their terms will be reviewed before each one launches.

## 1. What we need reviewed

Mydeviceservice.com is a sole proprietorship in Bengaluru, not registered for GST. At launch it offers **one service: repair of laptops, MacBooks and desktop computers**, at our shop, with pickup and drop on request. We do not use couriers. Customers book online, receive a free diagnosis and a written quote, and approve it before work starts. Online payments go through **Cashfree**.

Please review these six pages. The website must publish them before Cashfree approves the account.

| File | Page | Priority |
| --- | --- | --- |
| 01-terms-of-service.md | Terms of Service | High |
| 02-privacy-policy.md | Privacy Policy (DPDP Act) | High |
| 03-refund-and-returns-policy.md | Refund Policy | High |
| 04-cancellation-policy.md | Cancellation Policy | High |
| 06-warranty-policy.md | Warranty Policy | High |
| 05-shipping-and-delivery-policy.md | Service Delivery Policy | Medium |

The website also supports mobile repair, AMC, refurbished sales, buyback and e-waste collection, but these are switched off. Drafts for buyback and e-waste are in `later/` and need review only before those services launch.

## 2. How the launch system works

- **Login:** customers sign in with a one-time code sent by **email**. We do not send SMS or WhatsApp messages at launch.
- **Payments:** Cashfree handles card, UPI and net-banking details. We store only payment references, amounts and statuses.
- **GST:** not charged; invoices show no GST line. Please advise on any wording the invoice must carry.
- **Support chat:** answered by staff. The AI assistant is switched off at launch.
- **Data held for a repair:** name, phone, email, address and pincode, device make, model and serial number, fault description, photos, diagnosis, quote and approval, parts, payments, invoice and warranty dates, and support messages.
- **Processors:** Hostinger (hosting), Cashfree (payments), Zoho Mail on zoho.in (email), Backblaze B2 in the Netherlands (encrypted backups).
- **Staff access:** role-based (administrator, store manager, technician, support) and recorded in an activity log.

### Retention configured in the software

| Record | Rule |
| --- | --- |
| Inactive support chats | 180 days after last activity |
| Closed support tickets | 365 days after last activity |
| Login codes | 10 minutes |
| Login sessions | 120 minutes of inactivity |
| Backups | 7 recent, 16 daily and 8 weekly copies |
| Repair, payment, invoice and warranty records | **No schedule yet. Please advise.** |

## 3. Questions

1. **Business identity:** how should a sole proprietor not registered for GST be named on the site and invoices? Is any statement about GST exemption needed? Invoices show no GST line; the site now says only "GSTIN: Not registered for GST".
2. **Quote and diagnosis:** approve a free diagnosis, a seven-day quote validity, and work starting only after written (online) approval.
3. **Device data:** is the data-loss disclaimer in the Terms enough? Customers hand over devices with personal data on them.
4. **Replaced parts:** we return old parts on request, otherwise dispose of them through an authorised recycler. Is this enough under the E-Waste (Management) Rules, 2022?
5. **Unclaimed devices:** how long must we keep an uncollected device, and what notice is needed before charging storage or disposing of it?
6. **Devices in our custody:** what liability should we accept for damage or loss during pickup, drop or repair? Is a cap allowed?
7. **Warranty:** approve 30, 90 or 180 days by repair type. Who pays transport for a warranty claim?
8. **No refunds on completed repairs:** the owner wants no refunds once approved work is done; a failed repair is fixed again free under warranty. Money is returned only for duplicate or wrong payments and advances for work not done. Is this enforceable under the Consumer Protection Act, 2019, and acceptable to Cashfree?
9. **Privacy:** confirm the DPDP Act wording, response deadlines, grievance officer details, and the wording for backups stored in the Netherlands.
10. **Retention:** set retention periods for repair, payment, invoice and warranty records.
11. **Grievances:** set acknowledgement and resolution deadlines and an escalation contact. *Owner proposal: acknowledgement within 2 working days, resolution within 30 days, grievance officer is the proprietor at support@mydeviceservice.com — please confirm.*

## 4. Lawyer decisions (13 December 2026)

| Question | Decision | Applied in |
| --- | --- | --- |
| No refunds on completed repairs | Approved; enforceable and acceptable to Cashfree | Refund Policy |
| Uncollected devices | Kept at the shop until the customer collects them; no storage charge | Service Delivery Policy |
| Liability cap or insurance for devices in custody | None | Service Delivery Policy |
| Privacy request deadline | No specific answer; the notice keeps "within 30 days" | Privacy Policy |
| Backup location | Overseas backups allowed; Backblaze B2 in the Netherlands is used | Privacy Policy |
| Cookie consent banner | Required | Privacy Policy; website change pending |
| Record retention | 10 years | Privacy Policy |
| Recycler for replaced parts | Any local licensed (authorised) e-waste recycler | Terms of Service |

All placeholders are filled. The approved text for the website is in `docs/legal/final/`.

## 5. How to return comments

For each page, mark it **Accept**, **Amend** (with replacement wording) or **Defer**, and note the reviewer and the effective date. A page is not approved just because it is in this pack.

**Draft for legal review — not legal advice.**
