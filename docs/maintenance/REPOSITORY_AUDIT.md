# DeviceCare repository audit

Historical snapshot only. For current decisions see [repository administration](github.md) and [distribution inventory](ASSETS.md).

Baseline 962f04b, read-only GitHub CLI inspection. The account owns a public repository. Unprotected branches are codex/staging-catalog-preview (default at ec8325e), main and dev. One staging tag and corresponding prerelease exist, no stable release. Issues enabled, discussions and private reporting off. Zero stars, forks and issue/PR records returned. No third-party adoption established. Two Git author identities across 164 commits, one machine-local address predominates. GitHub returned no linked author for the baseline. Do not equate identities with contributors.

## Findings in priority order

1. Distribution is blocked. Composer identifies a Laravel skeleton under MIT. No root license or GitHub license detected. Audit original contributions, vendored files, fonts, reference listings, identity and business records with the owner before granting rights. See [notices](../../THIRD_PARTY_NOTICES.md).
2. Minimize exposure. No tracked runtime .env, private keys or SQL dumps identified by file inventory and common token pattern checks. These checks cannot clear all history. Operator guides, environment examples, deploy scripts and historical prompts include hosting identifiers and business data. Review them and logs privately, remove sensitive material at source and rotate any exposed credential. Keep the host-specific scripts out of demo onboarding.
3. Laravel and Livewire handle web requests. Sanctum API is gated. Filament separates three panels. Inspect policies, role seeds, service state transitions and callback authentication together. The 55 migrations at baseline require MySQL-compatible behavior. The default seeder restricted demo accounts only in production and could insert sample data elsewhere. Limit demo writes to local and testing.
4. The original CI runs MySQL, Pest, Pint, PHPStan, audits and Vite. It lacks browser checks and uses mutable action tags. Local E2E reset used an implicit MySQL socket while the server used TCP. Isolate both and require explicit disposable database selection. Never run release scripts in PR jobs.
5. Historical operator README, prompts, generated indexes and browser captures lack a contributor path and curated gallery. Preserve operational references and archive standalone instructions. Keep AGENTS and progress files in place for tooling. Publish reproducible evidence, identify limitations, then review default branch with owner.

## Follow-up on the local branch

The [verification record](project-status.md) covers fixes, tests and installation. The release has a PHP 8.3 minimum because the locked dependency graph requires it. OpenSpout 4.33.1 resolved the earlier audit finding without a Filament upgrade. The new seeding guard delegates non-demo installs to ProductionSeeder. Basic Auth fails closed on incomplete staging credentials. Local browser fixtures now share a guarded loopback connection.

Read-only settings inspection found unset homepage and topics, disabled Dependabot security updates, secret scanning and push protection. No Git user name or email was explicitly configured in this environment. The sampled GitHub commit 52231ad had no linked author. See [owner settings](github.md) and [attribution](../../MAINTAINERS.md). A targeted history scan found no common private-key headers, selected provider token patterns or full application key assignments. It is not a comprehensive privacy or ownership review.

## Publication follow-up

The initial snapshot above is historical. The owner subsequently authorized [MIT](../../LICENSE) for original code, documentation and fixtures and confirmed the primary maintainer. Private reporting, Discussions and Dependabot alerts were enabled and verified, alongside existing Issues and Actions. The local candidate replaces the catalog and excludes operator inputs and approval files. See [asset review](ASSETS.md) and [current settings](github.md). Earlier public objects remain accessible.
