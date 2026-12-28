# DeviceCare

[![Original code, documentation and fixtures licensed under MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Self-hosted Laravel software for independent computer repair shops. Track a device from booking and written quotation through technician handover, invoicing and warranty. Refurbishment, buyback and recycling are optional.

[![CI](https://github.com/younusmyoffice/devicecare/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/younusmyoffice/devicecare/actions/workflows/ci.yml)
[![Open issues](https://img.shields.io/github/issues/younusmyoffice/devicecare)](https://github.com/younusmyoffice/devicecare/issues)
[![PHP requirement](https://img.shields.io/github/composer/php-v/younusmyoffice/devicecare/main)](composer.json)

**Candidate v0.1.0-rc.1** is for evaluation with fictional records. Keep local installations on loopback. See [release notes](RELEASE_NOTES.md) for limitations.

## Why DeviceCare exists

A repair shop needs to connect the customer's original estimate to a technician's diagnosis, an approved quote and a documented handover. A refurbisher needs to know where each unit came from and how much it cost to prepare for resale. DeviceCare puts these records in one Laravel application. The goal is to extend device life and make reuse and responsible collection easier to manage. Environmental outcomes have not been measured.

Independent workshops, refurbishers, buyback operators and collection teams can [evaluate these workflows](docs/community/USE_CASES.md). The existing mydeviceservice installation uses a narrower Bengaluru computer repair configuration. It does not offer every module below.

## Features and boundaries

| Area | Implemented | Availability |
| --- | --- | --- |
| Repair | Slot and PIN checks, optional doorstep service, dispatch, diagnosis, quotes, handover, warranty and AMC visits | Service modes and categories are configurable |
| Refurbishment | Unit intake, parts, costs, inventory aging, refurbished laptops, cart, orders, returns and GST invoices | Shop flag, seller-provided stock and tax settings |
| Buyback | Condition-based estimates, inspection, final offer, payout and inventory intake | Optional, manual payouts by default |
| E-waste | Rate estimates, pickups, weighing, processing and certificates | Optional, operator must verify disposal arrangements |
| Operations | Role-scoped staff panels, customer support, cohort and gross profit reporting | Requires appropriate permissions and cost data |
| Web and API | English and Hindi public UI, installable PWA, Sanctum REST endpoints | API off by default. Some staff and document text is English |
| Integrations | Razorpay and Cashfree adapters, shipping and notification drivers | External accounts required for real use. Local demo simulates payments |
| Experimental | Optional AI-assisted support | Disabled in the demo. No provider key needed |

See the [implementation map](docs/FEATURES.md), [business workflows](docs/architecture/business-workflows.md) and [planned work](ROADMAP.md).

## Screenshots

Synthetic local records. The seed catalog deliberately includes products without photos.

![Repair booking with category selection and booking steps](docs/images/screenshots/booking.jpg)

| Staff overview | Collection estimate |
| --- | --- |
| ![Administrator metrics and operations menu](docs/images/screenshots/admin.jpg) | ![Household pickup form with weight inputs](docs/images/screenshots/pickup.jpg) |

[All twelve views, including mobile](docs/images/README.md)

## Quick start

Use Docker Compose v2 or later. The default branch is main. Start with the source checkout below. Avoid the historical staging release because it predates the community setup and includes restricted catalog material.

```sh
git clone https://github.com/younusmyoffice/devicecare.git
cd devicecare
docker compose up -d --build
# Once, only with an empty local demo database
docker compose run --rm --no-deps web db:seed --no-interaction
```

Open [the demo](http://127.0.0.1:18080/), then [book a repair](http://127.0.0.1:18080/repair/book). Read [demo access](docs/getting-started/demo.md) before using the staff panels. Stop with `docker compose down`. Volumes persist.

[Native installation](docs/getting-started/installation.md) · [Docker](docs/deployment/docker.md) · [Environment](docs/getting-started/configuration.md) · [Troubleshooting](docs/getting-started/troubleshooting.md)

## Architecture and stack

PHP 8.3, Laravel 12, Livewire 3, Filament 4, MySQL or MariaDB, Vite, Tailwind CSS and a database-backed queue. Monetary amounts are integer paise.

```mermaid
flowchart LR
    Browser[Browser or installed PWA] --> Web[Blade and Livewire]
    Staff --> Panels[Filament panels]
    Client[Optional API client] --> API[Sanctum API]
    Web --> Services[Laravel services]
    Panels --> Services
    API --> Services
    Services --> SQL[(MySQL or MariaDB)]
    Services --> Storage[Public and private disks]
    Services --> Queue[Queued jobs]
    Scheduler --> Queue
    Queue --> Drivers[Configured providers]
```

[Components and database](docs/architecture/overview.md) · [API authentication and examples](docs/api/introduction.md) · [Deployment and backups](docs/deployment/production.md)

## Testing and contributing

Use a disposable database. Pest refreshes tables and Playwright recreates two schemas. Read the [test setup](docs/development/testing.md) first.

```sh
npm ci && npm run build
./bin/php vendor/bin/pest
./bin/php vendor/bin/pint --test
./bin/php vendor/bin/phpstan analyse --memory-limit=1G
make docs
```

Start with [contributing](CONTRIBUTING.md), [accessibility](docs/development/accessibility.md) or [localization](docs/development/localization.md). Read the [security policy](SECURITY.md) before reporting security issues. For routine help see [support](SUPPORT.md).

## Project information

[Documentation](docs/README.md) · [Maintainers](MAINTAINERS.md) · [Governance](GOVERNANCE.md) · [Changelog](CHANGELOG.md) · [Release notes](RELEASE_NOTES.md)

## License and acknowledgements

Copyright (c) 2026 mydeviceservice. The [MIT license](LICENSE) covers original application code, documentation and fixtures. It grants no trademark rights or permission to reuse logos, commercial photographs or restricted catalogs. Read the [scope](docs/maintenance/license-proposal.md) and [third-party notices](THIRD_PARTY_NOTICES.md).

Thanks to the Laravel, Livewire, Filament, Tailwind, Heroicons, Inter, Pest and Playwright communities.
