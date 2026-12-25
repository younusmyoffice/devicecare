# Proposed 0.1.0-rc.1

Unpublished candidate scope for evaluation. Existing repair, resale, buyback, collection and support modules are described in the [feature map](docs/FEATURES.md). See [changes](CHANGELOG.md) for the weekend booking correction, safer seed behavior, dependency patch and local setup.

Use [installation](docs/getting-started/installation.md) with PHP 8.3 and locked dependencies. Existing installs should follow [upgrades](docs/deployment/upgrades.md). No new migration relative to 962f04b. Older bases must inspect `migrate:status` and the full migration range. Keep existing data and keys. Do not reseed. Browser runners now need E2E_DISPOSABLE and a dedicated server.

Known constraints include operator-specific branding and backup checks, partial translation, pending licensing and no verified stable support policy. Confirm private disclosure, package rights, live provider readiness and device tests before approval. No release has been published by this work.

The proposed v0.1.0-rc.1 switches the optional source import to fictional products and rates. Never import these examples into an operator installation. [Asset clearance](docs/maintenance/ASSETS.md) includes earlier releases and automatic source archives. Proposed downloads are reviewed source and a SHA-256 manifest only. No operator bundles, catalog photos, uploads, private reports or environment files are proposed.
