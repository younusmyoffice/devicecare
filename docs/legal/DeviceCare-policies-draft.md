# DeviceCare policy pack for legal review

**Draft for legal review — not legal advice.**

Prepared 10 December 2026 from the deployed staging application, `docs/day-one/policies.md`, `docs/day-one/business-details.md` and the application configuration. It reflects staging behaviour, not production commitments. Every `[PLACEHOLDER]` must be completed and every `[CONFIRM]` answered before publication.

## 1. Cover note

### 1.1 What DeviceCare does

DeviceCare is a consumer and small-business device services business operating in India. The application supports:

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

The application does **not** store card numbers, CVV, UPI PINs or net-banking credentials. Those are entered on the payment gateway. DeviceCare stores gateway references, amounts and statuses.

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
8. **Warranty — Lenovo exception:** for the open-box IdeaPad Slim 5, confirm whether DeviceCare or the manufacturer provides the proposed 12-month cover and document how it will be honoured.
9. **Buyback — inspection and payout:** approve the ownership and activation-lock checks, when photo ID is required and which roles may view it, payout timing, and who pays to return a device the seller declines.
10. **Buyback — retention and stolen devices:** approve the 90-day identity-proof rule and the suspected-stolen-device procedure, including handover to law enforcement and withholding payment.
11. **E-waste — partner:** supply the recycler's name, CPCB/SPCB registration and agreement, accepted materials, service territory, certificate issuer and sample certificate.
12. **E-waste — data and scope:** approve the actual data-wiping method, the procedure for media that cannot be wiped, which household and business collections the partner covers, and who owns handover records.

### 1.6 Placeholders to complete

| Placeholder | Used in | Source |
| --- | --- | --- |
| `[COMPANY LEGAL NAME]` | All pages, invoices, grievance | Certificate of incorporation |
| `[GSTIN]` | Terms, privacy, refunds, invoices | GST registration |
| `[REGISTERED ADDRESS]` | All pages, invoices | GST/company records |
| `[GRIEVANCE OFFICER NAME/EMAIL]` | Privacy, terms, all pages | Owner appointment |
| `[PRIVACY CONTACT EMAIL]` | Privacy | Owner |
| `[RECYCLER NAME/REGISTRATION]` | E-waste, buyback | Recycler agreement |
| `[CPCB/SPCB AUTHORISATION NUMBER]` | E-waste | Authorisation certificate |
| `[CERTIFICATE ISSUER]` | E-waste | Recycler agreement |
| `[JURISDICTION CITY]` | Terms, all contracts | Owner/legal |
| `[EFFECTIVE DATE]` | All pages | Launch approval |
| `[RETENTION SCHEDULE]` | Privacy | Privacy reviewer |
| `[PRODUCTION DOMAIN]` | All pages | DNS cutover |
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
| Privacy | "Payment data is handled by Razorpay and never stored on our servers." | The selected gateway handles payment credentials; DeviceCare stores transaction references, amounts, statuses and refunds, and may use Cashfree. | The application supports two gateways and stores payment records. |
| Privacy | "Booking records are retained for 8 years." | A record-by-record retention table, with the configured 180-day chat, 365-day ticket and 90-day ID-proof rules; financial and warranty periods shown as `[RETENTION SCHEDULE]`. | The eight-year claim has no documented basis and conflicts with the implemented pruning rules. |
| Privacy | Rights list includes portability and a 30-day deadline. | Access, correction, erasure, consent withdrawal, nomination and grievance, with the applicable DPDP rights and deadlines confirmed by the reviewer. | Avoids promising a right or deadline before the DPDP Rules commencement position is confirmed. |
| Privacy | "we mask email addresses and phone numbers in analytics." | Explain that staff can read full transcripts, analytics use masked text, and AI messages are processed by the named provider. | The current page omits the AI processor and the staff access scope. |
| Refunds | "within 5–7 working days" | Refund initiated within five working days of approval; bank posting time is separate and outside DeviceCare's control. | The application initiates a gateway refund but cannot control bank posting. |
| Refunds | "Diagnostic fees, where applicable, are non-refundable." | Diagnosis is ₹0; any inspection charge collected in error is refunded in full. | Removes an undefined fee and matches the ₹0 staging setting. |
| Cancellation | "the inspection fee may apply" after a technician arrives. | Free cancellation before work starts, including after a declined quote; missed-visit fees waived at launch. | Removes a discretionary fee the business has not approved. |
| Shipping | "Every shipment is insured and requires an OTP or signature"; "Store pickup … within 4 working hours"; "remote surcharge". | Free shipping to approved pincodes, 2–6 working-day estimate where supported, and only the proof-of-delivery and pickup services actually operated. | The staging build does not evidence universal insurance, OTP delivery, four-hour pickup or a remote surcharge. |
| Warranty | "Refurbished laptops include a 6-month hardware warranty." | Six months from delivery on the proposed launch laptops, including second-hand units; 12 months for the open-box IdeaPad only if confirmed; repair warranty shown per service. | Makes cover SKU-specific and avoids a blanket promise for stock not yet approved. |
| Buyback | "Photo ID may be requested for high-value devices." | Identity proof is requested only under a documented rule, stored privately, visible to authorised roles only and deleted after 90 days. | The application stores ID files privately but the trigger and retention were not disclosed. |
| E-waste | "NIST 800-88 purge"; "certificate for every business consignment"; "nothing is sent to landfill". | The actual wiping method, the partner's evidenced certificates, and the route for unwipeable media, with no blanket standards or landfill claim until the partner confirms them. | The application records certificates but does not itself guarantee NIST purge or landfill-free handling. |

