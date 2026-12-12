# Cover note for the reviewing lawyer

> **Draft for legal review — not legal advice.** Prepared 12 December 2026 for Mydeviceservice.com (sole proprietor, Coles Road, Frazer Town, Bengaluru 560005). Bracketed items still need an answer. Launch scope: **repair services only**; shop, buyback and e-waste pickup are built but hidden until later.

## 1. Cover note

### 1.1 What Mydeviceservice.com does

Mydeviceservice.com is a consumer and small-business device services business operating in India. The application supports:

- **Repair**: workshop, doorstep and pickup/drop laptop repair, with diagnosis, a customer-approved quote and a repair warranty.
- **Refurbished and second-hand laptop sales**: listed stock with condition grade, price, warranty and a seven-day functional-fault remedy.
- **Buyback**: an indicative online estimate followed by physical inspection, acceptance of the final amount and payout by bank or UPI.
- **Household e-waste pickup**: per-item, per-kilogram or per-piece collection with an on-site weighed amount and receipt.
- **Business e-waste**: quote-based collection with a handover record and, where the recycler can evidence it, a recycling or data-destruction certificate.
- **Annual maintenance contracts (AMC)**: per-device contracts with scheduled preventive visits and incident support.
- **AI support chat**: an assistant that answers questions, can create support tickets and can hand off to staff. Staff also reply by ticket, email or WhatsApp where those channels are enabled.

Goods and services are priced in Indian rupees. The staging application treats listed prices as GST-inclusive at 18%, applies ₹0 shipping, has a ₹30,000 cash-on-delivery ceiling and a seven-day return window. The production legal entity, GSTIN, grievance officer and recycler are not yet supplied.

### 1.2 Data the application actually collects

The table below is drawn from the database schema and the configured integrations. It describes the staging build. Optional integrations are marked and must be removed from the final privacy notice if they are not enabled in production.

| Category | Data held | Where it is stored | Why |
| --- | --- | --- | --- |
| Account | Name, phone, email, hashed password (only if the customer sets one), company name, GSTIN, city, avatar, reward points, referral code, marketing and cart-follow-up consent timestamps | Application database on the Hostinger account | Login, service delivery, invoicing, consent records |
| Verification | Phone and email verification times, one-time-password challenge records, two-factor secret and recovery codes if enabled | Application database | Account security |
| Session and device | Session identifier, IP address, user agent, last activity; browser push subscription endpoint and keys if enabled | Application database, cache and logs | Security, fraud prevention, optional notifications |
| Addresses | Recipient name, phone, address lines, landmark, city, area, pincode, optional latitude and longitude | Application database | Delivery, pickup, doorstep service |
| Orders and payments | Order code, items, amounts, tax, shipping, coupon, billing and delivery addresses, contact details, courier and tracking number, gateway order and payment references, payment and refund status, timestamps | Application database; payment credentials are handled by the payment gateway | Fulfilment, refunds, accounting |
| Repairs | Device category, brand, model and free-text device details, service mode, address snapshot, pincode, slot, assigned technician, diagnosis, quote, approval and rejection times, inspection fee, services, parts, totals, payment status, warranty dates, rating and comment, photos and notes | Application database; device photos on the application storage | Diagnosis, quote, repair, warranty, quality |
| Buyback | Model, variant, condition answers, estimate and final price, seller name, phone, email, address snapshot, pincode, slot, IMEI, inspection checklist and notes, device photos, payout method and reference, optional identity-proof type and file | Application database; identity-proof files on the private disk | Estimate, inspection, lawful-ownership check, payout, stolen-device checks |
| Scrap and business e-waste | Pickup type, address snapshot, pincode, slot, items and weights, rates, amounts, payout method and reference, contact details, notes, photos; business quote company name, GSTIN, contact and attachment; certificates | Application database; attachments on the application storage | Collection, payment, compliance records |
| AMC | Company name, GSTIN, device count, contract dates and amount, plan, scheduled visits, check-in and check-out, checklist, photos, customer OTP, signer, report and recommendations | Application database; reports and photos on the application storage | Contract delivery, visit evidence, renewal |
| Support chat | Conversation identifier, optional account link and session identifier, channel, locale, status, verified-phone hash, messages and tool calls, token counts and cost, model, feedback, rating, masked analytics text | Application database | Answering the request, handoff, quality and cost control |
| Tickets and inbound messages | Ticket code, subject, channel, status, priority, category, assignee, linked order/repair/pickup, contact email and phone, SLA timestamps, customer satisfaction score, public and internal messages, attachments, inbound email or WhatsApp receipts | Application database; attachments on the application storage | Support, SLA management, dispute records |
| CRM and marketing | Lead source, name, email, phone, stage, owner, follow-up dates and notes; customer activity timeline, tags, segments, follow-up tasks, visit counts | Application database | Service follow-up and consented marketing |
| Invoices and credit notes | Invoice and credit-note numbers, amounts, tax, linked order or repair, issued date and PDF | Application database; PDFs generated on demand | Tax and accounting |
| Operational logs | Application, security and audit logs, including staff actions on records; backup archives | Server logs, audit table and the configured backup destination | Security, troubleshooting, legal obligations |

