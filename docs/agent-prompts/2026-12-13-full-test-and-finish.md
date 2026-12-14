# Agent prompt: full test and finish (13 December 2026)

Copy everything below the line into your coding agent.

---

Work non-stop on branch `dev`. Pull first (`git pull --ff-only`); the latest commit is
`b45fd63`. Do not stop to ask me between items. If something needs an owner decision or
a secret, record it in `BLOCKERS.md`, skip it and continue. Stop only when every item is
done or recorded as blocked, then send one handoff report.

## Rules (never break these)
- Launch scope: laptop, MacBook and desktop repair only. Keep AMC, mobile repair,
  doorstep, shop, buyback and scrap off.
- Do **not** touch production or staging servers, `shared/.env`, DNS, Hostinger, Cashfree,
  Zoho or Backblaze. Another assistant deploys. Never seed production.
- Backups stay on Backblaze B2 (Netherlands). Do not edit `docs/legal/final/*` or
  `docs/legal/for-lawyer/*`.
- Never commit secrets, `.env*` (except blank-valued `.env.production.example`),
  `deploy/staging-secrets/`, `project-ai-kit/` or `project-ai-kit.zip`.
- No force-push. Small, clear commits; push to `dev` only (not `main`).
- Use `./bin/php`. Fix every failure you find at its cause, with a regression test; never
  skip, delete or loosen a test to make it pass.

## Part A: full test run (every gate, from a clean state)
Run all of these and keep the exact numbers:
1. `./bin/php vendor/bin/pest` (whole suite, isolated test database).
2. Pint on the whole project; PHPStan level 5 with `--memory-limit=1G`.
3. `npm ci && npm run build`.
4. Playwright: the **whole** desktop suite and the **whole** mobile suite in single runs.
   Last time 6 desktop failures were only rerun individually; the full desktop run must
   pass in one go. If a test is flaky, find and fix the cause (waits, ordering, shared
   state); rerun the full suite three times to prove it is stable.
5. Lighthouse on all configured pages.
6. `bash scripts/check-ai-docs.sh`.
7. `composer audit` and `npm audit --omit=dev`: fix or record high/critical findings.

## Part B: launch-readiness checks (fix anything wrong)
1. **Production boot rehearsal.** Locally, with a copy of `.env.production.example`
   filled with fake/sandbox values and `APP_ENV=production`, confirm the app boots,
   `php artisan optimize` works, and `app:go-live-check` reports only the expected
   owner items. Confirm the guard refuses to boot when a required key is missing. Do not
   commit that env file.
2. **Empty env values.** Search `config/*.php` for `env('X', default)` where an empty
   `X=` line in `.env.production.example` would wipe the default (as happened with
   `MAIL_URL` and `MAIL_EHLO_DOMAIN`). Fix the risky ones with `?:` and add tests.
3. **Repair-only scope sweep.** Crawl every public route and the sitemap with the
   launch flags (`FEATURE_AMC/MOBILE_REPAIR/DOORSTEP_REPAIR/SHOP/BUYBACK/SCRAP=false`).
   No page, menu, footer, email, PDF, chat/AI answer, JSON-LD or sitemap entry may offer
   or link to a hidden service. Hidden routes must return 404. Add a test that fails if a
   hidden service is linked.
4. **End-to-end booking flow** (Playwright, both viewports): new customer → email OTP →
   book a laptop, a MacBook and a desktop repair (one shop visit, one pickup/drop) →
   staff diagnosis and quote → customer approves → repair → invoice (no GST fields) →
   ready mail → handover → warranty claim. Cash/UPI marked by staff; Cashfree in fake
   mode.
5. **Security.** Check OTP rate limits and expiry, login throttling, the Cashfree webhook
   signature and replay protection, CSRF on all forms, security headers, file-upload
   limits and types, that `/admin` is unreachable to customers, and that staff roles
   cannot see actions outside their permissions. Fix and test.
6. **Hindi.** Every new public string since 12 December has a Hindi translation; the
   Hindi coverage test must pass.
7. **Accessibility.** Keyboard-only run through booking, cookie banner and sign-in;
   visible focus, labels, contrast. Fix issues; keep Lighthouse accessibility at 100.
8. **Draft FAQ (not published).** Prepare repair-only FAQ entries matching
   `docs/legal/final` in `docs/FAQ-DRAFT.md` and an idempotent
   `app:publish-faq {--dry-run}` command that loads them only when run. Do not run it on
   any server; the owner approves the text first.
9. **Pickup/drop area setting (owner decided 14 December 2026).** The service area is
   Bengaluru **plus up to 50 km outside Bengaluru**. Make the pickup/drop area and charge
   admin-editable settings (charge default ₹0). Implement it as an editable pincode
   allowlist, seeded with all Bengaluru Urban pincodes plus pincodes whose post office is
   within 50 km of the shop (Coles Road, Frazer Town, 560005); list the seeded pincodes
   with place names in `docs/SERVICE-AREA.md` for the owner to check. The booking wizard
   checks the pincode: covered → pickup/drop offered; not covered → shop visit only,
   with a polite message. **Keep a separate on/off setting "pickup beyond city limits",
   default OFF**, because the approved policy still says "across Bengaluru city limits"
   until the lawyer approves `docs/legal/for-lawyer/revision-2026-12-14/README.md`. While it
   is off, only city pincodes get pickup/drop. Shop visits stay open to every pincode.
   Tests for covered, uncovered, beyond-city on/off, and the charge shown before
   confirmation.
10. **Prices are approved.** The owner kept the standard catalogue prices. Remove any
    "owner-to-confirm" / "planning figure" wording from public pages (keep the "final
    price is set by a written quote after diagnosis" line).

## Part C: handoff
Update `PROGRESS.md`, `BLOCKERS.md` and `docs/STATUS.md`. Push to `dev`. Report: commits;
what was wrong and how it was fixed; every gate with exact numbers (including the three
full Playwright runs); anything still blocked and who must act.
