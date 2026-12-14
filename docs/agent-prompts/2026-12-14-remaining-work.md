# Agent prompt: remaining launch work (14 December 2026)

Copy everything below the line into your coding agent. It replaces the separate
"uncertain outcome" prompt (included here as Part C).

---

Work non-stop on branch `dev`. Do not stop to ask me between items. If something needs an
owner decision or a secret, record it in `BLOCKERS.md`, skip it and continue. Stop only
when every item is done or recorded as blocked, then send one handoff report.

## Rules (never break these)
- Launch scope: laptop, MacBook and desktop repair only. Keep AMC, mobile repair,
  doorstep, shop, buyback and scrap off.
- Do **not** touch production or staging servers, `shared/.env`, DNS, Hostinger, Cashfree,
  Zoho, Backblaze or Anthropic. Another assistant deploys. Never seed production.
- Never edit `docs/legal/final/*` or `docs/legal/for-lawyer/*`.
- Never commit secrets, `.env*` (except blank-valued `.env.production.example`),
  `deploy/staging-secrets/`, `project-ai-kit/` or `project-ai-kit.zip`.
- No force-push. Small, clear commits; push to `dev` only (not `main`).
- Use `./bin/php`. Fix failures at their cause with a regression test; never skip or
  loosen a test.

## Part A: finish and commit what is already done
1. Your full-test-and-finish work (service-area settings, FAQ draft and `app:publish-faq`,
   `docs/SERVICE-AREA.md`, the 30-day catalogue in `database/data/repair-catalogue.php`,
   and the rest) is **still uncommitted** on this Mac: about 110 changed files. Review it,
   run the gates, commit it in sensible commits and push to `dev`. Make sure
   `database/data/repair-catalogue.php` (every repair 30 days, diagnosis/backup/recovery
   0) is included.

## Part B: owner decisions of 14 December 2026 (apply everywhere)
2. **Single 30-day repair warranty.** Replace every "30, 90 or 180 days" in app copy,
   Hindi strings, seeders (`DatabaseSeeder`, `ProductionSeeder` placeholder bodies, demo
   FAQs), `docs/FAQ-DRAFT.md`, `docs/STAFF-GUIDE.md`, `docs/REPAIR-CATALOGUE.md`, emails,
   PDFs and the AI assistant's knowledge. Staff cannot pick another period for a repair;
   diagnosis, data backup and data recovery show "No warranty". Remove the
   "no service has 180 days" blocker. Tests.
3. **No refunds, no insurance.** Remove any app copy that offers insurance,
   declared-value cover or refunds of completed repairs. Refunds remain only for duplicate
   or wrong payments and advances for work not done.
4. **Pickup area: Bengaluru plus nearby areas within Karnataka.** No 50 km wording, and
   never accept a pincode outside Karnataka (for example Hosur 635109) for pickup, even
   when the "beyond city limits" switch is on. Update `docs/SERVICE-AREA.md`. Tests.
5. **Email address contact@mydeviceservice.com, behind one switch.** The revised policies
   use contact@ but are not approved yet. Make the public address come only from the
   `brand.email` setting / `BRAND_EMAIL` (and `BRAND_SUPPORT_EMAIL`, `MAIL_FROM_ADDRESS`),
   with no hard-coded support@ or contact@ left in views, mails, PDFs, seeders or the
   assistant. Change the code defaults and `.env.production.example` to contact@. Add a
   test that fails if a literal `@mydeviceservice.com` address appears in
   `resources/views`, `app` or `lang`.

