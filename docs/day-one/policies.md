# Day-one policies for owner and legal review

**All eight launch approvals are pending.** The quoted paragraphs below are the text currently served on staging, with their original headings and wording. Notes outside the quotations are for review. The application currently flags `/privacy-policy` for legal review. The other seven pages have no application review flag and still need a recorded day-one decision.

Review the proposed decision for each page. Enter **Accept proposal**, **Amend** with the replacement text, or **Defer** in the register. Record the reviewer, owner and effective date. The quoted text and its fingerprint identify the staging version reviewed. Only the proposal and confirmation paragraphs describe suggested changes.

## Approval register

| Staging page | App review flag | Owner decision | Recommended disposition | Reviewer / owner / effective date |
| --- | --- | --- | --- | --- |
| `/terms` | Clear | Pending | Revise quote and remedies | — |
| `/privacy-policy` | Set | Pending | Hold for privacy review | — |
| `/refund-policy` | Clear | Pending | Revise refund and replacement terms | — |
| `/cancellation-policy` | Clear | Pending | Remove discretionary fees | — |
| `/shipping-policy` | Clear | Pending | Keep checkout shipping at ₹0 | — |
| `/warranty` | Clear | Pending | Make coverage SKU-specific | — |
| `/buyback-terms` | Clear | Pending | Revise acceptance and proof handling | — |
| `/ewaste-policy` | Clear | Pending | Defer unsupported collection claims | — |

## Positions shared across pages

| Conflict | Day-one recommendation |
| --- | --- |
| Free diagnosis versus ₹299 fee | ₹0 diagnosis in all offered modes, including a declined quote. Waive cancellation and no-show fees before work starts. |
| Replacement versus refund | Give the customer a choice for a confirmed functional fault reported within 7 calendar days of delivery. Offer a full refund if replacement stock is unavailable. |
| Shipping fees | Charge ₹0 outbound shipping within approved pincodes. Remove the remote surcharge from the proposed copy. |
| Blanket retention versus record-specific periods | Keep the chat, ticket and ID-proof rules in the privacy proposal. Obtain a separate schedule for financial, booking and warranty records. |

## Terms of Service

> The terms that govern DeviceCare services.

Staging path `/terms` · Body SHA-256 `9466cf157acc435c532ccadffe1927eb081fb4d728c1c683046058e7dfaeb550`

**Recommended decision.** Keep quotes valid for 7 calendar days from issue and start repairs only after customer acceptance. Apply free diagnosis across offered modes. For an inspected functional fault reported within 7 days of delivery, give the customer a choice of a full refund or an available equivalent replacement. Show the hardware warranty on each SKU and invoice.

**You still need to confirm.** Approve the quote period, scope of free diagnosis and customer choice of remedy. Confirm the final terms use the same windows and exclusions as the returns and warranty pages.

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

**Recommended decision.** Describe the device, contact, chat, ticket, ID-proof and payment data actually handled. State that the selected processor handles payment credentials and DeviceCare retains transaction references, amounts and statuses. Use the configured rules of 180 days for inactive chats, with open tickets protected, and 365 days for closed or resolved tickets after their last activity. Private buyback proofs become eligible for deletion 90 days after the last update of a received, paid, rejected or cancelled request. List invoice, booking and warranty records separately and retire the blanket eight-year booking claim pending a documented schedule.

**You still need to confirm.** Supply the legal entity, named grievance officer, monitored contacts, actual processors and a record-by-record retention schedule. Confirm access, correction, deletion and escalation handling with the privacy reviewer, including the applicable rights and response deadlines on the launch date. Keep this page flagged until that reviewer approves the final wording.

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

**Recommended decision.** For any included launch laptop, accept a functional-fault request within 7 calendar days of delivery. After inspection confirms the fault, let the customer choose a full refund or an in-stock equivalent replacement. Offer the full refund if an equivalent is unavailable. Recommend DeviceCare cover return freight for a confirmed fault. Initiate an approved refund within 5 working days of approval, with bank posting time shown separately. Refund online payments to the original method. For COD, use a verified bank or UPI destination agreed with the customer. If a paid repair cannot be completed, refund the unperformed work. Diagnosis carries a ₹0 fee.

**You still need to confirm.** Approve coverage across the sale conditions, who inspects and pays return freight, the refund initiation target and COD payout process. Confirm that exclusions apply only to faults caused by subsequent damage or tampering. Have the reviewer check customer rights and the final wording.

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

