# mydeviceservice launch blockers

## Current · 15 December 2026

The launch covers laptop, MacBook and desktop repairs. Standard prices for all 53 catalogue entries are approved. Diagnosis and default pickup are free. A written quote after diagnosis sets the final price. No catalogue price confirmation or retail stock is needed for this release.

| Who | Still needed before release |
| --- | --- |
| Lawyer and owner | Keep AI off at launch. Before any future activation, will counsel approve the [Anthropic disclosure](docs/AI-ASSISTANT.md) and changed staff-only wording? Which model, rates, transfer safeguards and daily cap does the owner authorise? This does not block staff chat. |
| Owner | Which Google Business review URL should receive ratings? Review invitations stay off while the link is blank. |
| Owner | What are the waiver and refund limits for an admin and a store manager, in rupees? All four are ₹0 until authorised. Should the unclaimed-device notice and disposal process be enabled? It stays off. Reminders still run. |
| Owner | Confirm who handles grievances and privacy replies at contact@mydeviceservice.com. Confirm the staff accounts and sign off the trial. Record staff authority for charge and refund exceptions. The [approved policies](docs/legal/final/README.md) were revised in b227c13. They now specify contact@mydeviceservice.com and a 30-day repair warranty from handover. Diagnosis and data services have no warranty. |
| Owner | Enrol the staff account in two-step login at `/account/authenticator` and store the eight recovery codes. Production has one staff account; enrolment is due seven days after the 15 December deploy, after which panel access is blocked. Create and enrol any further staff accounts. (Done 15 December: the legacy file inventory on production found 0 public files, so nothing needed moving.) |
| Release engineer | Verify the website, templates and stored settings against the 14 December texts before publication. Check uncertain-outcome quote disclosure, warranty and claim eligibility, including non-repair services. The catalogue has 45 repairs at 30 days and 8 diagnosis or data entries at zero. |
| Owner and operations | Review the [pickup list](docs/SERVICE-AREA.md) against actual routes in Admin → Settings → Service area. The 102 city PINs are selected by default. Keep the additional 33 Karnataka PINs disabled until the owner confirms the routes. The revised legal text is approved. Verify special offices, airport and mixed district entries individually. No radius or cross-state pickup. |
| Owner | Approve the [11 draft FAQs](docs/FAQ-DRAFT.md) before any publication. They remain unpublished. The import refuses production and was exercised only against a disposable local test database. |
| Owner | Website email now sends through Brevo from contact@mydeviceservice.com (see [the deploy log](docs/DEPLOY-LOG.md)); the test message and health check passed. Confirm the test email arrived in contact@, then check one real customer sign-in code, a quote and a ready message before opening. Renew the Brevo SMTP key before 15 December 2027, or sooner if the site sends nothing for 90 days. |
| Owner and payment administrator | Configure live Cashfree credentials privately and explicitly authorise a controlled payment and transfer verification. Only local fakes and signed fixtures were used here. Keep the temporary hosted payment block while payments are simulated. |
| Owner | Decide when to open publicly. Production runs `ff719aa` since 15 December (see [the deploy log](docs/DEPLOY-LOG.md)): migrations applied, upload and database backups reach local and B2, scheduler and queue running. `app:go-live-check` fails only on `APP_ENV=staging`, noindex, `PAYMENT_MODE=fake` and the three Cashfree keys. Switching to production mode and removing noindex waits for the owner. |

## Historical handoffs

The dated notes below describe prior environments and broader releases. The current table supersedes earlier price, warranty, stock, service and activation requests for this launch.

## Repair-only launch handoff, 12 December 2026

- **Production was not deployed.** Engineering prepared and tested the repair-only
  launch on dev and staging; the owner deploys production when ready. Use
  [PRODUCTION-DEPLOY.md](docs/PRODUCTION-DEPLOY.md) for the exact flags, Cashfree,
  email and no-GST settings.
- **Cashfree live credentials.** Production needs the live client ID, secret and
  webhook signing secret. Do not add Razorpay keys; `ACTIVE_PAYMENT_GATEWAYS=cashfree`
  validates only the active gateway. `PAYMENT_MODE=live`. Until the transfer test
  passes, use the Cashfree sandbox only.
- **No GST registration at launch.** `BUSINESS_GST_REGISTERED=false` keeps GSTIN,
  HSN/SAC, tax splits and "incl. GST" labels out of new records. Set it to `true`
  only after the GSTIN is issued; existing records are not rewritten.
- **SMS, WhatsApp and courier are disabled by owner decision.** `SMS_DRIVER`,
  `WHATSAPP_DRIVER` and `SHIPPING_DRIVER` are `disabled`; the go-live check reports
  them as explicit disabled settings. Enable each only with approved credentials,
  templates and providers.
- **Shop, buyback and scrap are off.** Keep `FEATURE_SHOP=false`,
  `FEATURE_BUYBACK=false` and `FEATURE_SCRAP=false` until stock, serial counts,
  payouts and recycler agreements are approved. Turning a flag on restores routes,
  menus, sitemap entries and AI tools.
