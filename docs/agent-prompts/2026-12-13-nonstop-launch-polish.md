# Agent prompt: non-stop launch polish (13 December 2026)

Copy everything below the line into your coding agent.

---

Work non-stop through this list, in order, on branch `dev` in this repo. Do not stop to ask
me between items. If an item needs an owner decision or a secret, record it in
`BLOCKERS.md`, skip it, and continue with the next item. Stop only when every item is
done or recorded as blocked, then send one handoff report.

## Rules (never break these)
- Launch scope is laptop, MacBook and desktop repair only. Keep AMC, mobile repair,
  doorstep, shop, buyback and scrap off.
- Do **not** touch production or staging servers, `shared/.env`, DNS, Hostinger, Cashfree,
  Zoho or Backblaze. Another assistant deploys. Never seed production.
- Backups stay on **Backblaze B2 (Netherlands)**. Do not switch to AWS or India storage
  again; the lawyer allowed overseas backups.
- Do not edit `docs/legal/final/*` or `docs/legal/for-lawyer/*`; they are lawyer-approved.
- Never commit secrets, `.env*` (except `.env.production.example` with blank values),
  `deploy/staging-secrets/`, `project-ai-kit/` or `project-ai-kit.zip`.
- No force-push. Commit in small, clear commits; push to `dev` only (not `main`).
- Use `./bin/php`. Before each commit run the gates for what you changed; before the final
  handoff run all of them: Pest, Pint, PHPStan (`--memory-limit=1G`), `npm run build`,
  Playwright desktop and mobile, Lighthouse, `bash scripts/check-ai-docs.sh`.
- Update `PROGRESS.md`, `BLOCKERS.md` and `docs/STATUS.md` at the end.

## Items
1. **Uncommitted cookie helper.** `app/Support/helpers.php` has an uncommitted
   `cookie_consent_allows()` that nothing uses. Either use it where the server decides
   whether to render optional scripts (with a test), or remove it. Commit the result.
2. **Stale blockers.** `BLOCKERS.md` still says the legal pages are drafts that must be
   pasted into the CMS. They are approved and published with `app:publish-legal-pages`.
   Rewrite those bullets; remove anything already done (Zoho mail is configured; the
   Backblaze key is entered). Keep real open items: Cashfree live keys, catalogue price
   and warranty approval, shop hours and pickup area.
3. **Consistency check against the approved legal texts.** Compare site copy, booking
   wizard, emails, invoices and FAQ with `docs/legal/final/01`–`06`: no refunds on
   completed repairs, shop collection or pickup/drop only (no courier), Bengaluru city
   limits, warranty 30/90/180 days, support@mydeviceservice.com, shop hours Mon–Sat
   9:00–20:00, grievance response 2 working days / resolution 30 days. Fix the app copy
   (never the legal texts) and add Hindi strings. List any contradiction you cannot fix
   in `BLOCKERS.md`.
4. **Email templates.** Make every customer email (OTP, booking received, quote ready,
   repair ready, invoice, warranty claim) show the Mydeviceservice.com brand, support@
   address, phone and a link to the relevant policy. No "DeviceCare" or care@ in
   customer-facing text. Add tests that render each mail.
5. **Cashfree readiness without live keys.** Using Cashfree **sandbox/fake** mode only,
   cover with tests: order creation, return URL, `POST /webhooks/cashfree` signature
   check (valid, invalid, replayed), duplicate webhook idempotency, failed payment, and
   the "advance for work not done" refund path described in the refund policy. No real
   money and no live keys.
6. **Go-live check.** Make `app:go-live-check` list, in plain words, exactly what is
   still missing for a public launch on this repair-only scope (for example Cashfree
   live keys, `APP_ENV`, Basic Auth, noindex). Do not mark disabled-by-decision items
   (SMS, WhatsApp, shipping) as failures. Add tests.
7. **Staff guide.** Write `docs/STAFF-GUIDE.md`: a short, plain-English guide for shop
   staff covering a booking from intake to handover, writing a quote, taking cash/UPI,
   issuing the invoice, handling a warranty claim, and answering chat. Screenshots are
   optional.
8. **Error and empty states.** Check 404, 419, 429, 500 and maintenance pages, and
   empty states in the customer dashboard, for brand, wording and mobile layout at
   390 px. Fix and add Playwright coverage.
9. **Backup alert recipient.** `config/backup.php` sends backup notifications to the
   placeholder `your@example.com`. Read it from env (for example
   `BACKUP_NOTIFICATION_EMAIL`, falling back to `MONITOR_ALERT_EMAIL`, then the brand
   email), add it blank to `.env.production.example` and document it. Add a test.
10. **Empty env values break mail.** On production, the lines `MAIL_URL=` and
    `MAIL_EHLO_DOMAIN=` (present but empty) broke SMTP: an empty `MAIL_URL` made Laravel
    ignore the SMTP mailer ("Unsupported mail transport []"), and an empty EHLO domain
    was rejected by Zoho. Remove or comment out those empty lines in
    `.env.production.example`, make `config/mail.php` treat empty strings as unset
    (`env('MAIL_URL') ?: null`, EHLO falling back to the APP_URL host), and add a test.
    Also update the docs: Zoho mailboxes on our own domain use host `smtppro.zoho.in`
    on port 465 with an app-specific password.
11. **Final gates and handoff.** Run every gate listed above, push to `dev`, and report:
   commits, what changed per item, gate results with numbers, and what is blocked and
   why.