**Recommended decision.** Offer free shop cancellation before dispatch. Route a captured payment into a refund, and give the customer the return route after dispatch. For repair bookings, allow free cancellation before work starts, including after diagnosis if the quote is declined. If approved work has begun, ask staff to agree and document any charge for work actually performed. Allow free scrap and buyback cancellation or rescheduling before collection. Waive missed-visit fees at launch.

**You still need to confirm.** Approve these cut-offs and the ₹0 fees. Confirm how a customer contacts staff after technician dispatch or after repair work starts, and who authorises any adjustment or refund.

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

**Recommended decision.** Offer free shipping to approved serviceable pincodes. Show delivery availability and an estimate before payment. Omit the discretionary remote surcharge. Treat 2–6 working days as a proposed estimate where the courier can support it. Defer claims of universal insurance, signature or OTP delivery, a remote extension or four-hour Bengaluru pickup until the actual arrangements support them.

**You still need to confirm.** Name the dispatch and pickup premises. Confirm the pincode list, ₹0 shipping, delivery estimates, courier and insurance terms, proof of delivery and staffed pickup window. Mark unsupported services as deferred.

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

**Recommended decision.** Offer 6 months of hardware cover from delivery on the proposed launch laptops, including second-hand units. For the held open-box IdeaPad Slim 5, propose 12 months only once DeviceCare confirms it can honour that term. Honour the listed 30-, 90- or 180-day repair warranty on the replaced part and workmanship from completed service. For a covered warranty claim, inspect and repair or replace the failed part free of charge. Preserve the separate seven-day fault-return remedy. Disclose existing cosmetic wear on the listing.

**You still need to confirm.** Confirm the periods, who pays parts, labour and transport, the claim contact, and any battery or accessory exceptions disclosed before sale. For the Lenovo, identify whether DeviceCare or the manufacturer provides cover and document the 12-month commitment.

**Current staging wording**

> **Warranty policy**
>
> Repair warranties range from 30 to 180 days depending on the service and part. Refurbished laptops include a 6-month hardware warranty.
>
> Warranty claims can be raised from your account. We will inspect the device and repair or replace the failed part free of charge if the fault is covered.

## Buyback Terms & Conditions

> Seller declaration, ownership and payout terms.

Staging path `/buyback-terms` · Body SHA-256 `e4b999119a1ac6da6cbc3f2a17287f92fc9f4e7235889554f3d1e5d7c3483cb0`

**Recommended decision.** Keep indicative quotes subject to physical inspection. Explain any deduction and obtain the seller’s acceptance of the revised amount before payout. Recommend manual bank or UPI payment after acceptance, with a receipt and transfer of title on successful payment. If the seller declines, arrange return of the device. Use private ID-proof upload only under a documented verification rule, with access limited to authorised staff.

**You still need to confirm.** Confirm ownership and activation-lock checks, the ID-proof trigger and authorised roles, payout timing, and who covers a declined device’s return. Approve the retention and suspected-stolen-device procedure with the reviewer. Defer any operation that depends on an unapproved procedure.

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

**Recommended decision.** Defer e-waste collections that depend on an unverified recycler. For approved collections, issue a handover receipt. Offer a recycling or destruction certificate only for a consignment the named partner can trace and evidence. Describe the actual wiping method and procedure for failed or unwipeable media. Omit blanket purge, landfill and certification claims until supported.

**You still need to confirm.** Supply the partner’s registration and agreement, accepted materials, service territory, certificate issuer and sample, and the procedure for media that cannot be wiped. Confirm which household and business collections the partner covers and name the owner of the handover records.

**Current staging wording**

> **E-waste policy**
>
> We collect e-waste only through authorised channels and issue a recycling certificate for every business consignment. Household pickups receive a payment receipt and, on request, a data-destruction certificate.
>
> Devices are wiped to NIST 800-88 purge standards before refurbishment or dismantling. Batteries, toner and CRTs are routed to CPCB-authorised recyclers; nothing is sent to landfill or informal dismantlers.
>
> We do not accept radioactive, biomedical or explosive waste. Customers confirm lawful ownership of every item handed over.

The privacy reviewer can check commencement dates against the Ministry’s published materials. [DPDP Rules and enforcement timeline](https://www.meity.gov.in/documents/act-and-policies/digital-personal-data-protection-rules-2025-gDOxUjMtQWa)

Read-only staging snapshot, 6 December 2026 at 21:31 IST, release `4dbb653a8a2b`. The database body of each page is the version used for the fingerprint. [Business details](business-details.md) · [Inventory decisions](inventory.md)