- **Day-one catalog inputs remain open.** Photos, the physical count, suppliers and
  final price/warranty terms in the day-one section below still need owner approval.
- **Staff trial completed.** The four repair-trial accounts were disabled and their
  credential file deleted after sign-off. See [STAFF-TRIAL.md](docs/STAFF-TRIAL.md)
  for results and the three role defects fixed during the trial.

## Staging day-one review, 10 December 2026

- **All 12 published SKUs need real unit photos.** The owner supplied no photo folder, so every product uses the photo-unavailable placeholder. DCL-FM15IN2N, DCL-GL12DKHC, DCL-MHQOIBWJ, DCL-WYXUK225, DCL-TV4LSWUV, DCL-GF0PIHUA, DCL-1QZ4XDCJ, DCL-BVYTXAY9, DCL-TPIFNJNE, DCL-QQ53IWST, DCL-AX8BU46B and DCL-VPGEBP20 each need SKU-prefixed, real unit photos before production approval. Imported source-listing images are not evidence of the unit for sale.
- **The physical stock count is still outstanding.** Staging publishes stock 2 for every SKU, because that is the count of available serial units. Eight SKUs previously showed a higher catalog quantity (3 or 4); those figures are superseded on staging but not physically reconciled. A dated count sheet must match units to serials before any SKU is sold.
- **Staging has no suppliers.** The admin serial-unit form lists only active suppliers and the supplier field is optional, so staff must create a supplier under **Repairs & Service → Suppliers** before recording purchase costs. No production supplier list has been approved.
- **Prices and warranties remain proposals.** All values match `docs/day-one/forms/inventory.csv` (GST-inclusive, 6 months except DCL-TPIFNJNE at 12 months). Owner confirmation is required, including the 12-month open-box exception and grade C condition for DCL-QQ53IWST.
- **Staging publication is not production approval.** The 12 products carry the admin note **staging review — not yet approved for production**. The other 3,245 imported previews remain unpublished.

## Launch preparation handoff, 10 December 2026

- **Staging staff trial is complete.** The four repair-only accounts were provisioned
  on staging on 12 December, used for the role scripts, then disabled and their
  credential file deleted. [STAFF-TRIAL.md](docs/STAFF-TRIAL.md) records the results,
  screenshots and the three role fixes. A pickup-agent trial remains for when buyback
  and scrap are enabled.
- **Owner intake files need real inputs.** Complete [inventory.csv](docs/day-one/forms/inventory.csv) against a dated physical count with approved photos, the [business-details.xlsx](docs/day-one/forms/business-details.xlsx) decisions, and the [policy-decisions.csv](docs/day-one/forms/policy-decisions.csv) Accept/Amend/Defer entries. Application steps are in the [forms README](docs/day-one/forms/README.md).
- **Human execution still required.** Run the role scripts in [STAFF-TRIAL.md](docs/STAFF-TRIAL.md), the 15-minute [phone test](docs/PHONE-TEST.md) on a real Android phone and iPhone, and the [production cutover](docs/PRODUCTION-PLAN.md) only after the owner authorizes it. Do not use live payments, messages or customer data for any of these.

## Day-one approvals and deployment inputs, 6 December 2026

The three review files are ready. Complete the sign-off fields in these drafts or provide an approved replacement for the affected rows or policy.

1. [Inventory](docs/day-one/inventory.md) — approve or amend the four conditional candidates and eight holds. Every inclusion needs the dated physical count, serial match, tested grade, price/GST, warranty and approved unit photos. Eight candidates need catalog quantities reconciled with available serials. All imported previews stay unpublished.
2. [Business details](docs/day-one/business-details.md) — confirm identity and invoice details, service and city rate cards, coverage, working hours and slot capacity. The staging inspection fee and AMC counts are approved. Confirm production pricing and effective date, quote terms, margins, named staffing and service-level coverage before offering each plan.
3. [Policies](docs/day-one/policies.md) — accept, amend or defer each recommended change and record the reviewer and effective date. Confirm the fault-return remedy, refund handling and shipping area, and supply privacy contacts, record-specific retention and recycler evidence. The privacy review flag remains set.
4. Provide the production domain, isolated hosting and database target, off-site backup destination and access owner.
5. Name the enabled services and identify their sandbox accounts, test recipients and server-side credential and webhook references.

The owner authorized standard staging defaults on 6 December. Staging uses INR, Asia/Kolkata, manual payouts, fake payments and AI, and log transports for OTP and messaging. Existing rates, service areas, capacity and policies in the checklist remain staging references. The default publication rule is draft until an approved SKU is supplied. The remaining legal-review flag on `/privacy-policy` requires reviewed wording or explicit approval of the identified policy version. A production host and provider-owned sandbox accounts require specific identifiers.

