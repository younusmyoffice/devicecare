# Agent prompt: continue the remaining work, items 8–32 (14 December 2026)

Copy everything below the line into your coding agent.

---

Continue `docs/agent-prompts/2026-12-14-remaining-work.md` from **item 8** to the end
(items 8–32). Items 1–7 and the full-test prompt are done (latest pushed commit
`292de46`). Pull `dev` first (`git pull --ff-only`).

**Start with the unfinished work already in this checkout:** about 59 changed files
(for example `app/Filament/Admin/Actions/RepairActions.php` and `OrderActions.php`) are
uncommitted from your earlier start on these items. Finish that work, test it and commit
it before anything else; do not discard it.

**One test run at a time.** Never run Pest or Playwright in parallel with another run on
the same test database (`devicecare_test`): parallel runs deadlock and produce false
failures.

Work **non-stop**. Do not stop after a part, do not ask me between items, and do not
send a report until item 32 is finished. If an item needs an owner decision or a secret,
build everything around it behind a setting that defaults to the safe choice, write the
exact question in `BLOCKERS.md`, and continue with the next item.

All rules and owner decisions in that file still apply. In short:
- Repair-only launch scope; hidden services stay off.
- No servers, no secrets, no edits to `docs/legal/final/*` or `docs/legal/for-lawyer/*`.
- Push to `dev` only, no force-push.
- Every new customer string needs Hindi; every feature needs tests.
- The approved policies (`docs/legal/final/`) are the source of truth for wording:
  30-day warranty, no refunds of completed repairs, no insurance, "uncertain outcome"
  warning, custody limit "as recorded at intake", unclaimed devices after six months and
  three reminders with 30 days' notice, Karnataka-only pickup, contact@ email, 10-year
  retention, grievance acknowledged in 2 working days and resolved in 30 days.

Commit after each item (or each small group of items) and push, so work is never left
uncommitted again.

Order of work, most important first:
1. **Item 22 first: back up uploaded files**, not just the database. Intake photos from
   item 8 must be covered from day one.
2. Items 8–11 (intake record, uncertain-outcome quotes, collection reminders and
   unclaimed devices, staff authority).
3. Items 12–15 (privacy requests, grievance, retention, consent).
4. Items 16–21 (staff alerts, run sheet, receipts, invoice wording, status emails,
   review request).
5. Items 23–24 (staff two-factor, security review).
6. Items 25–27 (staff live chat end to end; AI ready but **off**; `docs/AI-ASSISTANT.md`).
7. Items 28–30 (repair-only sweep, full journeys, go-live check).
8. Items 31–32: **every** gate, including the full Pest suite in one run, the whole
   desktop and mobile Playwright suites (three full runs, all passing), Lighthouse,
   `composer audit` and `npm audit --omit=dev`. Then update the docs, push, and send one
   report: commits, what changed per item number, every gate with exact numbers, new
   settings and their defaults, and anything blocked with who must act.

Last time you ran only the rewritten test files after fixing 4 failures, and skipped
Playwright and Lighthouse. This time the final report must show full-suite results from
after your last code change.
