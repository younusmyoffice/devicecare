# Staff trial on staging

**Staging only. Do not create these accounts in production.** This trial proves that each staff role can complete its day-to-day work and is blocked from everything else. It uses no live payments and sends no customer messages.

The trial needs **five accounts**, one per role. Their passwords are generated on staging and never written into this repository. Store the generated credentials in the account owner's password manager and in the staging private folder described in [Credential storage](#credential-storage). Do not paste them into chat, tickets, screenshots or commits.

## Access status

Staging shell and Filament access were not available while this document was prepared, so the accounts have **not** been created. See the blocker in [BLOCKERS.md](../BLOCKERS.md). A super admin must provision them on staging before the trial can run.

## Accounts to create

| Trial account | Role | Expected panel | Phone (staging) | Email (staging) |
| --- | --- | --- | --- | --- |
| Trial Admin | `admin` | `/admin` | 9100000101 | trial.admin@staging.devicecare.in |
| Trial Store Manager | `store_manager` | `/admin` | 9100000102 | trial.manager@staging.devicecare.in |
| Trial Technician | `technician` | `/technician` | 9100000103 | trial.technician@staging.devicecare.in |
| Trial Pickup Agent | `pickup_agent` | `/agent` | 9100000104 | trial.agent@staging.devicecare.in |
| Trial Support Agent | `support_agent` | `/admin` | 9100000105 | trial.support@staging.devicecare.in |

These phone numbers and addresses are staging identifiers only. If they already exist on staging, use a free number and record the substitution in the sign-off table.

### Provision on staging

Ask the staging super admin to open **Admin → Users → New user** and create each account with:

- **Name**: the trial name above.
- **Phone** and **Email**: as listed, or an agreed free substitute.
- **Type**: `staff`.
- **Active**: on.
- **Email verified** and **Phone verified**: set, so login and notifications are not blocked.
- **Roles**: exactly the one role in the table. Remove any other role.
- **Password**: generate a random 16-character password; do not reuse a personal or production password.

If the Users screen is unavailable, a super admin can run this on the staging server from the project root. It prints each generated password once; copy it into the password manager, then clear the terminal scrollback. `./bin/php` is the local Mac helper and does not exist on the server, so use the server's PHP binary.

```bash
php artisan tinker
```

```php
$roles = [
    'admin'     => ['Trial Admin', '9100000101', 'trial.admin@staging.devicecare.in'],
    'store_manager' => ['Trial Store Manager', '9100000102', 'trial.manager@staging.devicecare.in'],
    'technician' => ['Trial Technician', '9100000103', 'trial.technician@staging.devicecare.in'],
    'pickup_agent' => ['Trial Pickup Agent', '9100000104', 'trial.agent@staging.devicecare.in'],
    'support_agent' => ['Trial Support Agent', '9100000105', 'trial.support@staging.devicecare.in'],
];
foreach ($roles as $role => [$name, $phone, $email]) {
    $password = \Illuminate\Support\Str::password(16);
    $user = \App\Models\User::updateOrCreate(
        ['email' => $email],
        [
            'name' => $name,
            'phone' => $phone,
            'password' => $password,
            'type' => 'staff',
            'is_active' => true,
            'phone_verified_at' => now(),
            'email_verified_at' => now(),
            'referral_code' => strtoupper(\Illuminate\Support\Str::random(8)),
        ],
    );
    $user->syncRoles([$role]);
    echo "{$role}: {$email} / {$password}".PHP_EOL;
}
```

Confirm `App\Services\SupportConfiguration::install()` has run on staging so the `support_agent` role holds `support.manage`, `repair.view` and `order.view`. If tickets are missing for the support account, re-run it from tinker:

```php
\App\Services\SupportConfiguration::install();
```

### Credential storage

Record the generated passwords in **both** places:

1. The staging account owner's password manager, in an entry named `DeviceCare staging staff trial 2026-12-10`.
2. A file on the staging server **outside the deployed repository**, for example `/home/<staging-account>/devicecare-private/staff-trial-2026-12-10.txt`, owned by the account and readable only by it (`chmod 600`). Do not place it under `public/`, in the repository, or in any synced cloud folder.

