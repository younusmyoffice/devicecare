# DeviceCare launch blockers

## Decisions and access the owner still needs to provide

| Owner input | What engineering will do with it |
|---|---|
| **Launch inventory.** Supply the day-one SKUs with DeviceCare quantities, condition, selling price, warranty and approved photos. Of 3,245 imported previews, 720 have no usable source photo. Identify which products may be sold and which stay as previews. | Publish the approved subset and repeat the storefront visual and checkout checks against that inventory. |
| **Services and identity.** Approve repair prices, scrap buy rates, service cities and pincodes, appointment hours, staff capacity, logo, public phone, email, address and GST details. | Configure bookings and quotes and check customer-facing details. |
| **Policies and support.** Provide reviewed privacy, returns, e-waste and grievance wording, the grievance contact and recycler authorization or agreement applicable to the services offered. Approve support hours, response targets and retention periods (currently 180 days for inactive chats, 365 for completed tickets and 90 for closed buyback proofs). | Publish the approved policies and configure support and retention. |
| **Collections and email.** Confirm the activated payment gateway and authorized sender mailbox. Supply gateway keys, webhook signing secret and mail transport credentials through the deployment secret store. Staging currently selects Razorpay in test configuration and logs mail. | Configure the production gateway, signed callbacks and email. Manual payouts already pass the check. Automatic payouts need a separately approved payout account only if requested. |
| **OTP, messaging and shipping.** Supply the approved MSG91 account, DLT sender and templates. Confirm whether WhatsApp, inbound support email and courier shipping are offered at launch. For enabled channels provide the approved sender or route, signed webhook settings and provider credentials (including the Shiprocket token for courier shipping). | Configure and verify the selected channels. The current production checker requires real outbound WhatsApp and shipping settings. If either is deferred, engineering must implement and verify an explicit disabled configuration before claiming a passing production check. |
| **Live AI, if enabled.** Confirm model, pricing, credentials and daily spend limit. | Keep the staging driver fake and activate live AI only with approval. |
| **GitHub Actions.** Resolve the failed payment or spending limit under the repository owner's Billing & plans. | Rerun the hosted workflow and verify it starts. Local gates run separately. [GitHub check](https://github.com/younusmyoffice/devicecare/actions/runs/47496505656) |
| **Native iPhone QA.** Provide access to a trusted iPhone or approved iOS device lab. | Run native Safari navigation, consent, support, booking and checkout. Desktop Safari and emulated iPhone checks are recorded in FINAL_REPORT.md. |
| **Production release.** Confirm the production domain, authorized launch staff and account owners, the backup destination and access for off-host recovery, and who signs off the staff trial. Separately authorize production cutover and any live payment/refund test. | Start production with approved accounts and new credentials, verify no demo identities or default passwords, run the production preflight and complete the staff trial. |

## Staging deployment access

**Owner action needed (recorded 5 December 2026).** The staging deploy cannot run from this machine: SSH connections to `digiscrap.mytechpark.com` time out on ports 22, 65002, 2222 and 2200, so a fresh database backup, the shared-storage release switch, migrations and the authenticated smoke tests cannot be performed. The site itself still serves `4910869` over HTTPS (`/up` 200, `/sitemap.xml` 200, `/` and the storefront behind Basic Auth). No staging database or files were changed in this attempt and nothing was seeded.

**Exact action:** re-enable Hostinger SSH for this account or whitelist the current public IP, then provide the SSH host and port (the deploy uses the read-only GitHub key in `releases/dev`). Alternatively supply a Hostinger hPanel API token with file, database and cron access. With access restored, run the procedure in `docs/HOSTINGER-STAGING.md`: verify a fresh dump, point `public` and the scheduler/worker at the new release, keep `.env` and uploads, never seed, then smoke-test checkout, refunds, support chat, tickets, Customer 360, the scheduler heartbeat, queue, nightly backup and sitemap.

## Staging evidence

Both a fresh private dump and the scheduled nightly archive passed an isolated restore. Each contained 95 tables. Every restored table's row count matched its own dump and all table integrity checks passed. See FINAL_REPORT.md for the measured preflight and archive details.

The staging preflight identifies four demo accounts and six accounts with the known default password. Preserve these staging fixtures behind the staging access guard. Production must use separate credentials and data. Engineering owns the final checks on the production environment after authorization.