## 3. Full draft pages

Each draft is written to be published after placeholders are completed. Headings and cross-references should stay consistent if wording is amended.

---

### 3.1 Terms of Service

**Path:** `/terms`

These terms govern your use of DeviceCare's website and services. DeviceCare is operated by **[COMPANY LEGAL NAME]**, registered at **[REGISTERED ADDRESS]**, GSTIN **[GSTIN]** ("DeviceCare", "we", "us"). By placing an order or booking a service, you agree to these terms, the Privacy Policy, the Refund and Returns Policy and the policy for the service you use.

**Who can use the service.** You must be at least 18 years old and able to enter a binding contract. You must give accurate contact, address and device information. You are responsible for activity under your account and for keeping your login credentials secure.

**Repairs and diagnosis.** Repairs are available in the service modes shown for your pincode. Diagnosis is free in every mode we offer. We may need to keep the device to complete diagnosis. We will tell you the fault, the proposed work and the price in a written quote. A quote is valid for seven calendar days from issue. We start chargeable work only after you accept the quote. If you decline, you pay nothing for diagnosis or a missed visit before work starts, and we will arrange return of your device. If approved work has already begun and you cancel, we may charge only for work actually performed, agreed with you and recorded on the job.

**Parts and workmanship.** We use new or serviceable refurbished parts appropriate to the repair and tell you when a part is refurbished. Repair warranty periods are 30, 90 or 180 days as shown on the quote and invoice, measured from handover. The warranty covers the replaced part and our workmanship. It does not cover new physical or liquid damage, misuse, unauthorised repair or normal wear after the repair.

**Device data.** Back up your data before handing over a device. We take reasonable care but cannot guarantee recovery of data, and data recovery is not guaranteed unless we agree in writing. Where a repair requires erasure or reinstallation, we will tell you first where practicable. You confirm you are entitled to hand over the device and any data on it.

**Buying a laptop.** Each listing shows the condition grade, configuration, price, warranty and material cosmetic wear. Listed prices include GST unless stated otherwise. A confirmed functional fault reported within seven calendar days of delivery gives you a choice of a full refund or an in-stock equivalent replacement, subject to inspection and the Refund and Returns Policy. If no equivalent is available, we will refund in full. Statutory consumer rights are not affected.

**Buyback.** A buyback estimate is indicative until we inspect the device. The final offer may change if the condition, serial number, accessories or ownership information differs from your declaration. We explain any deduction and pay only after you accept the final amount. Buyback is also governed by the Buyback Terms.

