Before each development stage and at handoff, update PROGRESS.md with changes, verification, blockers and next actions. Track constraints in BLOCKERS.md.

mydeviceservice runs on Laravel 12, Filament 4 and Livewire 3. Start with docs/STATUS.md for the current baseline and docs/FEATURES.md for feature entry points.
Public routes live in routes/web.php, business rules in app/Services and staff panels in app/Filament. GrowthAnalytics and its feature test show how to keep calculations outside the panel.
Use ./bin/php for local PHP commands on this Mac. Run ./bin/php vendor/bin/pest against the isolated test database and npm run build for frontend assets. Run bash scripts/check-ai-docs.sh after changing project docs.
Consult docs/HOSTINGER-STAGING.md before deploying. Imported source listings have unconfirmed stock and warranties.
