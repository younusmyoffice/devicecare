# Agent prompt: "uncertain outcome" repair quotes (14 December 2026)

Give this to the agent **after** it finishes the full-test prompt. Copy everything below
the line.

---

Work on branch `dev` (pull first). Same rules as before: no servers, no secrets, push to
`dev` only, never edit `docs/legal/final/*` or `docs/legal/for-lawyer/*`, run the gates.

The owner does not give refunds on completed repairs. Instead, the revised Refund Policy
(`docs/legal/for-lawyer/revision-2026-12-14/03-refund-and-returns-policy.md`, section
"Repairs with an uncertain outcome") promises that when a technician judges a repair
doubtful, staff warn the customer **before** the quote is approved and the quote is marked
**"uncertain outcome"**. Build that:

1. **Quote flag.** On a repair job's quote/diagnosis, staff can tick "Uncertain outcome"
   and must then enter a short reason (required, for example "liquid damage on board").
   Store who set it and when. Only technicians, managers and admins can set or clear it;
   clearing after the customer approved is not allowed.
2. **Customer sees it before approving.** On the customer quote page, the quote email and
   the quote PDF, show a clear warning box: "Uncertain outcome", the reason, and the
   policy sentence that the fault may return, the charge is not refundable, and the
   30-day warranty still covers the replaced part and workmanship. Link the Refund Policy.
3. **Explicit acknowledgement.** When the flag is set, the customer cannot approve the
   quote online without ticking "I understand this repair may not last and the charge is
   not refundable". When staff record an approval taken in the shop or by phone, they must
   tick "Customer was told the outcome is uncertain" and choose how (in person, phone).
   Store the acknowledgement (who, when, channel, IP for online) on the job; it is
   evidence for chargebacks and consumer complaints, so it must not be editable.
4. **Repeat faults.** If a warranty claim is raised on a job that had the flag, show staff
   a banner: "Uncertain-outcome repair: advise the customer before charging for new
   work." Staff record whether further work was offered and accepted.
5. **Invoice and job card.** Show "Uncertain outcome (customer acknowledged on <date>)"
   on the invoice and job card when the flag was set.
6. **Reports.** In the admin panel, a filter for uncertain-outcome jobs and how many came
   back under warranty.
7. **Hindi** strings for every new customer-facing text.
8. **Tests:** setting the flag needs a reason; customer approval blocked without the tick;
   staff approval needs the "customer was told" tick; acknowledgement stored and not
   editable; warning shown on page, email and PDF; warranty-claim banner; role limits.
   Playwright for the customer approval at 390 px and desktop.
9. Update `PROGRESS.md`, `docs/STATUS.md`, `docs/STAFF-GUIDE.md` (how and when to use the
   flag), push to `dev`, and report gates with exact numbers.