**Scrap and business e-waste.** Household scrap rates depend on the item, city and weight at collection. Business e-waste is quote-based. Collections depend on the authorised recycler's coverage. We issue a handover receipt and, only where the recycler can trace and evidence the consignment, a recycling or data-destruction certificate.

**AMC.** AMC plans cover the devices, locations, scheduled visits and incident response shown in the contract. Preventive visits do not include unlimited repairs or parts. Additional work is quoted separately. Contract terms prevail over general marketing copy for the covered devices.

**Payments, delivery and cancellation.** Prices, taxes, shipping, COD eligibility and delivery estimates are shown before payment. Online payments are processed by our payment gateway; we do not store card credentials. Delivery, cancellation and refunds follow the Shipping, Cancellation and Refund policies. We may refuse or cancel an order affected by a pricing error, suspected fraud, stock error or service unavailability, and will refund any captured amount.

**Acceptable use.** Do not use the service unlawfully, interfere with the website, attempt unauthorised access, scrape personal data, submit another person's device or data without authority, or misuse support channels. We may suspend an account or refuse service for a serious or repeated breach, subject to applicable law.

**Liability.** Nothing in these terms excludes liability that cannot be excluded by law, including your statutory consumer rights. To the extent permitted by law, we are not liable for indirect or consequential loss, lost profits or loss of data that you did not back up. Our total liability for a service is limited to the amount you paid for that service, except where the law provides otherwise.

**Intellectual property.** The website, brand, text, photographs and software belong to us or our licensors. You may use them only as needed to use the service. Feedback may be used to improve the service without payment.

**Changes and governing law.** We may update these terms for legal, security or service reasons and will post the effective date. Changes do not apply retrospectively to a confirmed order or repair. These terms are governed by Indian law. Disputes are subject to the courts at **[JURISDICTION CITY]**, without limiting any right to approach a consumer commission or regulator.

**Contact and grievance.** Questions: **care@devicecare.in** · **[SUPPORT PHONE]**. Grievance officer: **[GRIEVANCE OFFICER NAME/EMAIL]**. We aim to acknowledge a grievance within **[ACKNOWLEDGEMENT DAYS]** and resolve it within **[RESOLUTION DAYS]**, subject to law.

*Effective date: [EFFECTIVE DATE]. Draft for legal review — not legal advice.*

---

### 3.2 Privacy Policy

**Path:** `/privacy-policy`

**[COMPANY LEGAL NAME]** ("DeviceCare", "we") is the controller of personal data described in this notice. Registered address: **[REGISTERED ADDRESS]**. Privacy contact: **[PRIVACY CONTACT EMAIL]**. Grievance officer: **[GRIEVANCE OFFICER NAME/EMAIL]**.

This notice explains what we collect, why, where it is processed, how long we keep it and the choices you have. It applies to our website, support chat, staff-assisted service, email and WhatsApp channels.

**What we collect**

- **Account and contact data:** name, phone, email, password (stored hashed), company name, GSTIN, city, avatar, referral and reward details, and consent records.
- **Verification and security data:** phone and email verification, one-time-password challenges, optional two-factor secrets, session identifiers, IP address, user agent and security logs.
- **Address and location data:** recipient name and phone, address lines, landmark, city, area, pincode and, if you drop a map pin, latitude and longitude.
- **Order and payment data:** items, amounts, tax, shipping, coupon, billing and delivery details, courier and tracking numbers, gateway references, payment, refund and payout status. Card numbers, CVV, UPI PINs and net-banking credentials are entered on the payment gateway and are not stored by us.
- **Repair data:** device details, fault description, diagnosis, quote and acceptance, services and parts, inspection fee, totals, warranty, technician notes, photos, rating and comments.
- **Buyback data:** device and condition answers, estimate and final offer, seller contact and address, IMEI, inspection checklist, device photos, payout reference and, where required, identity-proof type and file.
- **Scrap and business e-waste data:** pickup address, items, weights, rates, amounts, payout reference, contact details, photos, company details, quote attachments and certificates.
- **AMC data:** company details, device count, contract dates, plan, visits, checklists, photos, signer, reports and recommendations.
- **Support data:** chat messages and tool actions, tickets and replies, attachments, inbound email or WhatsApp content, contact details, service activity, satisfaction scores and masked analytics text.
- **Marketing data:** lead source, contact details, follow-up notes, tags and segments, only where we have a lawful basis.
- **Invoice and tax data:** invoice and credit-note records and the related order, repair or AMC.

