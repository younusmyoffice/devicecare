# Third-party materials

This inventory records provenance and open questions. It grants no rights.

| Material | Source and action |
| --- | --- |
| Framework, panels, components | Laravel, Filament and Livewire use MIT. See installed package notices and [lock](composer.lock). Preserve bundled notices under public/js, public/css and public/vendor/livewire. |
| Icons | public/vendor/blade-heroicons contains [Heroicons](https://github.com/tailwindlabs/heroicons) (MIT) distributed via Blade Heroicons. Retain upstream and wrapper notices. |
| Type | public/fonts includes Inter and Filament Inter subsets. Compare binaries and preserve the [Inter OFL](https://github.com/rsms/inter/blob/master/LICENSE.txt) before redistribution. |
| Assets | Review public/images, icons, logos and screenshots with the owner. No trademark permission is implied. Demo screenshots depict local seed data. |
| Catalog | [Source list](docs/business-content/README.md) includes Cashify and Kabadiwalla references. Prices, product copy and remote photos need separate permission or replacement. Do not bundle imported storage, identity documents or real order data. |
| Examples | Review seeder fixtures, policy drafts, workbooks and commercial contact details before a public package. Reference data is not confirmed inventory. |

For each release compare `composer licenses --format=json` and `npm ls --all` with both lockfiles. Inspect transitive licenses, vendor notices, font attribution and the actual archive. Include any required license texts. The [owner decision](docs/maintenance/license-proposal.md) is pending.
