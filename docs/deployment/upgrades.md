# Upgrades

Compare the deployed Git SHA to the candidate. Review composer.lock, package-lock.json, configuration keys, queue payloads and database/migrations. Install from locks and build assets in a new directory. Rehearse on isolated data. Capture and verify backups before production changes.

Inspect migrate:status, apply approved migrations, refresh caches and restart workers. Keep shared .env, uploads and the previous compatible release. Roll back the app only when the schema remains compatible. A release link switch does not undo data changes. Never automatically seed or reset an existing installation.
