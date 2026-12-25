# First issue drafts

These are unpublished suggestions. Confirm each against the current branch before opening an issue.

## Explain the first unavailable date

The wizard skips Sunday but gives limited context for the choice. In app/Livewire/Repair/BookingWizard.php and resources/views/livewire/repair/booking-wizard.blade.php show a short translated hint when the first suggested day is Monday because Sunday is closed. Acceptance requires correct Saturday and ordinary weekday behavior with no extra tab stops. Extend CommunityDemoTest and check Hindi at 390 px. Labels: enhancement, accessibility. Difficulty: small.

## Translate remaining staff navigation landmarks

The CRM customer records navigation in resources/views/filament/admin/crm/customer.blade.php has a literal English name. Use a translation key and add lang/hi.json coverage. Expect a localized accessible name without changing permissions. Verify English fallback and Hindi rendering in a staff test. Labels: translation, good first issue. Difficulty: small.

## Check demo documentation against routes

A renamed panel can leave the demo guide stale. Compare docs/getting-started/demo.md with tests/Feature/PanelAccessTest.php and scripts/demo-gallery.mjs. Add an automated smoke for each advertised login URL and a negative route check. Accept only when an invalid documented path causes a clear failure. Labels: testing, documentation. Difficulty: small.

## Clarify intake versus sellable stock

New operators may confuse inventory and product units. Expand docs/user-guides/administrator.md using app/Services/InventoryService.php. Walk a synthetic device from acquisition through listing and reservation. Verify quantities against tests/Feature/LifecycleTest.php and validate all links. Labels: documentation, help wanted. Difficulty: small.

## Separate operator deployment settings from public code

The local deploy helper and verification script still reference a particular hosting account. Move host and database identifiers into a private operator configuration while retaining environment isolation. Missing settings must stop before any network access. Add offline tests for missing values, cross-environment mismatches and correct selection. Never post actual account values or run a deployment to demonstrate this issue.
