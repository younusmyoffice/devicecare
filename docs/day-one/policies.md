# Day-one policies for owner and legal review

**All eight launch approvals are pending.** The quoted paragraphs below are the text currently served on staging, with their original headings and wording. Notes outside the quotations are for review. The application currently flags `/privacy-policy` for legal review. The other seven pages have no application review flag and still need a recorded day-one decision.

For each page, write **Approve current text**, **Replace with attached wording**, or **Defer** in the register. Identify any replacement by filename or revision and supply the final text. Record the reviewer, owner and effective date. Each section gives a version fingerprint from the staging HTML so the reviewed wording can be matched at handoff.

## Approval register

| Staging page | App review flag | Launch decision | Replacement / version | Reviewer / owner / effective date |
| --- | --- | --- | --- | --- |
| `/terms` | Clear | Pending | — | — |
| `/privacy-policy` | Set | Pending | — | — |
| `/refund-policy` | Clear | Pending | — | — |
| `/cancellation-policy` | Clear | Pending | — | — |
| `/shipping-policy` | Clear | Pending | — | — |
| `/warranty` | Clear | Pending | — | — |
| `/buyback-terms` | Clear | Pending | — | — |
| `/ewaste-policy` | Clear | Pending | — | — |

## Wording to reconcile across pages

- **Diagnosis and cancellation.** Public repair pages offer free diagnosis. A repair record starts with a ₹299 inspection fee. Agree when a charge arises and carry that wording into the booking and refund terms.
- **Returns and warranty.** The app’s return window is seven days from delivery. The terms describe replacement for a functional fault, while the refunds page also offers a full refund. Agree the choice of remedy and each SKU’s warranty term.
- **Shipping.** Shop checkout charges ₹0 for shipping. Approve or revise the shipping page’s optional remote surcharge before publication.
- **Retention.** Staging defaults are 180 days for inactive chats, 365 days for completed tickets and 90 days for closed buyback ID proofs. These cover different records from the eight-year booking period in the privacy text. Specify the purpose, trigger and approved period for each.

## Terms of Service

> The terms that govern DeviceCare services.

Staging path `/terms` · Body SHA-256 `9466cf157acc435c532ccadffe1927eb081fb4d728c1c683046058e7dfaeb550`

**Pending decision.** Confirm the 7-day repair quote validity, scope of the part and workmanship warranty and damage exclusions. Agree how the 7-day replacement promise fits the refund policy’s full-refund option, and identify SKU-specific warranty exceptions.

**Current staging wording**

> **Terms of service**
>
> All repairs are subject to diagnosis. Quotes are valid for 7 days. Warranty covers the replaced part and workmanship, and excludes physical or liquid damage after service.
>
> Buyback offers are confirmed after physical inspection. Devices with activation locks or missing components may receive a revised offer.
>
> Refurbished laptops carry a 6-month warranty unless stated otherwise, with a 7-day replacement window for functional faults.

## Privacy Policy

> How DeviceCare collects, uses and protects your data.

Staging path `/privacy-policy` · Body SHA-256 `e0ddb99164bd3e231d091992ca1a0c2c38f13ec58a13f5e1aa9e7546a9e43775`

**Pending decision.** Identify the legal entity, monitored privacy mailbox and named grievance officer. Have the reviewer verify the DPDP wording, rights, escalation route, 30-day response promise and stated eight-year booking retention. Reconcile the payment-data statement with the selected processor and the payment references, amounts and statuses DeviceCare stores. Confirm how private buyback ID proofs, chat, ticket records and any selected AI or messaging providers are described. Supply final public wording in place of the template review note.

**Current staging wording**

> **Privacy policy**
>
> We collect only the information needed to deliver repairs, buybacks, orders and pickups: your name, contact details, address and device information. We never sell personal data. Payment data is handled by Razorpay and never stored on our servers.
>
> **Data retention**
>
> Booking records are retained for 8 years to satisfy tax and warranty obligations. You can request deletion of marketing preferences at any time.
>
> **Your rights under the DPDP Act, 2023**
>
> You may access, correct, port or erase your personal data, withdraw consent, and nominate a person to exercise your rights. Requests are actioned within 30 days. Our grievance officer is reachable at grievance@devicecare.in; unresolved complaints can be escalated to the Data Protection Board of India.
>
> We process data on the lawful bases of consent and legitimate use for services you request. Consent for marketing is separate and can be withdrawn at any time.
>
> **Contact**
>
> Write to care@devicecare.in for any privacy request. This template must be reviewed by a lawyer before launch.
>
> **Support chat and tickets**
>
> We store chat messages, support tickets and service activity to answer requests and help our staff follow up. Authorized support staff can read transcripts. We mask email addresses and phone numbers in analytics. By default we retain inactive chats for 180 days. Your account data download includes your chats, public ticket replies and service activity. You can request deletion from My profile.

## Refund & Returns Policy

> Returns, replacements and refunds at DeviceCare.

Staging path `/refund-policy` · Body SHA-256 `382920d6446a391057befab9937b9fd8e19f3263b5fc15f2d91a3dbcef5fa1ba`

**Pending decision.** Confirm which grades and conditions qualify, the 7-day window from delivery, exclusions, inspection process and whether the customer may choose replacement or full refund. Specify diagnostic-fee treatment, the refund destination for each payment method including COD, and whether 5–7 working days means initiation or receipt.

