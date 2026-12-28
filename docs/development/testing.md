# Verification

## Isolation first

Use a throwaway local MySQL or MariaDB server, including for browser tests. Create devicecare_test and give a dedicated user access only to disposable schemas. Check the actual server, port, database and user before proceeding. Clear cached configuration. Never point these commands at an operator machine's normal database. The tests refresh tables. Playwright drops and recreates devicecare_e2e and devicecare_launch_e2e. With MDS_ISOLATED=1 the prefix is mydeviceservice instead.

Use the same local TCP port in DB_PORT and E2E_DB_PORT. Export DB_USERNAME and DB_PASSWORD in your private shell, leave DB_URL and DB_SOCKET unset, and set DB_HOST to 127.0.0.1. MySQL CLI is required. The following assumes a dedicated server on 33987. Substitute its actual port.

```sh
export DB_PORT=33987 E2E_DB_PORT=33987 DB_HOST=127.0.0.1
composer validate
composer install
composer audit --locked
npm ci && npm audit && npm run build
./bin/php artisan config:clear
DB_DATABASE=devicecare_test ./bin/php artisan test --filter=CommunityDemoTest
DB_DATABASE=devicecare_test ./bin/php vendor/bin/pest
./bin/php vendor/bin/pint --test
./bin/php vendor/bin/phpstan analyse --memory-limit=1G
npx playwright install chromium
E2E_DISPOSABLE=1 npm run test:e2e
make docs
python3 tests/deployment.py
```

With PCOV enabled add `--coverage-clover=storage/coverage.xml` to Pest. Divide the final project coveredstatements by statements. No source exclusions added. PHPStan's existing configuration excludes Filament, so check panel authorization via Pest and browser tests.

Run `npm run lighthouse` on its own against the seeded local demo after enabling the catalog flags. Avoid concurrent browser projects using the same schemas. See [browser notes](../TESTING.md).

## Where to look

| Behavior | Test entry |
| --- | --- |
| Booking, assignment, workflow, buyback, stock and collection | LifecycleTest, Commerce/ServiceBookingTest, CommunityDemoTest |
| Checkout, settlement, refund, authorization | Commerce/CheckoutJourneyTest, OrderRefundTest, Authorization/PermissionMatrixTest |
| API and auth | ApiV1Test, ApiGateTest, AuthTest |
| Localization and accessibility | HindiCoverageTest, guest.spec.ts, a11y.spec.ts |
| PWA, warranty, invoices and mobile | PwaTest, pwa.spec.ts, z-release.spec.ts, zz-launch.spec.ts |

These are paths under tests/Feature and tests/e2e. A passing suite does not prove physical device compatibility or provider delivery.

## Make shortcuts

On a new empty Compose project use `make setup` once. It builds and seeds. For later runs use `make start` and `make stop`. These retain volumes. In a native checkout with installed dependencies use `make build` for Vite and `make lint` for Pint and PHPStan. After confirming the disposable server and exporting the variables above use `E2E_DISPOSABLE=1 make test` for Pest. This flag only acknowledges the destructive nature of the tests. It cannot verify ownership of the database.

Run `make check-source` from Git to inspect the committed HEAD archive. It checks required files, synthetic catalog size, selected credential patterns and unwanted paths. It does not inspect uncommitted edits, grant asset rights or replace a manual content review.
