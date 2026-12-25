# Testing

First follow [database isolation](development/testing.md). Set E2E_DISPOSABLE=1 only for an isolated server. Run commands from the repository root. The PHP wrapper loads the extensions required on the development Mac.

| Check | Command and prerequisites |
|---|---|
| Full PHP suite | ./bin/php vendor/bin/pest with local MySQL and devicecare_test. Pest uses RefreshDatabase in feature tests. |
| One feature | ./bin/php vendor/bin/pest tests/Feature/SourceCatalogTest.php |
| PHP style and types | ./bin/php vendor/bin/pint --test and ./bin/php vendor/bin/phpstan analyse --memory-limit=1G |
| Assets and browser flows | npm ci, npm run build, then npm run test:e2e. The preparation script uses the separate browser QA database. |
| Coverage | With PCOV enabled, run vendor/bin/pest --coverage-clover=storage/coverage.xml. |
| Documentation | bash scripts/gen-context.sh refreshes navigation. bash scripts/check-ai-docs.sh checks documentation limits, credential patterns and template warnings. |

[CI](../.github/workflows/ci.yml) uses MySQL 8 and runs on pull requests and pushes to main, dev or codex branches. [PHPUnit settings](../phpunit.xml) isolate mail, cache and queues. Tests use [factories and seeders](../database).

For catalog smoke testing, open a listing with a photo and one without on desktop and mobile. Verify the reference price, unconfirmed warranty and unavailable checkout. Prior staging evidence is in [the deployment record](HOSTINGER-STAGING.md). The [QA report](QA-2026-11-30.md) records 77.04% historical line coverage, targeted Firefox/WebKit rechecks and the initial visual review. The [final report](../FINAL_REPORT.md) records the latest Safari, screenshot and coverage checks.

For manual checkout verification, use a seeded test product in an isolated environment, place a cash-on-delivery order and confirm reserved quantity and order ownership. For repair, book an available slot and trace the job through delivery verification. Use the provider test configuration for online payments. [OrderFlowTest](../tests/Feature/OrderFlowTest.php), [DeliveryOtpTest](../tests/Feature/DeliveryOtpTest.php) and [PaymentWebhookTest](../tests/Feature/PaymentWebhookTest.php) exercise the corresponding server-side paths.

For desktop WebKit on this Mac, keep the display awake during the run. With the screen asleep, WebKit reported that the document root intercepted clicks on visibly unobstructed buttons. The same click passed at both 1× and 2× after waking the display. Run `node scripts/e2e-prepare.mjs` before `caffeinate -diu npx playwright test --project=webkit`. The preparation command resets the local browser QA database, so run other browser projects sequentially.

## Historical PHP baseline

2026-12-01 on local dev at 53b46a5. Running `./bin/php vendor/bin/pest` against devicecare_test passed all 460 tests with 2,067 assertions in 879.24 seconds. This run covers the PHP suite. Browser and coverage measurements above are dated separately.
