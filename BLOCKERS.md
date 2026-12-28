# DeviceCare release constraints

## Community distribution

The owner authorized MIT for original code, documentation and fixtures. Private vulnerability reporting, Issues, Discussions and Dependabot alerts are enabled. Safe CI remains enabled. The [distribution inventory](docs/maintenance/ASSETS.md) covers exclusions. Any withdrawal of old release assets requires exact owner confirmation. Earlier refs and clones retain the original records.

## Release operator work

The first integration PRs into dev and main have merged. The default is main. Verify new changes and external deployment triggers before any subsequent push. The legacy application ZIP still needs a rights decision. Require a separate release decision for the tagged commit. See [publication steps](docs/maintenance/github.md).

Use synthetic data for evaluation. Keep payments simulated and all external delivery disabled. Provision private policy text, contacts, approved inventory, provider configuration, independent backups and other operational inputs outside Git. No staging or production action is included in the community release.

## Follow-up checks

The independent demo changes passed local checks. Require successful hosted CI on both integration PRs. Keep the published prerelease at its original commit. Verify a second operator's setup, restore and upgrade path before recommending a stable release. Treat synthetic data and the maintainer's installation separately from external usage.
