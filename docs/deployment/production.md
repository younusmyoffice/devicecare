# Preparing an independent host

Use a dedicated service account, HTTPS and only public/ as document root. Restrict write access to bootstrap/cache and storage. Keep application keys, provider secrets, database accounts and backups separate per environment. Disable debug, local OTP, mock checkout and demo users. Review AppServiceProvider production requirements before setting APP_ENV. Never bypass provider guards to make a deployment start.

A custom host must adapt [BackupPolicy](../../app/Services/BackupPolicy.php), branding, legal terms, retention, service data, payment policy and any operator-specific commands. The existing operator's payment-hold configuration is separate. Never copy it into a new production environment.

Build locked assets, test on [staging](staging.md), verify [recovery](backups.md), apply reviewed migrations, link storage, start supervised workers and run schedule:run every minute. Check /up, failed jobs, the scheduler heartbeat, indexing, private file access and staff MFA. Use [upgrades](upgrades.md) for release changes. The [Hostinger notes](../PRODUCTION-DEPLOY.md) target one operator and are not generic bootstrap scripts.