## Part C: features the revised policies promise
6. **"Uncertain outcome" quotes** (Refund Policy, revised). On a repair quote, a
   technician, manager or admin can tick "Uncertain outcome" and must give a reason.
   - The customer sees a warning box with the reason, the "not refundable, 30-day warranty
     still applies" sentence and a Refund Policy link, on the quote page, quote email and
     quote PDF.
   - Online approval needs the tick "I understand this repair may not last and the charge
     is not refundable". A staff-recorded approval (shop or phone) needs "Customer was
     told the outcome is uncertain" and the channel.
   - Store the acknowledgement (who, when, channel, IP for online) permanently and
     read-only. The flag cannot be cleared after approval.
   - On a warranty claim for a flagged job, show staff "Uncertain-outcome repair: advise
     the customer before charging for new work" and record what was offered.
   - Show "Uncertain outcome (customer acknowledged on <date>)" on the invoice and job
     card. Admin filter and a count of flagged jobs returned under warranty.
7. **Device value and condition at intake** (custody cap in the revised Terms: "limited to
   the reasonable repair or replacement value of the device as recorded at intake"). At
   intake (shop or pickup), staff must record the device's condition, accessories
   received, intake photos and an estimated value in rupees. Show them on the job card the
   customer signs or receives by email. Read-only after intake except by an admin, with an
   audit trail. Tests.
8. **Unclaimed devices** (revised Service Delivery Policy). When a repair is completed
   and the device is not collected: reminders by email (and a staff call task) at 7, 30
   and 90 days; after six months and at least three reminders, staff can mark it "Notice
   of abandonment sent", which sends a written notice to the registered email and creates
   a call task; only 30 days after that notice can an admin mark it "Abandoned — disposed
   or recycled", with a reason. Every step logged. Put the whole process behind a setting
   **"Unclaimed-device process", default OFF**, because the policy is not approved yet;
   while off, only the reminders run. Tests with the clock moved.
9. **Staff authority for exceptions** (Cancellation Policy: "documented authority").
   Write `docs/STAFF-AUTHORITY.md`: who may waive a charge, discount, or approve a refund
   for a duplicate/wrong payment or an unused advance, and up to what amount (leave the
   amounts as `[owner to set]`). Make sure the app enforces it: only those roles see the
   actions, and every exception needs a reason and is logged. Tests.

## Part D: AI chat assistant (built, switched off)
The assistant is built (`app/Services/Ai`, Anthropic driver, tools, staff handoff) but
production runs `AI_ENABLED=false`; the chat is answered by staff, and the approved
Privacy Policy says no AI provider is used at launch. Do **not** enable it. Make it ready:
10. Default model: change `config/ai.php` so an empty `AI_MODEL` uses
    `claude-haiku-5-5` (cheap, fast for support chat); keep `AI_MODEL` overridable.
11. Scope: the assistant must answer only repair-only launch topics (laptop, MacBook,
    desktop repair, prices from the catalogue, 30-day warranty, shop hours Mon–Sat
    9:00–20:00, pickup area, policies) and never offer hidden services, refunds,
    insurance or a different warranty. It must hand off to staff for anything about
    payments, complaints, legal or a specific job's status it cannot verify. Refresh its
    knowledge from the catalogue and the published policy pages, not hard-coded text.
12. Safety and cost: confirm the daily budget cap stops calls, the per-conversation
    limit works, personal data is masked in logs, and a failure falls back to "a staff
    member will reply". Tests with the fake driver only; never call the real API.
13. Write `docs/AI-ASSISTANT.md`: how to switch it on (API key via
    `deploy/set-production-env.sh ANTHROPIC_API_KEY`, `AI_ENABLED=true`, budget values),
    and the **Privacy Policy row the lawyer must approve first** (Anthropic, processing
    chat messages, United States, cross-border wording like the Backblaze row).

## Part E: gates and handoff
14. Run every gate: Pest, Pint, PHPStan (`--memory-limit=1G`), `npm run build`, the
    **whole** desktop and mobile Playwright suites in single runs, Lighthouse,
    `composer audit`, `npm audit --omit=dev`, `bash scripts/check-ai-docs.sh`.
15. Update `PROGRESS.md`, `BLOCKERS.md`, `docs/STATUS.md`, `docs/FEATURES.md`. Push to
    `dev`. Report: commits, what changed per item, gate results with exact numbers, and
    what is blocked and who must act.