We collect data you give us, data generated when you use the service, and limited data from payment, messaging, courier and analytics providers.

**Why we use it**

We use personal data to create and secure accounts; provide diagnosis, repair, sales, buyback, scrap, e-waste and AMC services; process payments and refunds; arrange delivery and pickup; issue invoices and warranty records; answer support requests and hand off to staff; prevent fraud and misuse; meet tax, consumer-protection, e-waste and other legal duties; and send service messages. We send marketing only with the consent required by law, and you can withdraw it at any time.

**Our bases**

Depending on the context, we rely on your consent, the performance of a contract with you, compliance with law, and legitimate uses permitted under applicable data-protection law. Where we rely on consent, you may withdraw it without affecting work already done. Withdrawal may mean we cannot provide a service that needs the data.

**Who processes it**

We share data with processors and recipients who help us run the service: hosting and database providers; payment, refund and payout providers; SMS, email and WhatsApp providers; courier partners; our AI provider for support chat; backup storage; address-lookup and analytics providers where enabled; our professional advisers; and authorities where required by law. Staff access is role-based and logged. A current list of processors and the countries or regions involved is available on request at **[PRIVACY CONTACT EMAIL]** and is summarised in the processor table published with this notice. **[CONFIRM FINAL PROCESSOR LIST AND CROSS-BORDER POSITION.]**

We do not sell personal data. We do not use your data for third-party advertising.

**AI support chat**

When you use the support chat, your messages, relevant account and service context, and tool results may be sent to **[AI PROVIDER AND MODEL]** to generate a reply. Staff can read transcripts to help you and to review quality. We mask email addresses and phone numbers in analytics text. Do not send passwords, card numbers, UPI PINs, health data or other sensitive information in chat. AI replies can be wrong; a reply is not legal, medical or financial advice, and a quotation or commitment is only valid when confirmed by staff or in your order. **[CONFIRM PROVIDER RETENTION AND WHETHER CONTENT IS USED FOR MODEL TRAINING.]**

**Retention**

| Record | Period |
| --- | --- |
| Inactive support chats | 180 days after the last activity; a chat linked to an open ticket is protected while the ticket remains open |
| Closed or resolved support tickets | 365 days after the last activity |
| Buyback identity proofs | Deleted 90 days after the last update of a received, paid, rejected or cancelled request |
| OTP challenges | 10 minutes |
| Login sessions | 120 minutes of inactivity |
| Backups | 7 most recent, 16 daily and 8 weekly copies, then expiry under the backup schedule |
| Financial, order, repair, warranty and tax records | Retained for the period required by applicable tax, accounting, consumer-protection and warranty law under **[RETENTION SCHEDULE]** |
| Marketing consent and withdrawal records | For as long as we rely on the consent and the period needed to evidence it |
| Security and audit logs | For the configured log period and, where linked to a record, with that record |

We delete or anonymise data when it is no longer needed for these purposes, when a valid deletion request applies and no legal obligation requires retention, or when a dispute is resolved. Some records must be kept after account closure for tax, warranty or legal reasons; we limit them to what the law requires.

**Your choices and rights**

Subject to applicable law, you may ask for access to your data, a copy in a portable format, correction, erasure, withdrawal of consent, nomination of a person to act for you, and a grievance remedy. You can export chats, public ticket replies and service activity from **My profile**, and you can submit a deletion request there. We may need to verify your identity before acting. We aim to respond within 30 days of a valid request, or the period required by the applicable rules. If we cannot fulfil a request, we will explain why, subject to legal limits. You may complain to the grievance officer and, after the applicable escalation route, to the Data Protection Board of India. **[CONFIRM DPDP COMMENCEMENT AND RESPONSE DEADLINES.]**

**Security**