The application does **not** store card numbers, CVV, UPI PINs or net-banking credentials. Those are entered on the payment gateway. Mydeviceservice.com stores gateway references, amounts and statuses.

### 1.3 Who processes the data

| Processor or recipient | Purpose | Enabled in staging | Production status |
| --- | --- | --- | --- |
| Hostinger | Hosting, MySQL database, server storage, cron and, if selected, SMTP email | Yes | [CONFIRM PLAN AND DATA-CENTRE REGION] |
| Razorpay or Cashfree | Payment collection, refunds and, if selected, payouts | Razorpay selected with a fake driver | [CONFIRM GATEWAY] |
| MSG91 | Login OTP and SMS notifications | Log driver | [CONFIRM OR REMOVE] |
| Meta WhatsApp Cloud API or a WhatsApp Business provider | Outbound and inbound WhatsApp messages | Log driver; inbound Twilio integration available | [CONFIRM OR REMOVE] |
| Mailgun or Twilio | Inbound support email or WhatsApp | Integration available | [CONFIRM OR REMOVE] |
| Transactional email provider (Hostinger SMTP, Brevo or SES) | Order, repair, ticket and invoice email | Log transport | [CONFIRM OR REMOVE] |
| Shiprocket | Courier booking and tracking | Log driver | [CONFIRM OR REMOVE] |
| Anthropic | AI assistant responses | Fake driver | [CONFIRM OR REMOVE] |
| S3-compatible storage or Cloudflare R2 | Encrypted off-site database backups | Not configured | [CONFIRM] |
| Google Maps | Address lookup, if enabled | Optional | [CONFIRM OR REMOVE] |
| Browser push service | Web push delivery, if enabled | Optional | [CONFIRM OR REMOVE] |
| Google Analytics 4 | Aggregated product analytics, if enabled | Not configured | [CONFIRM OR REMOVE] |
| Courier, payment and messaging staff | Human delivery, collection and support | Yes | Operational |

Staff access is role-based: super administrators, administrators, store managers and support agents use the staff panel; technicians and pickup agents use separate panels. Access is limited by permission and recorded in the activity log. [CONFIRM STAFF ROLES, BACKGROUND CHECKS AND CONFIDENTIALITY TERMS.]

Cross-border processing depends on the final providers. Hostinger, Anthropic, Google, Twilio and the backup region may process data outside India. The final notice must name the countries or regions, or state the basis for the transfer, once the providers are fixed. [CONFIRM WITH PRIVACY REVIEWER.]

### 1.4 Retention actually configured

| Record | Current rule | Source |
| --- | --- | --- |
| Inactive support chats | 180 days after last activity; open tickets are protected | `ai.chat_retention_days`, `PruneChats` |
| Closed or resolved tickets | 365 days after last activity | `ai.ticket_retention_days`, `PruneTickets` |
| Buyback identity proofs | Eligible for deletion 90 days after the last update of a received, paid, rejected or cancelled request | `BUYBACK_PROOF_RETENTION_DAYS`, `PruneIdentityProofs` |
| OTP challenges | 10 minutes | OTP configuration |
| Login sessions | 120 minutes of inactivity | Session configuration |
| Backups | 7 most recent, 16 daily and 8 weekly copies, subject to the configured destination | Backup configuration |
| Financial, order, repair, warranty and tax records | **No approved schedule.** The staging privacy page claims eight years; that claim is not supported by a documented schedule. | [CONFIRM RECORD-BY-RECORD SCHEDULE] |
| Marketing consent records | Kept while consent is relied on and for the period needed to evidence withdrawal | [CONFIRM] |
| Application and audit logs | Configured log retention; audit records kept with the related record | [CONFIRM] |

The privacy draft therefore states the three configured periods and marks financial, booking and warranty retention as pending a documented schedule. It does not repeat the eight-year claim.

