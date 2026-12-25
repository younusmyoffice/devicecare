# Recovery rehearsal

Assign an owner. Define recovery time, acceptable data loss, retention and deletion approval. Review host gating in app/Services/BackupPolicy.php and schedule definitions in routes/console.php. A custom domain does not automatically inherit the operator backup policy.

Keep encrypted database and uploads together with the release ID. Protect recovery keys separately. Read back an independent copy, compare digests, authenticate and decrypt each file and check expected tables. Restore only in an isolated environment with outgoing providers and workers disabled. Verify sample counts, foreign keys, attachment authorization and invoice rendering. Record duration and discrepancies privately. Never overwrite newer writes with an unreviewed restore.
