# Staff trial on staging — 12 December 2026

**Repair-only launch.** This trial ran on staging with repairs and AMC enabled and
shop, buyback and scrap disabled. It used four staging accounts, synthetic records,
the fake payment mode and log transports. No live money moved and no customer message
left the server. The accounts were disabled after sign-off; the generated passwords
were never written into this repository.

## Environment

- Staging: https://digiscrap.mytechpark.com, release `ad892bd` plus the three role
  fixes below applied and verified during the trial.
- Flags: `FEATURE_REPAIRS=true`, `FEATURE_AMC=true`, `FEATURE_SHOP=false`,
  `FEATURE_BUYBACK=false`, `FEATURE_SCRAP=false`.
- Services: `PAYMENT_MODE=fake`, `ACTIVE_PAYMENT_GATEWAYS=cashfree`,
  `BUSINESS_GST_REGISTERED=false`, `OTP_DRIVER=log`, SMS/WhatsApp/shipping `log`.
- Verified database backup before deployment:
  `/home/HOST_ACCOUNT/devicecare-staging-backups/pre-ad892bd-20261212T154226Z/staging.sql.gz`
  (95 tables, 60 INSERT statements, gzip stream valid). Nothing was seeded.
- Trial accounts and passwords were generated on staging and stored outside the
  repository in `/home/HOST_ACCOUNT/devicecare-private/staff-trial-2026-12-12.txt`
  (`chmod 600`, deleted after sign-off).

## Accounts used

| Trial account | Role | Panel | Staging phone | Staging email |
| --- | --- | --- | --- | --- |
| Trial Admin | `admin` | `/admin` | 9100000101 | trial.admin@staging.devicecare.in |
| Trial Store Manager | `store_manager` | `/admin` | 9100000102 | trial.manager@staging.devicecare.in |
| Trial Technician | `technician` | `/technician` | 9100000103 | trial.technician@staging.devicecare.in |
| Trial Support Agent | `support_agent` | `/admin` | 9100000105 | trial.support@staging.devicecare.in |

A pickup agent was not provisioned: buyback and scrap are disabled in the
repair-only launch, so that role has no work in this trial. Provision one when those
services are enabled.

The provisioning script and credential file were removed from
`/home/HOST_ACCOUNT/devicecare-private/` and the four accounts were disabled after
sign-off. The script created staff users with `type=staff`, verified phone and email,
one role each and a generated 16-character password. A super admin can reproduce the
same setup under **Admin → Users**; never paste a generated password into chat,
tickets, screenshots or commits.

## Test records

All records are staging-only. Customer names, phone numbers and addresses are
synthetic trial values.

| Record | Purpose | Final state |
| --- | --- | --- |
| RPR-260004 (Trial Mobile 390) | Approved quote and delivered repair | Delivered; quote ₹4,500; invoice INV-2697196 for ₹4,500 with zero tax and no GSTIN; one open warranty claim |
| RPR-260005 (Trial Mobile 412) | Declined quote | Completed after the customer declined; no charge because the inspection fee is ₹0 |
| AMC-260001 | AMC purchase and visit | Active; one completed visit (id 38) and one scheduled visit (id 37) |
| TKT-260024 | Customer chat handoff | Open, priority high; one public reply and one internal note |

## Results

### Admin — `/admin`

| Check | Result |
| --- | --- |
| Dashboard loads; Repairs & Service, Finance, Support and CRM are shown; Shop and Users are absent; Settings is available | Pass |
| Stage order, buyback and scrap menus are absent because those services are off | Pass |
| Assign RPR-260004 and RPR-260005 to Trial Technician | Pass |
| Open the customer ticket workspace | Pass |
| Direct `/admin/users` is denied with 403 | Pass |
| Store order shipping, catalog preview and report export | Not exercised; shop is off and those are outside the repair-only trial |

### Store manager — `/admin`

| Check | Result |
| --- | --- |
| Dashboard loads without Settings or Users | Pass |
| **Send quote** and **Update status** are absent; `/admin/repair-jobs/RPR-260001/edit` and `/admin/settings` return 403 | Pass |
| Repair edit form cannot change quote or total fields | Pass |
| Buyback and scrap screens | Not applicable; services disabled |

### Technician — `/technician`

| Check | Result |
| --- | --- |
| Sign-in opens only Repair Jobs, AMC Visits and Parts; `/admin` is denied | Pass |
| Diagnose RPR-260004 and send a ₹4,500 quote | Pass |
| Customer approves RPR-260004; customer declines RPR-260005 | Pass |
| Move RPR-260004 through Approved, In Progress, Quality Check and Ready; status updates are logged | Pass |
| Mark Ready; delivery code is issued; Deliver accepts the customer code | Pass |
| Invalid status jumps are not offered by the status action | Pass (the select is built from `RepairStatus` transitions) |
| Record the AMC visit on AMC-260001; check-in and completion OTP accepted; no duplicate visit created | Pass |
| Consume a part and verify stock | Not exercised; parts consumption is outside the repair-only trial |