A second staging inspection on 6 December found 3,257 drafts, including all 3,245 source previews. The flagged page is still `/privacy-policy`. The configured Razorpay and Cashfree collections credentials, MSG91 auth key, WhatsApp token, Shiprocket token and inbound Mailgun/Twilio signing credentials were absent on staging. To run provider end-to-end checks, identify each launch provider, its sandbox account or test recipient, and its server-side secret references. Enter the owner decisions in the three linked drafts and identify the production target and backup destination.

Production cutover is held until the owner explicitly replies **go live**. Live payments require separate approval.

## Decisions and access the owner still needs to provide

| Owner input | What engineering will do with it |
|---|---|
| **Launch inventory.** Supply the day-one SKUs with DeviceCare quantities, condition, selling price, warranty and approved photos. Of 3,245 imported previews, 720 have no usable source photo. The owner directed that previews stay unpublished. Identify the approved SKUs to publish. | Publish the approved subset and repeat the storefront visual and checkout checks against that inventory. |
| **Services and identity.** Approve repair prices, scrap buy rates, service cities and pincodes, appointment hours, staff capacity, logo, public phone, email, address and GST details. | Configure bookings and quotes and check customer-facing details. |
| **Policies and support.** Provide reviewed privacy, returns, e-waste and grievance wording, the grievance contact and recycler authorization or agreement applicable to the services offered. Approve support hours, response targets and retention periods (currently 180 days for inactive chats, 365 for completed tickets and 90 for closed buyback proofs). | Publish the approved policies and configure support and retention. |
| **Collections and email.** Confirm the Cashfree live account and authorized sender mailbox. Supply the Cashfree client ID, secret and webhook signing secret plus SMTP credentials through the deployment secret store. Production is Cashfree-only; Razorpay keys stay blank. | Configure the production gateway, signed callbacks and email OTP. Manual payouts already pass the check. Automatic payouts need a separately approved payout account only if requested. |
| **GST.** Confirm whether the business is registered. Launch keeps `BUSINESS_GST_REGISTERED=false`; supply the GSTIN when issued. | Switch GST fields on for new records after the GSTIN is verified. Existing records stay unchanged. |
| **OTP, messaging and shipping.** Supply the approved sender mailbox. Confirm whether SMS, WhatsApp, inbound support email and courier shipping are offered at launch. For enabled channels provide the approved sender or route, signed webhook settings and provider credentials (including the Shiprocket token for courier shipping). | Email OTP is active. SMS, WhatsApp and shipping are explicitly disabled at launch; enable and verify each channel before advertising it. |
| **Live AI, if enabled.** Confirm model, pricing, credentials and daily spend limit. | Keep the staging driver fake and activate live AI only with approval. |
| **GitHub Actions.** Resolve the failed payment or spending limit under the repository owner's Billing & plans. | Rerun the hosted workflow and verify it starts. Local gates run separately. [GitHub check](https://github.com/younusmyoffice/devicecare/actions/runs/47496505656) |
| **Native iPhone QA.** Provide access to a trusted iPhone or approved iOS device lab. | Run native Safari navigation, consent, support, booking and checkout. Desktop Safari and emulated iPhone checks are recorded in FINAL_REPORT.md. |
| **Production release.** Confirm the production domain, authorized launch staff and account owners, the backup destination and access for off-host recovery, and who signs off the staff trial. Separately authorize production cutover and any live payment/refund test. | Start production with approved accounts and new credentials, verify no demo identities or default passwords, run the production preflight and complete the staff trial. |

## Staging evidence

Both a fresh private dump and the scheduled nightly archive passed an isolated restore. Each contained 95 tables. Every restored table's row count matched its own dump and all table integrity checks passed. See FINAL_REPORT.md for the measured preflight and archive details.

The staging preflight identifies four demo accounts and six accounts with the known default password. Preserve these staging fixtures behind the staging access guard. Production must use separate credentials and data. Engineering owns the final checks on the production environment after authorization.

## Earlier 14 December handoff · separate remaining-work request

The lawyer-approved pages in `docs/legal/final` now say 30 days and use
`contact@mydeviceservice.com`, so the earlier copy divergence is closed. The app
matches them: one warranty rule, free diagnosis, no insurance, no refund of a
finished repair, one public address, and Sunday closed.

Still open, and none of it can be finished in code alone:

| Item | Owner action | Effect until then |
|---|---|---|
| Cashfree live account | Supply the client ID, secret and webhook signing secret through the deployment secret store. | Online payment stays on the sandbox. Cash and UPI at the shop work. |
| Email delivery | Fix the Zoho 554 rejection for `contact@mydeviceservice.com`, or supply working SMTP credentials. | OTP and customer emails do not leave the server. |
| Grievance and privacy contacts | Confirm who is the grievance officer and the reply address. | The page and form use `contact@mydeviceservice.com` as a placeholder. |
| Staff trial | Confirm the launch staff accounts and sign off the trial. | Production must not go live with demo accounts. |
| Items 8–32 of `docs/agent-prompts/2026-12-14-remaining-work.md` | None of these is blocked by the owner; they are engineering work not yet done. | The launch checklist in that file is only partly complete. |