The file must contain only the five trial logins, the staging URL and the date. Delete it after the trial sign-off and remove the accounts from staging.

## Test data needed

Use staging demo data only. Do not create live orders, payments, pickups or messages. Before starting, the trial lead confirms:

| Item | Required state |
| --- | --- |
| Store order | One staging order ready to pack and ship, paid by the **fake** gateway or COD. |
| Repair booking | One booking in **Booked** status with no technician assigned. |
| Buyback request | One request in **Requested** status with a supplied model. |
| Scrap pickup | One household pickup in **Requested** status. |
| Support ticket | One open ticket with a customer reply, assigned to nobody. |
| Settings | Staging payment, SMS, WhatsApp, email and courier drivers left on their log/fake values. |

## Role scripts

Each tester signs in with their own account, completes the script in one sitting, and records the result. Screenshots must not show customer phone numbers, addresses, ID proofs or credentials.

### 1. Trial Admin — `/admin`

Purpose: confirm the admin can run the whole operation except user administration, which is super-admin only.

| # | Step | Expected result |
| --- | --- | --- |
| 1 | Sign in at `/admin` with email and password. | Dashboard loads. Sidebar shows Orders, Repair Jobs, Buyback, Scrap, Tickets, Catalog, Settings and Reports. **Users** is not visible. |
| 2 | Open **Orders**; find the staged order and move it from Placed/Confirmed through Packed to Shipped. | Status changes, timeline updates, no payment is captured because staging uses the fake gateway. |
| 3 | Open **Repair Jobs**; assign the staged booking to Trial Technician. | Job shows Technician Assigned; the technician account receives no real SMS/WhatsApp because drivers are logs. |
| 4 | Open **Tickets**; view the staged ticket and add an internal note. | Internal note is visible to staff only; no email is sent. |
| 5 | Open **Products**; search an imported preview SKU and confirm it remains inactive. | Preview opens read-only for stock; it cannot be purchased. |
| 6 | Open **Settings**; confirm the payment, messaging and courier drivers show staging/log values. | No live credential is displayed in plain text. |
| 7 | Attempt to open `/admin/users`. | Access is denied; only super admin manages users. |
| 8 | Open **Reports** and export one report. | File downloads with the staging date range. |

### 2. Trial Store Manager — `/admin`

Purpose: confirm day-to-day operations without money movement, user administration or quote authority.

| # | Step | Expected result |
| --- | --- | --- |
| 1 | Sign in at `/admin`. | Sidebar shows Orders, Repair Jobs, Buyback, Scrap, Catalog and Reports; Settings and Users are absent. |
| 2 | Open the staged order and try to mark it **Shipped** or issue a refund. | The ship/refund actions are unavailable; the order remains unchanged. |
| 3 | Open **Repair Jobs** and assign the staged booking to Trial Technician. | Assignment succeeds. |
| 4 | On the same repair job, try to send or change a quote. | Quote action is unavailable to this role. |
| 5 | Open **Buyback** and **Scrap** lists. | Records are visible read-only or without pay/inspect actions. |
| 6 | Open **Products** and edit a draft product description and photo. | Save succeeds; the product remains inactive. |
| 7 | Open **Tickets**. | Tickets are visible but cannot be configured (no SLAs, canned replies or templates). |

### 3. Trial Technician — `/technician`

Purpose: confirm a technician can diagnose, quote and complete assigned repairs, and cannot see commercial or customer administration.

| # | Step | Expected result |
| --- | --- | --- |
| 1 | Sign in at `/technician`. | Only Repair Jobs, AMC Visits and Parts are available. `/admin` redirects or denies access. |
| 2 | Open the job assigned by Trial Admin; add a diagnosis and move it to **Diagnosed**. | Diagnosis saves and status advances. |
| 3 | Send a quote for an amount above zero and move to **Quote Sent**. | Quote timestamp is recorded; the customer message is logged, not sent. |
| 4 | Move the job to **Approved → In Progress → Quality Check → Ready**. | Each transition is allowed and logged. |
| 5 | Mark the job **Delivered/Completed**. | Status becomes final; no further transitions are offered. |
| 6 | Attempt an invalid jump, for example Ready back to Booked, using the action list. | The invalid transition is not offered or is rejected. |
| 7 | Open the staged AMC contract and record a visit. | Visit is saved against the contract; no duplicate visit is created. |
| 8 | Consume a part and check **Parts** stock. | Stock decreases by the used quantity; a negative stock value is not allowed. |

