# Agent prompt: everything remaining before public launch (14 December 2026)

Copy everything below the line into your coding agent. It replaces the separate
"uncertain outcome" prompt (included as item 9).

---

Work **non-stop** on branch `dev`, item by item, in order. Do not stop to ask me between
items. If an item needs an owner decision or a secret, write it in `BLOCKERS.md` with
exactly what the owner must decide, build everything else around it (behind a setting
that defaults to the safe choice), and continue. Stop only when every item is done or
recorded as blocked, then send **one** handoff report.

## Rules (never break these)
- Launch scope: **laptop, MacBook and desktop computer repair only**, in Bengaluru. Keep
  AMC, mobile/tablet repair, doorstep repair, shop, buyback and scrap built but off.
- Do **not** touch production or staging servers, `shared/.env`, DNS, Hostinger, Cashfree,
  Zoho, Backblaze or Anthropic. Another assistant deploys. Never seed production.
- Never edit `docs/legal/final/*` or `docs/legal/for-lawyer/*` (lawyer-controlled).
- Never commit secrets, `.env*` (except blank-valued `.env.production.example`),
  `deploy/staging-secrets/`, `project-ai-kit/` or `project-ai-kit.zip`.
- No force-push. Small, clear commits with a reason in the message; push to `dev` only.
- Use `./bin/php`. Every feature gets tests. Fix failures at their cause with a
  regression test; never skip, delete or loosen a test.
- Every new customer-facing string needs a Hindi translation.
- Public contact address comes **only** from the `brand.email` setting / `BRAND_EMAIL`.

## Owner decisions in force (apply everywhere: copy, emails, PDFs, seeders, FAQ, staff guide, AI)
- Prices: the standard catalogue prices are approved.
- Warranty: **30 days for every repair**, from handover. Diagnosis, data backup and data
  recovery: **no warranty**. Consumables (battery, adapter) also 30 days.
- **No refunds** of completed, approved repairs. Money is returned only for a duplicate or
  wrong payment, or an advance for work not done. **No insurance, no declared-value cover.**
- Doubtful repairs: staff warn the customer **before** approval ("uncertain outcome").
- Diagnosis is free; `inspection_fee` must always be 0 and never shown to customers.
- Pickup and drop: Bengaluru, plus nearby areas **within Karnataka only** once the lawyer
  approves (switch off until then). Never a pincode outside Karnataka (for example Hosur).
- Shop: Coles Road, Frazer Town, Bengaluru 560005; Monday–Saturday 9:00–20:00; closed
  Sunday. Not GST-registered (no GST anywhere).
- Data retention: financial, invoice, tax, repair job and warranty records **10 years**
  from the end of the financial year; support chats 180 days after last activity.
- Public email will be **contact@mydeviceservice.com** (switched on the server after the
  lawyer approves; code defaults may use it now).
- Payments: Cashfree online (keys pending), cash and UPI at the shop.

---

## Part A: finish and commit work already done
1. Your full-test-and-finish work is **still uncommitted** on this Mac (about 110
   files: service-area settings, FAQ draft and `app:publish-faq`,
   `docs/SERVICE-AREA.md`, 30-day `database/data/repair-catalogue.php`, error pages and
   more). Review it, run the gates, commit in sensible commits and push to `dev`.

## Part B: apply the owner decisions
2. **30-day warranty everywhere.** Replace every "30, 90 or 180 days" in views, Hindi,
   `DatabaseSeeder`, `ProductionSeeder` placeholder bodies, demo FAQs,
   `docs/FAQ-DRAFT.md`, `docs/STAFF-GUIDE.md`, `docs/REPAIR-CATALOGUE.md`, emails, PDFs
   and the AI assistant. Staff cannot set a different period on a repair; non-repairs show
   "No warranty". Remove the "no service has 180 days" blocker. Tests.
3. **No refunds, no insurance.** Remove any copy offering insurance, declared-value cover
   or refunds of completed repairs. Keep refunds only for duplicate/wrong payments and
   unused advances. Tests on public pages, emails and the assistant.
4. **Free diagnosis enforced.** `inspection_fee` is always 0 in the launch scope: not
   editable in the admin, not printed on quotes/invoices/job cards, not in totals. Tests.
5. **Pickup area: Karnataka only.** The pincode allowlist must reject any non-Karnataka
   pincode for pickup even when "beyond city limits" is on. Remove any 50 km wording.
   Update `docs/SERVICE-AREA.md`. Tests.
6. **One email source.** No literal `@mydeviceservice.com` address in `resources/views`,
   `app`, `lang`, seeders or mail templates; everything reads `brand.email`. Code defaults
   and `.env.production.example` use contact@. Add a test that fails on a literal address.
7. **Shop hours and closed day.** Booking slots, the pickup/drop calendar, the footer,
   contact page, JSON-LD (`LocalBusiness` openingHours) and the AI assistant all use
   Monday–Saturday 9:00–20:00 and no Sunday slots, from one setting. Tests.