### Support agent — `/admin`

| Check | Result |
| --- | --- |
| Sign-in shows Tickets and read-only Repair Jobs; Catalog and Settings are absent | Pass |
| Reply to TKT-260024 | Pass |
| Add an internal note | Pass |
| Change priority from Normal to High; SLA due times recalculate (first response 14 Dec 13:00, resolution 15 Dec 16:00) | Pass |
| Resolve the ticket, then reopen it; both transitions succeed and the record ends open | Pass |
| Open the related repair record read-only; no Assign, Send quote, Update status, Photos or Deliver actions are offered | Pass after the policy fix below |
| Direct repair edit is denied with 403 | Pass |
| `/admin/canned-replies` and `/admin/sla-policies` are denied with 403 | Pass |
| Read-only Orders | Not applicable; shop is disabled |

### Customer and mobile

| Check | Result |
| --- | --- |
| Book a repair at 390 px and 412 px; OTP sign-in; booking confirmation | Pass |
| No horizontal overflow and no console errors at either width | Pass |
| Approve a quote at the customer page; decline a separate quote | Pass |
| Track the repair, download the invoice, raise a warranty claim | Pass |
| Ask to talk to a person; chat handoff creates TKT-260024 | Pass |

### Cross-role scenario

Admin assigned the repair, the technician diagnosed, quoted and completed it, the
customer approved and raised a warranty claim, support replied and left an internal
note, and the store manager reviewed the repair without quote, status or edit rights.
All steps used the same records listed above. **Pass.**

## Defects found and fixed

1. **Support could list repairs but got 403 on the record.** `RepairJobPolicy::view`
   allowed only owners, office roles and the assigned technician. Support agents with
   `support.manage` now have read-only record access. Covered by
   `tests/Feature/Authorization/PermissionMatrixTest.php`.
2. **Repair mutation actions were not permission-gated.** Store managers and support
   agents could see quote, status, photo and delivery actions, and the repair edit form
   allowed quote and total changes. Actions now require `repair.assign`,
   `repair.quote` or `repair.update`, and `RepairJobResource::canEdit()` requires
   `repair.update`. Covered by the same test file.
3. **Bulk product photos stayed in the Shop menu when shop was off.** The page now
   checks the `shop` feature flag for non-super-admin staff. Covered by
   `tests/Feature/FeatureFlagsTest.php`.

## Sign-off

**Pass** means every listed check occurred; **Not exercised** is outside the
repair-only scope. A failed money or privacy check blocks launch even if other steps
pass. Local screenshots (ignored by git) are in
`storage/screenshots/staff-trial-2026-12-12/`; no screenshot shows a customer phone
number, address, ID proof or credential.

| Role | Tester | Date/time (IST) | Records used | Result | Evidence | Comments |
| --- | --- | --- | --- | --- | --- | --- |
| Admin | Trial Admin | 2026-12-12 21:14–21:26 | RPR-260004, RPR-260005, TKT-260024 | Pass | `admin-home.png` | Shop, Buyback, Scrap and Users hidden; users route 403 |
| Store manager | Trial Store Manager | 2026-12-12 21:14–21:27 | RPR-260001 | Pass | `store_manager-home.png` | No quote or status actions; edit 403 |
| Technician | Trial Technician | 2026-12-12 21:19–21:23 | RPR-260004, RPR-260005, AMC-260001 | Pass | `technician-ready.png`, `technician-delivered.png`, `technician-amc-completed.png` | Quote, delivery and AMC visit completed |
| Support agent | Trial Support Agent | 2026-12-12 21:24–21:26 | TKT-260024, RPR-260004 | Pass | `support-ticket-before.png`, `support-ticket-reopened.png` | Reply, internal note, high priority, resolve/reopen; repair read-only |
| Customer / mobile | Trial customer | 2026-12-12 21:14–21:24 | RPR-260004, RPR-260005 | Pass | `390-booking-confirmed.png`, `412-booking-confirmed.png`, `customer-warranty-claim.png` | 390 px and 412 px, no overflow or console errors |
| Cross-role scenario | All four accounts | 2026-12-12 21:19–21:27 | Above | Pass | Same records | No live payment or message |

Trial lead: Engineering (staging automation)　Date: 2026-12-12　Launch recommendation: **Approve repair-only staging**