### 4. Trial Pickup Agent — `/agent`

Purpose: confirm the field agent can inspect and pay buybacks and collect and pay scrap, and cannot access the admin panel.

| # | Step | Expected result |
| --- | --- | --- |
| 1 | Sign in at `/agent`. | Only Buyback Requests and Scrap Pickups are available. `/admin` and `/technician` deny access. |
| 2 | Open the staged buyback request, assign it to yourself and record the inspection. | Status moves to Inspected; deduction answers are saved. |
| 3 | Produce the final offer and record customer acceptance. | Status moves to Offer Final then Accepted or Rejected. |
| 4 | Record a manual payout as **paid**. | Status becomes Paid; this is a staging record, no money moves. |
| 5 | Attempt to edit the buyback base price or deduction table. | Catalog screens are unavailable to this role. |
| 6 | Open the staged scrap pickup, record weight and the calculated amount, then mark **Paid**. | Status becomes Paid with the staging amount; no live transfer occurs. |
| 7 | Attempt to export customer data or open Tickets. | Both are unavailable. |

### 5. Trial Support Agent — `/admin`

Purpose: confirm support can answer tickets and read order/repair context without changing money, inventory or fulfilment.

| # | Step | Expected result |
| --- | --- | --- |
| 1 | Sign in at `/admin`. | Tickets and (read-only) Orders and Repair Jobs are visible. Catalog, Settings, Buyback and Scrap are absent. |
| 2 | Open the staged ticket and reply to the customer. | Reply is stored; the outbound email appears in the staging log, not the customer inbox. |
| 3 | Add an internal note and change priority from Normal to High. | Note is internal; priority updates and SLA due time recalculates. |
| 4 | Open the related order/repair record from the ticket. | Context is visible, with no edit, ship, refund or quote actions. |
| 5 | Try to edit an order or repair status. | No edit action is offered; direct URLs deny the change. |
| 6 | Resolve the ticket, then reopen it. | Resolved → Open is allowed; closed tickets cannot be reopened. |
| 7 | Open **Canned replies** and **SLA policies**. | These configuration screens are unavailable to support. |

## Cross-role end-to-end scenario

Run once after all five scripts pass, with all testers signed in on separate browsers or private windows.

1. **Admin** assigns the staged repair to **Technician**.
2. **Technician** diagnoses, quotes and completes the repair.
3. **Support** replies to the customer ticket referencing the repair and leaves an internal note.
4. **Agent** inspects and pays the staged buyback, then collects and pays the staged scrap.
5. **Store Manager** confirms the repair is complete and the order is ready to ship, without performing the refund.
6. **Admin** verifies on **Reports** that one repair, one ticket reply, one buyback payout and one scrap payout were recorded. No live payment or message was sent.

Record the order, repair, buyback, scrap and ticket codes in the sign-off table so the run can be audited.

## Sign-off

Complete one row per role. **Pass** means every expected result occurred; **Fail** requires a defect reference and the exact step that failed. A failed money or privacy check blocks launch even if the other steps pass.

| Role | Tester | Date/time (IST) | Accounts / record codes used | Result | Evidence (screenshot or note reference) | Defect / comments |
| --- | --- | --- | --- | --- | --- | --- |
| Admin | | | | Pending | | |
| Store Manager | | | | Pending | | |
| Technician | | | | Pending | | |
| Pickup Agent | | | | Pending | | |
| Support Agent | | | | Pending | | |
| Cross-role scenario | | | | Pending | | |

Trial lead: ____________________　Date: __________　Launch recommendation: Approve / Hold

After sign-off: delete the credential file, remove the five staging accounts (or deactivate them), and keep this completed page with the launch record. Never commit the credential file.
