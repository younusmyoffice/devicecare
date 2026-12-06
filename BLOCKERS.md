# DeviceCare launch blockers

## Missing day-one release inputs, 6 December 2026

The release request names three files as `[file path]`, the production target as `[domain]` and the providers as `[list of services]`. The repository checklist still shows pending approvals. To resume, supply these inputs:

1. The approved inventory file, including SKU, counted stock, sale price, warranty and photos.
2. The approved business and service file, including prices, scrap rates, cities, pincodes, hours and capacity.
3. The reviewed legal text and the corresponding page slugs. Review flags stay set until that text is loaded and checked.
4. The production domain and isolated hosting/database target, off-site backup destination and access owner. Existing staging identities must remain separate.
5. The names of the enabled services and the locations of their **test/sandbox** credentials and signed webhook settings. Keep secret values in the server secret store. A claim that live credentials exist does not establish a safe sandbox endpoint.

The owner authorized standard staging defaults on 6 December. Staging uses INR, Asia/Kolkata, manual payouts, fake payments and AI, and log transports for OTP and messaging. Existing rates, service areas, capacity and policies in the checklist remain staging references. The default publication rule is draft until an approved SKU is supplied. The remaining legal-review flag on `/privacy-policy` requires reviewed wording or explicit approval of the identified policy version. A production host and provider-owned sandbox accounts require specific identifiers.

A second staging inspection on 6 December found 3,257 drafts, including all 3,245 source previews. The flagged page is still `/privacy-policy`. The configured Razorpay and Cashfree collections credentials, MSG91 auth key, WhatsApp token, Shiprocket token and inbound Mailgun/Twilio signing credentials were absent on staging. To run provider end-to-end checks, identify each launch provider, its sandbox account or test recipient, and its server-side secret references. Supply the three approved files and the production target and backup destination from the list above.

Production cutover is held until the owner explicitly replies **go live**. Live payments require separate approval.

## Decisions and access the owner still needs to provide

| Owner input | What engineering will do with it |
|---|---|
| **Launch inventory.** Supply the day-one SKUs with DeviceCare quantities, condition, selling price, warranty and approved photos. Of 3,245 imported previews, 720 have no usable source photo. The owner directed that previews stay unpublished. Identify the approved SKUs to publish. | Publish the approved subset and repeat the storefront visual and checkout checks against that inventory. |
| **Services and identity.** Approve repair prices, scrap buy rates, service cities and pincodes, appointment hours, staff capacity, logo, public phone, email, address and GST details. | Configure bookings and quotes and check customer-facing details. |
| **Policies and support.** Provide reviewed privacy, returns, e-waste and grievance wording, the grievance contact and recycler authorization or agreement applicable to the services offered. Approve support hours, response targets and retention periods (currently 180 days for inactive chats, 365 for completed tickets and 90 for closed buyback proofs). | Publish the approved policies and configure support and retention. |
| **Collections and email.** Confirm the activated payment gateway and authorized sender mailbox. Supply gateway keys, webhook signing secret and mail transport credentials through the deployment secret store. Staging currently selects Razorpay in test configuration and logs mail. | Configure the production gateway, signed callbacks and email. Manual payouts already pass the check. Automatic payouts need a separately approved payout account only if requested. |
| **OTP, messaging and shipping.** Supply the approved MSG91 account, DLT sender and templates. Confirm whether WhatsApp, inbound support email and courier shipping are offered at launch. For enabled channels provide the approved sender or route, signed webhook settings and provider credentials (including the Shiprocket token for courier shipping). | Configure and verify the selected channels. The current production checker requires real outbound WhatsApp and shipping settings. If either is deferred, engineering must implement and verify an explicit disabled configuration before claiming a passing production check. |
| **Live AI, if enabled.** Confirm model, pricing, credentials and daily spend limit. | Keep the staging driver fake and activate live AI only with approval. |
| **GitHub Actions.** Resolve the failed payment or spending limit under the repository owner's Billing & plans. | Rerun the hosted workflow and verify it starts. Local gates run separately. [GitHub check](https://github.com/younusmyoffice/devicecare/actions/runs/47496505656) |
| **Native iPhone QA.** Provide access to a trusted iPhone or approved iOS device lab. | Run native Safari navigation, consent, support, booking and checkout. Desktop Safari and emulated iPhone checks are recorded in FINAL_REPORT.md. |
| **Production release.** Confirm the production domain, authorized launch staff and account owners, the backup destination and access for off-host recovery, and who signs off the staff trial. Separately authorize production cutover and any live payment/refund test. | Start production with approved accounts and new credentials, verify no demo identities or default passwords, run the production preflight and complete the staff trial. |

## Staging evidence

Both a fresh private dump and the scheduled nightly archive passed an isolated restore. Each contained 95 tables. Every restored table's row count matched its own dump and all table integrity checks passed. See FINAL_REPORT.md for the measured preflight and archive details.

The staging preflight identifies four demo accounts and six accounts with the known default password. Preserve these staging fixtures behind the staging access guard. Production must use separate credentials and data. Engineering owns the final checks on the production environment after authorization.
