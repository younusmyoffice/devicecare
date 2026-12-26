# Production deployment safeguards

Source publication and GitHub releases never authorize deployment. Keep production accounts, databases, storage locations, secrets and legal inputs in the operator's private runbook. The [operator helper](LOCAL-DEPLOY.md) is specific to a reviewed Hostinger layout. Independent installations require their own configuration.

## Readiness

- Obtain explicit deployment approval for the exact SHA and verify successful [staging](HOSTINGER-STAGING.md) checks and artifact digest. Check active traffic, maintenance window and recovery owner.
- Validate target identity and environment before any write. Use independent production credentials and HTTPS, debug off, restricted staff access, no demo accounts or seed operations. Configure monitoring, queue, scheduler and off-site backups. Keep online payments held unless a separate approved change authorizes them.
- Prepare a private release directory with preserved shared environment and uploads. Provision only approved policy texts outside Git. Never publish example records or test credentials. Validate pending migrations and rollback compatibility.
- Verify fresh production database and upload backups, encryption and independent restore access. Stop on a failed verification. Switch the release pointer only after checks succeed. Refresh caches and workers and smoke-test health, static assets, public repair booking and payment restrictions without sending real requests to providers.

## Restore customer files and database together

Stop writes and pause workers. Preserve the failed state and current environment. For compatible changes, restore the prior application pointer and rebuild caches. If coordinated recovery is needed, verify backup digests and encryption, restore the paired database and uploads into isolation and check schema, record counts, media and ownership against the same recovery point. Reconcile writes since the backup before switching. Resume workers and traffic only after health, permissions and payment guards pass. Record the decision and outcome privately.