We use access controls, role-based staff permissions, TLS in transit, hashed passwords, private storage for identity proofs, masked analytics and access logging. No system is completely secure. If a breach affects you and notification is required by law, we will notify you and the regulator as required.

**Children**

Our services are for adults. We do not knowingly collect personal data from children. If you believe a child has provided data, contact **[PRIVACY CONTACT EMAIL]** and we will take appropriate steps.

**Cookies and local storage**

We use essential cookies and local storage for login sessions, cart, security tokens and preferences. Optional analytics or push notifications are used only where enabled and permitted. We do not use advertising cookies. You can control cookies in your browser, but blocking essential cookies may stop the service working. **[CONFIRM WHETHER A CONSENT BANNER IS REQUIRED FOR ANY OPTIONAL TOOL.]**

**Changes and contact**

We may update this notice for legal, security or service changes and will post the effective date. Material changes will be communicated where required. Privacy requests: **[PRIVACY CONTACT EMAIL]**. Grievance officer: **[GRIEVANCE OFFICER NAME/EMAIL]**. Postal address: **[REGISTERED ADDRESS]**.

*Effective date: [EFFECTIVE DATE]. Draft for legal review — not legal advice.*

---

### 3.3 Refund and Returns Policy

**Path:** `/refund-policy`

This policy explains returns, replacements and refunds for laptops bought from DeviceCare and for paid repair work. It does not reduce your statutory consumer rights.

**Laptop returns**

You may report a functional fault within **seven calendar days of delivery**. Contact **care@devicecare.in** or **[SUPPORT PHONE]** with your order code, a description and, where possible, photos or a video. Keep the device, accessories and packaging until the claim is decided.

We will inspect the device. If the fault is confirmed and was present or arose in normal use during the window, you may choose:

- a full refund; or
- an equivalent replacement from available stock.

If no equivalent is in stock, we will refund in full. We cover return freight for a confirmed functional fault. If inspection finds no covered fault, we will explain the finding and return the device; we may ask you to cover freight, and we will tell you the amount before shipping.

**What is not covered**

The seven-day remedy does not cover damage caused after delivery, liquid damage, unauthorised repair or modification, tampering, loss, theft, or a fault caused by misuse. Normal cosmetic wear disclosed in the listing is not a functional fault. These exclusions do not remove rights you have under consumer law for a defect that existed at sale.

**Refund timing and method**

We initiate an approved refund within **five working days of approval**. Your bank or payment provider then takes its own time to post the credit; that posting time is outside our control. Online payments are refunded to the original payment method. For cash on delivery, we refund to a bank or UPI destination in your name, verified with you, and give you a receipt. We may need identity and bank verification to prevent fraud.

If a payment was captured twice or in error, we refund the excess. If an order is cancelled before dispatch, see the Cancellation Policy.

**Repairs**

Diagnosis is free. If we cannot complete paid repair work, we refund the amount paid for the work not performed. If you decline a quote, you pay nothing for diagnosis. If work has begun and you cancel, we may charge only for work actually performed, agreed with you and recorded on the job. Parts already ordered specifically for your device may be charged only if we told you before ordering and you agreed. Warranty repairs follow the Warranty Policy.

**How to request**

Use **My orders** or **My repairs** in your account, or contact support with your order or job code. Keep the acknowledgement. We will tell you the inspection outcome, the remedy and the expected refund amount. If you disagree, ask for a review by **[ESCALATION CONTACT]**.

**Chargebacks and disputes**

Please contact us before raising a chargeback so we can inspect and resolve the issue. A chargeback does not remove the need for inspection, and we may provide the payment provider with the order, delivery and inspection records. Nothing here prevents you from using a statutory remedy.

*Effective date: [EFFECTIVE DATE]. Draft for legal review — not legal advice.*

---

### 3.4 Cancellation Policy

**Path:** `/cancellation-policy`

You can cancel or reschedule from your account or by contacting **care@devicecare.in** / **[SUPPORT PHONE]**. Keep the acknowledgement.

**Shop orders**