### 1.5 Open questions from `docs/day-one/policies.md`

1. **Terms — quote and remedy:** approve the seven-calendar-day quote validity, the scope of free diagnosis in every offered mode, and the customer's choice of refund or equivalent replacement for a confirmed functional fault reported within seven days. Confirm that terms, returns and warranty use the same windows and exclusions.
2. **Privacy — identity and contacts:** supply the legal entity, named grievance officer, monitored privacy and support contacts, the actual processors, and the countries or regions where data is processed.
3. **Privacy — retention and rights:** approve a record-by-record retention schedule for financial, booking and warranty records, and confirm how access, correction, deletion, nomination, consent withdrawal and escalation will be handled, including response deadlines on the launch date. Keep `/privacy-policy` flagged until this is approved.
4. **Refunds — scope and money flow:** approve coverage by sale condition, who inspects a returned device and pays return freight, the refund initiation target, and the COD refund process to a verified bank or UPI destination.
5. **Cancellation — cut-offs and authority:** approve the free-cancellation cut-offs, the ₹0 launch fees, how a customer reaches staff after dispatch or after work starts, and who may authorise an adjustment or refund.
6. **Shipping — promises:** name the dispatch and pickup premises, confirm the serviceable pincode list, ₹0 shipping, delivery estimates, courier and insurance terms, proof of delivery, and the staffed pickup window. Mark any unsupported service as deferred.
7. **Warranty — cost and exclusions:** confirm the sale and repair warranty periods, who pays parts, labour and transport, the claim contact, and any battery or accessory exceptions disclosed before sale.
8. **Warranty — Lenovo exception:** for the open-box IdeaPad Slim 5, confirm whether Mydeviceservice.com or the manufacturer provides the proposed 12-month cover and document how it will be honoured.
9. **Buyback — inspection and payout:** approve the ownership and activation-lock checks, when photo ID is required and which roles may view it, payout timing, and who pays to return a device the seller declines.
10. **Buyback — retention and stolen devices:** approve the 90-day identity-proof rule and the suspected-stolen-device procedure, including handover to law enforcement and withholding payment.
11. **E-waste — partner:** supply the recycler's name, CPCB/SPCB registration and agreement, accepted materials, service territory, certificate issuer and sample certificate.
12. **E-waste — data and scope:** approve the actual data-wiping method, the procedure for media that cannot be wiped, which household and business collections the partner covers, and who owns handover records.

### 1.6 Placeholders to complete

| Placeholder | Used in | Source |
| --- | --- | --- |
| `[PROPRIETOR FULL NAME], sole proprietor, trading as Mydeviceservice.com` | All pages, invoices, grievance | Certificate of incorporation |
| `Not registered for GST (sole proprietor; exemption to be confirmed by a CA)` | Terms, privacy, refunds, invoices | GST registration |
| `Coles Road, Frazer Town, Bengaluru, Karnataka 560005` | All pages, invoices | GST/company records |
| `[GRIEVANCE OFFICER NAME/EMAIL]` | Privacy, terms, all pages | Owner appointment |
| `[PRIVACY CONTACT EMAIL]` | Privacy | Owner |
| `[RECYCLER NAME/REGISTRATION]` | E-waste, buyback | Recycler agreement |
| `[CPCB/SPCB AUTHORISATION NUMBER]` | E-waste | Authorisation certificate |
| `[CERTIFICATE ISSUER]` | E-waste | Recycler agreement |
| `Bengaluru` | Terms, all contracts | Owner/legal |
| `[EFFECTIVE DATE]` | All pages | Launch approval |
| `[RETENTION SCHEDULE]` | Privacy | Privacy reviewer |
| `mydeviceservice.com` | All pages | DNS cutover |
| `[HOSTING REGION]` | Privacy | Hostinger plan |
| `[AI MODEL AND PROVIDER TERMS]` | Privacy | AI approval |

### 1.7 Review method

1. Decide each page **Accept proposal**, **Amend** or **Defer** in `docs/day-one/forms/policy-decisions.csv`.
2. Return replacement wording for any amendment; quote the clause.
3. Record the reviewer, owner and effective date. A page is not approved because this pack exists.
4. The application's `/privacy-policy` legal-review flag stays set until the privacy reviewer signs off. The other seven pages have no flag and need a recorded decision.
5. After approval, the text is entered in the staff panel and re-reviewed for consistency with checkout, invoices and support replies.

## 2. Comparison table

