# Data retention

Owner decision: financial, invoice, tax, repair job and warranty records are kept
for **10 years** from the end of the financial year. Support chats are kept for
**180 days** after the last activity. This file maps each data type to the rule
and the code that applies it.

## Rules

| Data | Retention | Code | Notes |
| --- | --- | --- | --- |
| Repair jobs, job cards, intake and handover records | 10 years from end of financial year | No prune job; `app:audit-report` only reads | Never pruned. Soft deletes keep the row for staff. |
| Invoices, payments, credit notes, receipts | 10 years from end of financial year | No prune job | Never pruned. |
| Warranty claims and warranty dates | 10 years from end of financial year | No prune job | Never pruned. |
| Orders, returns and refunds | 10 years from end of financial year | No prune job | Never pruned. |
| Support chats (`ai_conversations`, `ai_messages`) | 180 days after last activity | `ai:prune` (`PruneChats`), `ai.chat_retention_days` | A chat linked to an open ticket is kept. |
| Closed or resolved tickets | 365 days after last activity | `tickets:prune` (`PruneTickets`), `ai.ticket_retention_days` | A ticket with a newer message is kept. The policy floor is 365 days. A setting cannot shorten this or the chat period. |
| Buyback identity proofs | 30 days after the request closes | `buyback:prune-proofs` (`PruneIdentityProofs`) | The proof image is deleted; the audit record stays. |
| OTP codes | 10 minutes | `OtpService` and `privacy:prune-challenges` every minute | Expired codes cannot be used. |
| Activity log | 10 years | No prune job | Audit evidence for exceptions and privacy cases. |
| Privacy request and grievance cases | 10 years | No prune job | Proof that we answered in time. |
| Consent records | 10 years | No prune job | Proof of the choice and the version. |
| Login sessions | 120 minutes idle by default | `config/session.php`, `privacy:prune-challenges` | Database rows cleared every minute. Other drivers use their own expiry. |
| Operational logs | Daily rotation, default 14 days | `config/logging.php` | Configure rotation separately if deploying the single-file driver. |
| Failed jobs | 168 hours, checked weekly | `queue:prune-failed --hours=168` | Restrict access to payloads. |
| Backups | All for 7 days, then daily 16 days, weekly 8 weeks, monthly 4 months, yearly 2 years | `config/backup.php`, `backup:clean` | Same rolling policy for uploads and DB subject to size cap. Reapply erasures on restore. |

`model:prune` runs daily. No model in this project implements `Prunable`, so it
removes nothing. `DataRetentionTest` fails if a financial model becomes prunable.

## What deletion does

A completed deletion request anonymises the account (`SupportPrivacy::anonymise`):
name, email, phone, addresses, chats, tickets and CRM notes are removed or
replaced. Invoices, payments, repair jobs and warranty claims stay, because the
law requires them for 10 years. The privacy case records what was removed.

## How to check

```bash
./bin/php artisan privacy:prune-challenges
./bin/php artisan ai:prune
./bin/php artisan tickets:prune
./bin/php artisan buyback:prune-proofs
./bin/php artisan model:prune
```

Then confirm that `repair_jobs`, `invoices`, `payments` and `warranty_claims`
still count the same rows. `DataRetentionTest` does this for a nine-year-old
record.
