# Architecture

mydeviceservice is one Laravel 12 application serving public Blade pages, Livewire interactions, Filament 4 staff panels and a gated Sanctum API. PHP requirements are in [composer.json](../composer.json). Vite 7 builds the JavaScript and Tailwind 4 assets listed in [package.json](../package.json).

| Flow | Entry and data path |
|---|---|
| Shop checkout | ShopController calls cart and order services. OrderService reserves stock and records order/payment state in MySQL. Payment webhooks reconcile provider events. |
| Repair booking | The repair wizard uses serviceability and booking capacity checks. RepairService manages the job and technicians update its status in their panel. |
| Source catalog | ImportSourceCatalog reads the checked-in reference JSON into product drafts. PublishSourcePreview exposes eligible records in staging. Photos live on the public storage disk. |
| Management reports | The Reports page calls GrowthAnalytics for first-paid-order cohorts, inventory age and recorded inventory gross profit. |

[Routes](generated/routes.txt) identify the entry points. [Services](../app/Services) contain domain rules, [migrations](generated/migrations.txt) define persistent data and [policies](../app/Policies) enforce access alongside panel permissions. Prices are stored in integer paise. Keep provider credentials in environment configuration. Scheduled maintenance and queued work are defined in [routes/console.php](../routes/console.php). See [environments](ENVIRONMENTS.md) for asset delivery, backups and worker operation.

### Interfaces and background work

Payment adapters live in [Services/Payments](../app/Services/Payments), payout adapters in [Services/Payouts](../app/Services/Payouts) and shipping adapters in [Services/Shipping](../app/Services/Shipping). The API is enabled per environment and protected routes require tokens. Customer ownership checks and the Filament permission matrix apply separately to account and staff actions.

The scheduler records a heartbeat every minute, polls payouts every ten minutes and expires pending orders every fifteen minutes. Daily tasks cover maintenance visits, expiry reminders, database backups and sitemap generation. Exact times and overlap guards live in [the schedule](../routes/console.php).
