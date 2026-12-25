# mydeviceservice launch blockers

## Owner checklist · 24 December 2026

The [public repair launch](docs/DEPLOY-LOG.md) accepts cash and UPI at handover. **Leave online payments disabled.** Never put a secret, login code, recovery code or customer record in this file or in chat.

### Needed from you now

- [ ] **Enrol the one active production staff account now.** The deadline passed on 22 December 2026 at 01:05 IST. At the 24 December check it was still unenrolled. Sign in at [Staff login](https://mydeviceservice.com/admin/login), open [Authenticator](https://mydeviceservice.com/account/authenticator) in the same browser, add the time-based setup key to your authenticator and verify a fresh code. Store all eight recovery codes privately. Sign out and sign back in with a new code. Confirm you can open the staff panel. Report only pass or fail.
- [ ] **Confirm responsibility.** Name the people who need staff access and their roles, and who monitors grievance and privacy replies at contact@mydeviceservice.com. Staging has three active staff accounts with enrolment due 22 December at 19:46 IST. Confirm which should remain active and have each retained account holder enrol separately on staging.
- [ ] **Check actual inbox delivery.** Confirm whether the earlier Brevo test arrived. With a consenting recipient, check the sign-in code, written quote and ready-for-collection email for a legitimate repair. Check spam too. Report only the message type, approximate time and inbox, spam or missing. If no repair is available, authorise a controlled mail test and identify the permitted test recipient. Do not submit real customer data or codes.
- [ ] **Run one staff trial on physical phones.** Use [the staging phone checklist](docs/PHONE-TEST.md) with Android Chrome and iPhone Safari. Cover the keyboard, camera uploads, shop visit and pickup, uncertain-outcome acknowledgement, support, receipt PDF and handover by code. Use synthetic records and simulated counter receipts only. Record device, browser, date and failed step. Confirm Support opens with the installation instructions visible.

### Evidence from 24 December

Production recorded one OTP to the support inbox in 30 days. There were no current repair bookings or assigned tickets. The super administrator role alone does not identify who handles customer enquiries. No signed-in Zoho mailbox or physical test phone was available. The isolated browser test database has one completed shop visit and two completed pickups with booking, quote and ready notices generated. Staging logs OTP and email locally. Use [the staging booking form](https://staging.mydeviceservice.com/repair/book) for the device trials and a separately approved inbox for delivery tests.

### Verified without owner action

On 18 December, a disposable staging support account passed sign-in, enforced authenticator enrolment, one-time recovery, rejection of recovery reuse and staff inbox access using emulated Pixel 5 and iPhone 13 browsers. The account was removed. Existing accounts were unchanged. Production authenticated to Brevo over STARTTLS without sending anything. The app recorded one OTP as sent since 15 December. Neither result proves inbox delivery. Both workers passed their probes. No live payments were enabled.

### GitHub stays free

No owner action is required for CI. Keep the repository private. Do not purchase minutes, increase spending or upgrade the plan. [Hosted CI on `7581479`](https://github.com/younusmyoffice/devicecare/actions/runs/50122364003) was blocked before startup. Run all six gates and dependency audits locally and record the results in [PROGRESS.md](PROGRESS.md). Use a `[skip actions]` tip commit for dev pushes. Run [local deployments](docs/LOCAL-DEPLOY.md) only with separate approval for the target. Staging passed 6/6 checks on 21 December with backups disabled.

### Only when you want to enable a feature

| Feature | Decision | Until then |
|---|---|---|
| Cashfree | Confirm merchant approval, have the payment administrator set the live client ID, client secret and webhook signing secret privately, and separately authorise a controlled payment and settlement test. | Online checkout stays closed. No live payment has been authorised in this task. |
| Charge exceptions | Specify four rupee limits, one waiver and one eligible return amount for each of admin and store manager. | All four limits stay ₹0. |
| Collection notices | Confirm whether to enable formal notice and disposal with the approved policy. | Notices and disposal stay off. Reminders continue at 7, 30 and 90 days. |
| Review invitations | Provide the Google Business review URL. | No review requests are sent. |
| AI | Obtain counsel's approval for the [disclosure](docs/AI-ASSISTANT.md) and approve the provider, transfer safeguards, model and budget. | Staff answer chat. AI stays off. |

### Search visibility

The [SEO checklist](docs/SEO.md) covers release checks and sitemap submission. Confirm who manages the verified Google Search Console and Bing properties and the Google Business Profile before external updates. No search platform changes have been made.

### Dependency follow-up

OpenSpout advisory GHSA-84qc-g7hh-cwgg affects the previous deployed lock. The readiness branch pins 4.33.1 within Filament 4 constraints. Recheck installed and locked audits and release the patch through the approved deployment process.

### Release operator work

Release 52615fe unpacked independent dependencies on both hosts. Keep 16aeb6006ba4-N6G6JpVn while 9c4eef7 remains a rollback option. Its vendor links still need that directory. Fresh production database and upload backups passed remote checksums before 52615fe.

On 24 December one daily repair summary timed out. Both workers processed probes and SMTP authenticated. After backup the release operator moved that single failed job to an encrypted private archive at operations/failed-daily-summary-20261224.enc and verified decryption. No resend. Check the next daily summary for delivery.

The 53 catalogue entries, six approved policies, 11 published FAQs, 135 eligible Karnataka PINs and five booking slots are already recorded. No retail inventory, additional provider keys or change to the Zoho plan is needed for this scope. Brevo sends mail and Zoho receives replies. Renew the SMTP credential before 15 December 2027 or if it expires through inactivity.

<details>
<summary>Historical handoffs, superseded by the checklist above</summary>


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

</details>

## Community distribution
Confirm the rights holder, scope, years and license for original work. Resolve media, reference catalog and branding permissions before distribution. Confirm a monitored private vulnerability channel. Future local attribution uses the verified account ID and GitHub noreply format. Check the author link after an authorized push. Review the default branch with maintainers before any settings change.

The holder, authority and MIT fields were unanswered. The [asset review](docs/maintenance/ASSETS.md) records the two historical downloads including 2,506 catalog images. Decide whether to withdraw them and how to handle earlier public references. Clear branding, dependencies, operator-specific scripts, templates and prior Git identity metadata. Keep publication, settings changes, external announcements and release tagging on hold. Actions is enabled remotely. Confirm external triggers and local-only validation before any PR.