- **Before dispatch:** cancel free of charge. Any captured payment is refunded under the Refund and Returns Policy.
- **After dispatch:** the order cannot be cancelled in the ordinary way. You may refuse delivery where the courier allows it, or use the seven-day return remedy after delivery. Return freight follows the Refund and Returns Policy.
- **Before payment for a COD order:** cancel free of charge. Repeated refused COD orders may lead us to require prepayment for future orders.

**Repair bookings**

- **Before work starts:** cancel free of charge. This includes cancelling after diagnosis when you decline the quote. You pay nothing for diagnosis or a missed visit before work starts.
- **After work starts:** contact staff. We will stop work where possible and charge only for work actually performed, agreed with you and recorded on the job. Parts ordered specifically for your device may be charged only if we told you before ordering and you agreed.
- **Missed visit:** missed-visit fees are waived at launch. If that changes, we will publish the fee and tell you before you book.

**Buyback and scrap pickups**

Cancel or reschedule free of charge any time before the agent arrives. If the agent has already loaded or weighed items, the collection may proceed or be rescheduled; we will explain any completed payment or reversal. Repeated no-shows may lead us to ask for confirmation before accepting future bookings, but no pickup fee applies at launch.

**AMC**

AMC cancellation, part-year refunds and transfer terms are set in the contract. **[CONFIRM AMC CANCELLATION TERMS.]** Scheduled visits already performed and work already ordered may be charged.

**Refunds after cancellation**

Approved refunds follow the Refund and Returns Policy: initiated within five working days of approval, to the original method for online payments, or to a verified bank or UPI destination for COD. Bank posting time is separate.

**Who can authorise an exception**

Staff may adjust a charge or refund only within their documented authority. If you are offered an exception, ask for it in writing. A verbal estimate is not a final decision. Escalate an unresolved cancellation to **[ESCALATION CONTACT]**.

*Effective date: [EFFECTIVE DATE]. Draft for legal review — not legal advice.*

---

### 3.5 Shipping and Delivery Policy

**Path:** `/shipping-policy`

**Where we deliver**

We deliver laptops to pincodes shown as serviceable at checkout. Availability is checked before payment. If a pincode is not serviceable, checkout will not offer delivery; contact support for alternatives. We do not ship internationally.

**Charges**

Shipping is **₹0** to approved serviceable pincodes at launch. The price shown at checkout is the price you pay for delivery; there is no remote-area surcharge in this draft. If we later introduce a charge, it will be shown before payment and will not apply retrospectively.

**Dispatch and estimates**

We dispatch after payment confirmation, or after COD verification where COD is available. Our current estimate is **2–6 working days** after dispatch where the courier supports the route. An estimate is not a guarantee. Delays can follow weather, courier disruption, public holidays, address issues or events outside our control. We will share tracking where the courier provides it.

**Delivery proof**

The proof of delivery offered depends on the courier and pincode. It may be a signature, an OTP, a photograph or a named recipient. **[CONFIRM ACTUAL PROOF-OF-DELIVERY METHODS BY COURIER.]** We do not claim that every shipment is insured or that every delivery requires an OTP unless the courier terms and the order confirm it.

**Failed delivery**

Please give a complete address and a reachable phone number. If delivery fails because the address is wrong, the recipient is unavailable, or COD is refused, the courier may return the parcel. We will contact you to arrange redelivery or cancellation. Redelivery or return freight may apply where the failure is not our fault; we will tell you the amount first.

**Damage in transit**

If a parcel arrives visibly damaged, note it with the courier where possible, photograph it and contact us within **[DAMAGE REPORT DAYS]** days. Keep the packaging. We will inspect and arrange repair, replacement or refund under the Refund and Returns Policy.

**Pickup**

Store pickup is available only where the checkout or staff confirm it, at the stated location and staffed hours. **[CONFIRM PICKUP LOCATIONS AND WINDOWS.]** Do not travel to a location before staff confirm that the device is ready.

**Bulk and business deliveries**

Business e-waste collection and bulk equipment delivery are quoted separately. Coverage, loading, access and paperwork are confirmed in the quote.

*Effective date: [EFFECTIVE DATE]. Draft for legal review — not legal advice.*

---

### 3.6 Warranty Policy

**Path:** `/warranty`

