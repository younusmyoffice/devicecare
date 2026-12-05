# DeviceCare status

## Current

5 December 2026 · dev

The six local gates passed after the browser QA and admin repair-search fixes. Desktop WebKit passed 71 tests and emulated iPhone 13 passed all three release scenarios. Native macOS Safari rendered all 22 public QA routes, and the visual review covered 75 captures. Native iPhone verification and hosted CI require owner action. See FINAL_REPORT.md and BLOCKERS.md.

Staging serves 4910869. Both staging backups passed an isolated restore of all 95 tables. The deployed go-live check recorded 17 passes and 15 failures. All three staff panels enforce staging authentication. See FINAL_REPORT.md for the checks and BLOCKERS.md for owner inputs.

Coverage verification passed all six gates on dev. PCOV measured 86.86% (11,650/13,412 executable lines). See FINAL_REPORT.md for gate counts and staging status.

AI/support/CRM phases 0–9 are complete. Order, payment and return transitions now run through services. The staff desk supports partial refunds, late capture review, inspected returns and credit notes. Dev pushes trigger a CI workflow with Composer and npm audits. Both audits passed locally. GitHub billing currently prevents hosted jobs from starting. Private buyback identity handling, partner invitations, moderated purchase reviews and signed inbound support are implemented.

Use FINAL_REPORT.md for gate measurements, staging revision and remaining release checks. Use BLOCKERS.md for business inputs and operational constraints. Imported preview stock and warranty terms require confirmation before sale.

## History

### 2026-12-01 · Baseline
Filled seven AI Kit documents and adapted scanning and navigation to DeviceCare. The six reported matches were model slugs in URL paths. See [decisions](DECISIONS.md) and [test evidence](TESTING.md). Production and native Safari were outside this baseline check.

Baseline verification passed on the local development machine. The full PHP suite passed 460 tests with 2,067 assertions. The AI documentation check passed without warnings, all seven documents' local links resolved, and a changed catalog URL with a synthetic token was rejected.

### 2026-12-02 · AI support and CRM

Phases 0–2 passed their gates on dev through 064fc4a. Phase 3 is in local verification. Staging still has the previously recorded catalog release. See [the phase log](../PROGRESS.md) for individual checks.

Phase 3 completed locally on dev. The on-demand support chat, verification, feedback and private transcripts passed full PHP and browser verification. Homepage and catalog listing Lighthouse performance medians both reached 98. The last staging release remains ec8325e.

Phase 4 passed all six gates. 524 passed (2296 assertions). Desktop/mobile E2E passes 69/67. Lighthouse performance medians 96/94/96/93/98.

Phase 5 passed all six gates. 531 passed (2332 assertions). Desktop/mobile E2E passes 69/67. Lighthouse performance medians 98/100/99/100/100.

Phase 6 passed all six gates locally on dev. Pest passed 535 tests with 2367 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 98, laptop-listing 99, product-detail 97, repair-booking 99, scrap-rates 100. Gate logs: storage/logs/phase6/20261203-064936.

Phase 7 passed all six gates locally on dev. Pest passed 538 tests with 2384 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 99, scrap-rates 98. Gate logs: storage/logs/phase7/20261203-185135.

Phase 8 passed all six gates locally on dev. Pest passed 541 tests with 2405 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 100, scrap-rates 100. Gate logs: storage/logs/phase8/20261203-192319.

Phase 9 passed all six gates locally on dev. Pest passed 543 tests with 2529 assertions. Desktop E2E passed 69 and mobile passed 67. Lighthouse performance medians were home 100, laptop-listing 100, product-detail 100, repair-booking 99, scrap-rates 100. Gate logs: storage/logs/phase9/20261203-194744.

Phases 5–9 are committed and staging runs 46a99c8. Verified database backup, migrations, CRM backfill, support widget, authenticated tickets and Customer 360. See FINAL_REPORT.md for measured results.

### 4 December launch hardening

Phase A is under local verification. The focused checkout, staff-form and returns run passed 23 tests with 94 assertions. The existing staging release predates these changes. Release decisions depend on the six full gates, dependency remediation and staging verification.

Phase A passed all six gates. The full logs and Lighthouse summary are in storage/logs/phaseA/20261204-175348. The next phase upgrades locked dependencies and adds CI audits on dev.
Phase B passed Pest, Pint, PHPStan, build, desktop/mobile E2E and Lighthouse. Locked Composer dependencies and npm audited clean. CI now runs both audits on dev pushes.
Phase C passed all six gates. Private buyback IDs, signed partner invitations, moderated reviews and authenticated Mailgun and Twilio support intake are included. Live inbound service requires provider credentials and provider-side webhook setup.

Phase D passed all six gates. Clover line coverage was 80.70% (10,824/13,412 executable lines).

Launch hardening deployed to staging at d278190. A fresh database backup passed compression, table and checksum checks. The new staging workflow, heartbeat, scheduled worker, nightly archive and sitemap passed verification. See FINAL_REPORT.md.