## Part C: features the revised policies promise
8. **Device intake record** (custody limit is "the value of the device as recorded at
   intake"). At shop intake and at pickup, staff must record: condition notes, visible
   damage, accessories received (charger, bag, etc.), serial number, intake photos
   (at least 2) and an **estimated device value in rupees**. Show them on the job card
   the customer receives by email and can download. Read-only after intake except by an
   admin, with an audit trail. Pickup staff record the same on a phone (390 px). Tests.
9. **"Uncertain outcome" quotes** (revised Refund Policy).
   - A technician, manager or admin can tick "Uncertain outcome" on a quote and must give
     a reason.
   - The customer sees a warning box (reason; "the fault may return, the charge is not
     refundable, the 30-day warranty still covers the replaced part and workmanship";
     Refund Policy link) on the quote page, quote email and quote PDF.
   - Online approval needs the tick "I understand this repair may not last and the charge
     is not refundable". Staff-recorded approval (shop or phone) needs "Customer was told
     the outcome is uncertain" plus the channel.
   - Store the acknowledgement (who, when, channel, IP if online) permanently and
     read-only. The flag cannot be cleared after approval.
   - On a warranty claim for a flagged job, show staff "Uncertain-outcome repair: advise
     the customer before charging for new work" and record what was offered.
   - Show "Uncertain outcome (customer acknowledged on <date>)" on invoice and job card.
     Admin filter and a count of flagged jobs that came back under warranty. Tests and
     Playwright at 390 px and desktop.
10. **Ready-for-collection reminders and unclaimed devices** (revised Service Delivery
    Policy). When a repair is completed and not collected: reminder emails plus a staff
    call task at 7, 30 and 90 days. After six months and at least three reminders, staff
    may mark "Notice of abandonment sent" (sends written notice to the registered email,
    creates a call task). Only 30 days after that notice may an admin mark
    "Abandoned — disposed or recycled", with a reason. Log every step. The abandonment
    steps sit behind a setting **"Unclaimed-device process", default OFF** (policy not
    approved yet); reminders always run. Schedule it in `routes/console.php`. Tests with
    the clock moved.
11. **Staff authority for exceptions** (Cancellation Policy "documented authority").
    Write `docs/STAFF-AUTHORITY.md` (who may waive a charge, discount, or return money for
    a duplicate/wrong payment or unused advance, and the limit, with amounts as
    `[owner to set]`). Enforce it: only those roles see the actions, every exception needs
    a reason, amounts above the role's limit are refused, and everything is logged. Make
    the limits admin settings. Tests.

## Part D: privacy and grievance (DPDP Act and the Privacy Policy)
12. **Privacy requests.** The account already has data export and a deletion request. Add
    request types for **correction**, **consent withdrawal** and **nomination** (a person
    to act for the customer), and a non-logged-in form for people without an account.
    Every request becomes a tracked case in the admin with a **30-day due date**, status
    emails to the customer (received, completed/declined with reason), an overdue alert to
    staff, and an audit trail. Deletion anonymises the account but keeps the records the
    policy requires for 10 years. Tests.
13. **Grievance officer.** A "Grievance" page/form (linked from the footer and the
    policies) that creates a grievance case: acknowledgement email sent automatically,
    staff must acknowledge within **2 working days** (Mon–Sat) and resolve within
    **30 days**; SLA alerts to staff; the customer can see the status in their account.
    Reuse `SlaPolicies`/`Tickets` if that fits. Tests.
14. **Retention enforcement.** Compare every prune job (`ai:prune`, `tickets:prune`,
    `model:prune`, logs, OTP codes, sessions, backups) with the Privacy Policy table.
    Support chats: 180 days after last activity unless linked to an open ticket. Repair,
    invoice, payment, warranty and tax records must **never** be pruned before 10 years.
    Write `docs/DATA-RETENTION.md` mapping each data type to its rule and code. Tests.
15. **Consent records.** Record cookie choice changes and marketing consent with time and
    version; the customer can withdraw marketing consent from the account in one click.

## Part E: operations the shop needs on day one
16. **Staff alerts.** Email the shop (brand email) immediately on: new repair booking,
    quote approved/declined, online payment received, warranty claim, grievance, privacy
    request, contact message. A daily 8:30 summary email: today's pickups and drops,
    jobs waiting for quote approval, ready but uncollected devices, overdue SLAs. Tests.
17. **Pickup and drop run sheet.** A staff page listing the day's pickups and drops by
    time slot with address, phone and map link, assignable to a staff member, usable on a
    phone; drop needs the delivery OTP (already built) or a signature photo. Tests.
18. **Shop payments.** Recording a cash or UPI payment issues a numbered receipt (email
    and PDF). A daily cash/UPI report for the shop with totals per method and per staff
    member. Tests.
19. **Invoice wording.** With GST off, documents say "INVOICE" (not "TAX INVOICE"), no
    GSTIN/HSN/SAC/tax lines, and include "Not registered under GST". Confirm on invoice,
    receipt, quote and job card PDFs. Tests.
20. **Repair status messages.** Every status change the customer cares about (booked,
    picked up, diagnosed/quote ready, approved, in repair, ready, out for drop, delivered,
    warranty claim updates) sends one clear email and shows on the tracking page. Check
    none mentions hidden services or old warranty periods. Tests.
21. **Review request.** Three days after handover, one email asking for a rating, with a
    link to the Google Business review page from a setting (blank = not sent). Tests.

## Part F: backups and security
22. **Back up uploaded files, not just the database.** The daily backup is
    `backup:run --only-db`; intake photos, repair photos, attachments and PDFs in storage
    are not backed up off-site. Add a daily files backup of the private and public upload
    folders (exclude cache, logs and build files) to the same disks, keep the DB backup as
    is, and extend `app:health-check` to require a fresh files backup too. Document the
    restore steps in `docs/PRODUCTION-DEPLOY.md`. Tests with faked disks.
23. **Staff two-factor.** Two-factor is optional today. Require it for admin, manager and
    any role that can see customer data or money, with a grace period of 7 days and
    recovery codes. Customers stay optional. Tests.
24. **Security review.** OTP rate limits and expiry, login throttling, Cashfree webhook
    signature and replay protection, CSRF, security headers (CSP, HSTS, frame-ancestors),
    upload type/size limits and malware-safe storage outside the web root, role
    permissions for every Filament resource and action, IDOR checks on every customer URL
    (jobs, invoices, quotes, receipts, chats, privacy cases). Fix and test each finding.

## Part G: AI chat assistant (built, switched off — keep it off)
The assistant exists (`app/Services/Ai`, Anthropic driver, tools, staff handoff), but
production has `AI_ENABLED=false`, the live chat is answered by staff, and the approved
Privacy Policy says no AI provider is used at launch.
25. **Staff live chat works end to end.** Customer opens chat → staff see it in the inbox
    (with sound/badge), reply, use canned replies, hand off to a ticket; customer gets an
    email if they left before the reply; outside shop hours the widget says when staff
    will reply. Playwright for both sides.
26. **Make the AI ready, not live.** Empty `AI_MODEL` defaults to `claude-haiku-5-5`.
    The assistant answers only launch topics (repairs for laptop/MacBook/desktop, catalogue
    prices, 30-day warranty, free diagnosis, shop hours, pickup area, policies), never
    offers hidden services, refunds, insurance or other warranty periods, and hands off to
    staff for payments, complaints, legal questions and anything it cannot verify. Its
    knowledge comes from the catalogue, settings and published policy pages, not
    hard-coded text. Daily budget cap and per-conversation limit stop calls; personal
    data masked in logs; any failure falls back to "a staff member will reply". Tests with
    the fake driver only; never call the real API.
27. Write `docs/AI-ASSISTANT.md`: how to switch it on (key via
    `deploy/set-production-env.sh ANTHROPIC_API_KEY`, `AI_ENABLED=true`, budget values),
    expected monthly cost range, and the **Privacy Policy row the lawyer must approve
    first** (Anthropic, chat messages, United States, cross-border wording like the
    Backblaze row).

## Part H: launch checks
28. **Repair-only sweep.** Crawl every public route, the sitemap, emails, PDFs and the
    assistant with the launch flags: no link or mention of AMC, mobile/tablet repair,
    doorstep, shop, buyback, scrap, refunds, insurance or other warranty periods; hidden
    routes return 404. A test fails if a hidden service is linked.
29. **End-to-end journeys** (Playwright, desktop and 390 px): new customer → email OTP →
    book laptop (shop visit), MacBook (pickup), desktop (pickup) → intake record →
    diagnosis and quote (one with "uncertain outcome") → approval → repair → invoice →
    cash, UPI and Cashfree-fake payment → ready email → drop with OTP → warranty claim →
    grievance → privacy export and deletion request.
30. **Go-live check.** `app:go-live-check` also reports: files backup fresh, staff 2FA
    enforced, brand email set, shop hours set, unclaimed-device switch state, pickup
    "beyond city" switch state, AI off. Disabled-by-decision items are not failures.

## Part I: gates and handoff
31. Run every gate: Pest, Pint, PHPStan (`--memory-limit=1G`), `npm run build`, the
    **whole** desktop and mobile Playwright suites in single runs (three times; all must
    pass), Lighthouse, `composer audit`, `npm audit --omit=dev`,
    `bash scripts/check-ai-docs.sh`.
32. Update `PROGRESS.md`, `BLOCKERS.md`, `docs/STATUS.md`, `docs/FEATURES.md`,
    `docs/STAFF-GUIDE.md`. Push to `dev`. Report: commits; what changed per item (by
    number); every gate with exact numbers; new settings and their defaults; anything
    blocked, why, and who must act.