**Current staging wording**

> **Returns and refunds**
>
> Refurbished laptops can be returned within 7 days of delivery for a replacement or full refund if there is a functional fault. Physical damage, liquid damage and tampering void this policy.
>
> Repair payments are refundable only if the repair cannot be completed. Diagnostic fees, where applicable, are non-refundable.
>
> Refunds are processed to the original payment method within 5–7 working days.

## Cancellation Policy

> How to cancel orders, repairs and pickups.

Staging path `/cancellation-policy` · Body SHA-256 `a9f351e3084dba0cef95ad2955d8664624859ae84585fa02ab8e17db51506b39`

**Pending decision.** Confirm the cut-offs for shop dispatch, technician dispatch and agent arrival, and the refund process after payment. Resolve the ₹299 inspection setting and the free-diagnosis promise. Supply any no-show fee, when it applies and how the customer accepts it, or remove the fee statement.

**Current staging wording**

> **Cancellation**
>
> Shop orders can be cancelled free of charge before dispatch from your account. After dispatch, the return policy applies.
>
> Repair bookings can be cancelled before the technician is dispatched. Once a technician reaches the site, the inspection fee may apply.
>
> Scrap and buyback pickups can be rescheduled or cancelled any time before the agent arrives. Repeated no-shows may attract a pickup fee.

## Shipping & Delivery Policy

> Delivery timelines, charges and coverage.

Staging path `/shipping-policy` · Body SHA-256 `6b96704fb611d0c67db8b4a5dd9f241c29fe4b3d747edd6a787fe4b4b965e053`

**Pending decision.** Confirm the warehouse and pickup address, 2–6 working day delivery promise, insurance, OTP/signature and 4-working-hour pickup. Identify remote pincodes, any 2–3 day extension and the actual surcharge or free-shipping rule. Staging checkout currently charges ₹0 for shipping.

**Current staging wording**

> **Shipping**
>
> Refurbished laptops ship free across serviceable pincodes in 2–6 working days. Orders are dispatched after payment confirmation (or COD verification) from our Bengaluru warehouse.
>
> Every shipment is insured and requires an OTP or signature at delivery. Store pickup is available in Bengaluru within 4 working hours of order confirmation.
>
> Remote pincodes may need an extra 2–3 days; our team will call you if a courier surcharge applies.

## Warranty Policy

> What is covered by DeviceCare warranties.

Staging path `/warranty` · Body SHA-256 `1d575de26f66c45ad045a23cf1d894906ad64b4d49d13c05c059fc3b21293fe1`

**Pending decision.** Confirm repair periods by service (30, 90 or 180 days), coverage of parts and labour, exclusions and the claim route. State terms by sale condition and SKU, including the 12-month open-box Lenovo IdeaPad Slim 5. Confirm costs and the repair-or-replace remedy.

**Current staging wording**

> **Warranty policy**
>
> Repair warranties range from 30 to 180 days depending on the service and part. Refurbished laptops include a 6-month hardware warranty.
>
> Warranty claims can be raised from your account. We will inspect the device and repair or replace the failed part free of charge if the fault is covered.

## Buyback Terms & Conditions

> Seller declaration, ownership and payout terms.

Staging path `/buyback-terms` · Body SHA-256 `e4b999119a1ac6da6cbc3f2a17287f92fc9f4e7235889554f3d1e5d7c3483cb0`

**Pending decision.** Confirm ownership and lock checks, when ID proof is required, which staff may view it, payout timing and method, how revised offers are accepted, when title transfers and how suspected stolen devices are handled.

**Current staging wording**

> **Buyback terms**
>
> By selling a device you declare that you are the lawful owner, the device is not stolen or under finance, and any activation lock, iCloud or Google account has been removed. Photo ID may be requested for high-value devices.
>
> Quotes are indicative until physical inspection. The final offer may change if the device condition, serial number or accessories differ from the declaration.
>
> Payouts are made by UPI or bank transfer after inspection and acceptance. Once paid, the device becomes our property and may be refurbished, sold for parts or recycled.
>
> Devices reported stolen will be handed to law enforcement and the payout withheld.

## E-Waste Policy

> Responsible recycling, data destruction and compliance.

Staging path `/ewaste-policy` · Body SHA-256 `27f4d6749eee0e6ef7c781fc43a9ac1b592c34a5469e2a13dd91cec90e090285`

**Pending decision.** Name the collection and recycling partners. Supply their applicable authorisations, validity dates and accepted materials. Verify the wiping procedure, certificate issuer and records supporting the stated disposal, no-landfill and certificate promises. Approve exceptions for devices that cannot be wiped or provide revised wording.

**Current staging wording**

> **E-waste policy**
>
> We collect e-waste only through authorised channels and issue a recycling certificate for every business consignment. Household pickups receive a payment receipt and, on request, a data-destruction certificate.
>
> Devices are wiped to NIST 800-88 purge standards before refurbishment or dismantling. Batteries, toner and CRTs are routed to CPCB-authorised recyclers; nothing is sent to landfill or informal dismantlers.
>
> We do not accept radioactive, biomedical or explosive waste. Customers confirm lawful ownership of every item handed over.

Read-only staging snapshot, 6 December 2026 at 21:31 IST, release `4dbb653a8a2b`. The database body of each page is the version used for the fingerprint. [Business details](business-details.md) · [Inventory decisions](inventory.md)