| Page | Current staging wording | Proposed draft | Reason for change |
| --- | --- | --- | --- |
| Terms | "Quotes are valid for 7 days." | "A written quote is valid for seven calendar days from issue. Work starts only after you accept it." | Adds the acceptance step the application already enforces and fixes the unit. |
| Terms | "All repairs are subject to diagnosis." | "Diagnosis is free in every service mode we offer. If you decline the quote, you pay nothing for diagnosis or a missed visit before work starts." | Staging charges ₹0 and the business decision recommends free diagnosis; the current line implies an undefined fee. |
| Terms | "7-day replacement window for functional faults." | A confirmed functional fault reported within seven calendar days gives the customer a choice of refund or an in-stock equivalent; a full refund if no equivalent exists. | Matches the implemented return window and the recommended remedy, and covers stock-outs. |
| Privacy | "Payment data is handled by Razorpay and never stored on our servers." | The selected gateway handles payment credentials; Mydeviceservice.com stores transaction references, amounts, statuses and refunds, and may use Cashfree. | The application supports two gateways and stores payment records. |
| Privacy | "Booking records are retained for 8 years." | A record-by-record retention table, with the configured 180-day chat, 365-day ticket and 90-day ID-proof rules; financial and warranty periods shown as `[RETENTION SCHEDULE]`. | The eight-year claim has no documented basis and conflicts with the implemented pruning rules. |
| Privacy | Rights list includes portability and a 30-day deadline. | Access, correction, erasure, consent withdrawal, nomination and grievance, with the applicable DPDP rights and deadlines confirmed by the reviewer. | Avoids promising a right or deadline before the DPDP Rules commencement position is confirmed. |
| Privacy | "we mask email addresses and phone numbers in analytics." | Explain that staff can read full transcripts, analytics use masked text, and AI messages are processed by the named provider. | The current page omits the AI processor and the staff access scope. |
| Refunds | "within 5–7 working days" | Refund initiated within five working days of approval; bank posting time is separate and outside Mydeviceservice.com's control. | The application initiates a gateway refund but cannot control bank posting. |
| Refunds | "Diagnostic fees, where applicable, are non-refundable." | Diagnosis is ₹0; any inspection charge collected in error is refunded in full. | Removes an undefined fee and matches the ₹0 staging setting. |
| Cancellation | "the inspection fee may apply" after a technician arrives. | Free cancellation before work starts, including after a declined quote; missed-visit fees waived at launch. | Removes a discretionary fee the business has not approved. |
| Shipping | "Every shipment is insured and requires an OTP or signature"; "Store pickup … within 4 working hours"; "remote surcharge". | Free shipping to approved pincodes, 2–6 working-day estimate where supported, and only the proof-of-delivery and pickup services actually operated. | The staging build does not evidence universal insurance, OTP delivery, four-hour pickup or a remote surcharge. |
| Warranty | "Refurbished laptops include a 6-month hardware warranty." | Six months from delivery on the proposed launch laptops, including second-hand units; 12 months for the open-box IdeaPad only if confirmed; repair warranty shown per service. | Makes cover SKU-specific and avoids a blanket promise for stock not yet approved. |
| Buyback | "Photo ID may be requested for high-value devices." | Identity proof is requested only under a documented rule, stored privately, visible to authorised roles only and deleted after 90 days. | The application stores ID files privately but the trigger and retention were not disclosed. |
| E-waste | "NIST 800-88 purge"; "certificate for every business consignment"; "nothing is sent to landfill". | The actual wiping method, the partner's evidenced certificates, and the route for unwipeable media, with no blanket standards or landfill claim until the partner confirms them. | The application records certificates but does not itself guarantee NIST purge or landfill-free handling. |

## 4. Reviewer checklist

- [ ] Confirm the contracting entity, address, GSTIN and jurisdiction.
- [ ] Confirm the grievance officer and response deadlines.
- [ ] Confirm each processor, its role, region and contract.
- [ ] Approve the record-by-record retention schedule.
- [ ] Approve the DPDP rights wording and commencement position.
- [ ] Confirm the refund and COD payout process.
- [ ] Confirm warranty cost allocation and the Lenovo 12-month cover.
- [ ] Confirm buyback ID-proof trigger, access and stolen-device procedure.
- [ ] Confirm recycler authorisation, wipe method and certificate evidence.
- [ ] Remove every remaining placeholder and `[CONFIRM]` before publication.
- [ ] Record the decision, reviewer, owner and effective date for each page.

**Draft for legal review — not legal advice.**