This policy explains the warranty on a laptop bought from DeviceCare and on repair work. It sits alongside your statutory rights and the seven-day return remedy.

**Laptop warranty**

Each listing and invoice states the warranty period. The proposed launch laptops carry **six months of hardware cover from delivery**, including second-hand units. The open-box Lenovo IdeaPad Slim 5 is proposed at **12 months only if DeviceCare confirms in writing that it can honour that term**; otherwise the listing must state the confirmed period before sale. A listing without a stated period is not an offer of warranty beyond your statutory rights.

Cover applies to a failure in the covered hardware during normal use. We will inspect the device and repair or replace the failed part free of charge if the failure is covered. If we cannot repair it, we may replace the device with an equivalent or refund the covered amount, taking fair use and the original price into account. Cosmetic wear disclosed before sale is not a defect. Consumables and accessories may have shorter cover where stated before sale. **[CONFIRM BATTERY AND ACCESSORY EXCEPTIONS.]**

**What is not covered**

- Damage after delivery from accident, liquid, power surge, heat, misuse or neglect.
- Unauthorised repair, modification or tampering.
- Loss or theft.
- Software, operating-system, account, virus or data issues, unless caused by our work.
- Normal wear, including cosmetic marks disclosed in the listing.
- A device whose serial number or warranty seal has been altered or removed.

**Repair warranty**

Repair cover is **30, 90 or 180 days** for the service shown on the quote and invoice, measured from handover. It covers the replaced part and our workmanship. It does not cover a new fault, new physical or liquid damage, misuse, or work by another repairer. If a covered repair fails, we will inspect and repair or replace the failed part free of charge. Transport arrangements and who pays them are confirmed when you raise the claim. **[CONFIRM TRANSPORT COST ALLOCATION.]**

**How to claim**

Raise a claim from **My repairs** or **My orders**, or contact **care@devicecare.in** / **[SUPPORT PHONE]** with the order or job code, serial number, a description and photos where possible. Keep the invoice and any repair report. We may ask you to bring or send the device for inspection. A claim is not accepted until we confirm coverage after inspection.

**Your rights**

This warranty is in addition to your statutory consumer rights. Nothing here excludes a remedy for a defect that existed at sale or a right that cannot be excluded by law. If you disagree with a coverage decision, ask for a review by **[ESCALATION CONTACT]**.

*Effective date: [EFFECTIVE DATE]. Draft for legal review — not legal advice.*

---

### 3.7 Buyback Terms and Conditions

**Path:** `/buyback-terms`

These terms apply when you sell a device to DeviceCare through the buyback service.

**Your declaration**

By submitting a device you confirm that:

- you are the lawful owner, or are authorised by the owner to sell it;
- it is not stolen, lost, blocked, under finance, lease, insurance claim or dispute;
- any activation lock, iCloud, Google, Microsoft or other account lock has been removed and you will provide the credentials needed to verify that;
- the model, variant, serial or IMEI, condition, accessories and repair history you describe are accurate;
- you have backed up and may lawfully erase the data on it.

You must not submit a device you do not own or are not authorised to sell. We may ask for proof of ownership or photo ID.

**Estimate and inspection**

The online amount is an **indicative estimate**, not a binding offer. We inspect the device, verify the model, serial or IMEI, condition and accessories, and check for activation locks and ownership flags. We explain any deduction and show the final amount. The final offer may be lower or, where the device is better than described, higher. We pay only after you accept the final amount.

**Identity verification**

We request photo ID only where our documented rule requires it for the device or transaction. The file is stored privately, access is limited to authorised staff, and it is deleted 90 days after the last update of a received, paid, rejected or cancelled request, unless a legal obligation or a specific investigation requires longer retention. We may record the ID type and verification outcome without keeping the image longer than necessary. **[CONFIRM ID-PROOF TRIGGER AND AUTHORISED ROLES.]**

**Payout and title**

After you accept, we pay by bank transfer or UPI to an account in your name, or by another method we agree in writing. We give you a receipt. Title to the device passes to DeviceCare when the payment is successfully made. Until then, you remain the owner. You are responsible for any bank charges or incorrect details you provide.

