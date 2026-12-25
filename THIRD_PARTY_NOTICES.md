# Third-party materials

This inventory records provenance and open questions. It grants no rights.

| Material | Source and action |
| --- | --- |
| Framework, panels, components | Laravel, Filament and Livewire use MIT. See installed package notices and [lock](composer.lock). Preserve bundled notices under public/js, public/css and public/vendor/livewire. |
| Icons | public/vendor/blade-heroicons contains [Heroicons](https://github.com/tailwindlabs/heroicons) (MIT) distributed via Blade Heroicons. Retain upstream and wrapper notices. |
| Type | public/fonts includes Inter and Filament Inter subsets. Compare binaries and preserve the [Inter OFL](https://github.com/rsms/inter/blob/master/LICENSE.txt) before redistribution. |
| Assets | Review public/images, icons, logos and screenshots with the owner. No trademark permission is implied. Demo screenshots depict local seed data. |
| Catalog | [Synthetic import examples](docs/business-content/README.md) replace third-party records. Historical Git objects and releases still require review. |
| Examples | Review seeder fixtures, policy drafts, workbooks and commercial contact details before a public package. Reference data is not confirmed inventory. |

For each release compare `composer licenses --format=json` and `npm ls --all` with both lockfiles. Inspect transitive licenses, vendor notices, font attribution and the actual archive. Include any required license texts. The [owner decision](docs/maintenance/license-proposal.md) is pending.

## Included notices

- [Heroicons 2.2.0](docs/maintenance/notices/Heroicons.txt) and the [Blade wrapper](docs/maintenance/notices/Blade-Heroicons.txt). The wrapper references Heroicons ^2.2.
- [Livewire](docs/maintenance/notices/Livewire.txt). Preserve additional notices in compiled JS.
- [Inter OFL text](docs/maintenance/notices/Inter.txt) from the Fontsource Inter package. The bundled 13 WOFF2 font names identify Inter and carry “Copyright 2016 The Inter Project Authors”. Keep the embedded metadata. The package notice has a later date. Confirm exact build provenance before redistribution.

These notices do not clear the remaining operator and third-party materials.

See the [asset inventory](docs/maintenance/ASSETS.md) for the historical ZIP review and current publication holds.
