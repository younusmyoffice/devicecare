# Deploy mydeviceservice from the Mac

Use `scripts/deploy` from the repository root. The legacy root `deploy.sh` is for a VPS. Hostinger uses separate releases and shared files. This command never pushes Git, runs GitHub Actions, sets credentials, seeds data or activates online payments.

## Prepare locally

1. Run the full local gates in an isolated clone with test databases and fake providers. See [Testing](TESTING.md). Use `./bin/php` for Pest, Pint and PHPStan. Run the Vite build, Playwright and standalone Lighthouse. Check Composer and npm audits, `python3 tests/deployment.py` and `bash scripts/check-ai-docs.sh`. Review pending migrations for compatibility with the previous release. The deploy command does not run the test suite.
2. Keep test automation enabled. Use reviewed PRs to dev. Set SSH_TARGET privately to the verified hosting account and host before an authorized deployment. Approved policies and FAQs must be provisioned privately. Confirm the remote SHA and review the local results. No paid GitHub services are required.
3. From a clean tracked dev checkout, run the following. Untracked files are excluded. The two previews use no network. The build needs Python 3.9+, Node/npm, Git, tar, `./bin/php` and the local `composer.phar`. It installs dependencies inside a temporary directory.

```sh
scripts/deploy staging
scripts/deploy prod
scripts/deploy staging --build
```

Record the full commit SHA and archive checksum. Keep the archive and receipts in ignored `storage/releases/`. Rebuilding changes the checksum and requires another staging deployment.

## Apply only with approval for that host and SHA

Use the reviewed 40-character SHA in place of FULL_SHA. SSH uses the known Hostinger key and port from the [production guide](PRODUCTION-DEPLOY.md). The default identity is `~/.ssh/digipark_deploy`. Set `SSH_KEY` to a different key path only when needed. Strict host checking and noninteractive authentication are required. Never copy the key into the project.

```sh
scripts/deploy staging --apply FULL_SHA
```

Review [staging](HOSTINGER-STAGING.md) on desktop and phone. Check staff access, a test repair, quotes, both queue workers, disabled online checkout and unchanged payment records. Confirm noindex and logged messages. Do not send real messages or initiate payments. Record the results and obtain separate production approval.

```sh
scripts/deploy prod --apply FULL_SHA
```

Type `production FULL_SHA` when prompted. Production requires the same local archive, its successful staging receipt and the matching marker on the active staging release. Both commands verify HEAD against origin/dev and require a clean tracked tree.

## Safety and recovery

- The remote job locks both targets, verifies links, checks free space and the archive checksum, then checks the current application URL, database, repair-only flags and payment hold. It preserves the shared environment and uploads. Both sites currently run with APP_ENV set to staging.
- Only production creates backups. Before migration it verifies AES-256 database and upload archives on local storage and B2, including decryption, SQL table coverage and matching SHA-256 checksums. Staging runs six operational checks without backup jobs, credentials or archive freshness checks. Never rely on staging for data recovery.
- It checks application health, extracts a separate release, verifies the new configuration, runs pending migrations, refreshes caches and the sitemap, switches the current link atomically and restarts workers. It checks public HTTP responses, indexing headers, staging webhook rejection and application health. Confirm actual worker processing and backup retention separately.
- Record the printed previous release, new release and backup checksums privately. A failed switch or smoke check attempts to restore the old link, shared views and workers. Database migrations remain applied. An interrupted SSH session can leave the result uncertain. Inspect the current link and health before retrying. Retain the previous release and backups. Follow the [restore procedure](PRODUCTION-DEPLOY.md#restore-customer-files-and-database-together) if schema recovery is necessary. Never automatically restore over newer writes.