**If you decline**

If you decline the final offer, we will return the device in the condition in which we received it, using the arrangement confirmed at inspection. **[CONFIRM WHO PAYS RETURN TRANSPORT FOR A DECLINED DEVICE.]** If the device was collected from you, we will agree a return method and time. We may retain a device while we verify ownership or a legal flag.

**Stolen or disputed devices**

If a device is reported stolen, blocked, subject to a police or insurer request, or otherwise disputed, we will withhold payment and may hand the device to law enforcement or the rightful owner as required. We may keep records of the check and the outcome for the period needed to respond to the dispute.

**Data**

Back up and erase your data before handover where you can. We wipe or destroy storage before resale or recycling, and we do not promise to recover data. We are not responsible for data left on a device you sell.

**Changes and contact**

We may update these terms and will post the effective date. The terms in force when you accept the final offer apply to that sale. Questions: **care@devicecare.in** / **[SUPPORT PHONE]**. Grievance: **[GRIEVANCE OFFICER NAME/EMAIL]**.

*Effective date: [EFFECTIVE DATE]. Draft for legal review — not legal advice.*

---

### 3.8 E-Waste Policy

**Path:** `/ewaste-policy`

DeviceCare collects and routes electronic waste only through authorised channels. Our recycling partner is **[RECYCLER NAME/REGISTRATION]**, authorised under **[CPCB/SPCB AUTHORISATION NUMBER]**. **[CONFIRM THE AGREEMENT AND TERRITORY.]** If a collection depends on a partner or authorisation that is not in place, we will not advertise or accept that collection.

**What we collect**

We publish the items we accept and the unit used for each rate (kilogram or piece). We do not accept radioactive, biomedical, explosive, leaking or otherwise hazardous waste, and we may refuse an item that is unsafe, unlawfully obtained or outside the partner's authorisation. Business e-waste is quote-based and may have a minimum volume. Household collections are subject to the rates and pincodes shown at booking.

**Pickup and handover**

Book a slot for an available pincode. The agent will check the items, weigh or count them where applicable and record the amount. You receive a handover receipt showing the items, quantity and amount. Keep it. The receipt is evidence of handover, not a recycling certificate.

**Data destruction**

Before refurbishment, resale or dismantling, we attempt to erase storage using the method recorded for the consignment. Where a device cannot be wiped, is encrypted and inaccessible, or fails the wipe, we route the storage to physical destruction through the authorised partner where that service is available. We do not claim a specific technical standard, such as NIST 800-88 purge, unless the partner has provided evidence for that consignment. **[CONFIRM THE ACTUAL WIPE METHOD AND FAILED-MEDIA PROCEDURE.]**

**Certificates**

We issue a recycling or data-destruction certificate only for a consignment the named partner can trace and evidence. The certificate states the issuer, date, items or serials, weight where known and the service performed. A certificate is not issued for a collection the partner cannot trace. **[ATTACH SAMPLE CERTIFICATE AND NAME THE ISSUER.]**

**Ownership and lawful handover**

By handing over an item, you confirm you are its lawful owner or are authorised to dispose of it, and that it contains no hazardous substance we have not agreed to accept. You are responsible for removing or backing up data before handover. We are not responsible for data left on an item.

**Records**

We keep handover, weight, certificate and partner records for the period required by applicable environmental and tax law and our agreement with the partner. **[CONFIRM RECORD OWNER AND RETENTION.]**

**Household and business scope**

Household pickup covers the items and quantities shown at booking. Business e-waste is quoted after we understand the volume, locations, access, data requirements and paperwork. A business quote may require a site visit, a minimum volume and an authorised signatory. **[CONFIRM WHICH BUSINESS COLLECTIONS THE PARTNER COVERS.]**

**Contact**

Questions or a copy of a certificate: **care@devicecare.in** / **[SUPPORT PHONE]**. Recycler: **[RECYCLER NAME/REGISTRATION]**. Grievance: **[GRIEVANCE OFFICER NAME/EMAIL]**.

*Effective date: [EFFECTIVE DATE]. Draft for legal review — not legal advice.*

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
