# Project status

The [audit](REPOSITORY_AUDIT.md) records the integration baseline. [Operator status](../STATUS.md) describes one deployment with online payments held. This branch is for evaluation only. The [changelog](../../CHANGELOG.md) covers unshipped changes. Licensing, attribution and adoption evidence remain separate from successful local tests.

## Local evaluation · 26 December 2026

The application and test sources at c0ce271 were evaluated using disposable databases. Later image configuration and documentation were checked separately. These results apply to the local branch only.

| Check | Result |
| --- | --- |
| PHP 8.3.35 with PCOV 1.0.12 | 840 tests and 5,449 assertions passed. 14,202 of 16,217 executable lines covered across 691 application files (87.57%) |
| Chromium | 88 desktop and 88 mobile cases passed, including 58 accessibility cases across both profiles |
| Additional browser checks | Two focused cases per profile across Firefox, WebKit, desktop Chromium and mobile Chromium passed. These overlap the Chromium suite |
| Installation | Clean local clone, locked PHP and Node installs, migration and synthetic seeding passed. Compose retained eight users and twelve products after rebuild. Seven demo routes returned 200 |
| Quality | Composer validation passed with a missing-license warning. Both PHP audits and npm audit returned zero advisories. Vite, Pint, configured PHPStan and 945 PHP syntax checks passed |
| Automation | Local actionlint and six offline deployment tests passed. Hosted CI not run |

### Lighthouse mobile medians

Three local measurements per page using cached configuration and templates. The pre-existing gate exempts the transactional booking page from the SEO threshold because it is intentionally noindex.

| Page | Performance | Accessibility | Best practices | SEO |
| --- | ---: | ---: | ---: | ---: |
| Home | 99 | 100 | 100 | 100 |
| Laptop listing | 100 | 100 | 100 | 100 |
| Product detail | 100 | 100 | 100 | 100 |
| Booking | 99 | 100 | 100 | 66 |
| Scrap rates | 100 | 100 | 100 | 100 |

The initial booking failure was reproduced on Saturday and fixed without relaxing the Sunday closure. Measurements do not certify accessibility, physical devices, security or provider delivery. Review [remaining decisions](../../BLOCKERS.md#community-distribution) and [release procedure](release-process.md).

## v0.1.0-rc.1 local release verification

These checks describe the candidate, including synthetic workshop inputs. The earlier table is the comparison baseline. The full PHP run completed using PCOV on a disposable database. For browser checks, an initial desktop pass was followed by another full desktop run with the updated assets. The mobile database was reset and seeded independently. No live integrations were exercised.

| Check | Prior baseline | Candidate |
|---|---|---|
| Pest | 840 tests, 5,449 assertions | 843 passed, 5,459 assertions, 1,270.39 seconds |
| PHP coverage | 14,202/16,217 lines (87.57%) | 14,207/16,218 lines across 691 files (87.60%) |
| Chromium | 88 desktop, 88 mobile | 88 desktop, 88 mobile passed. Desktop rerun 25.6 minutes, mobile 23.8 minutes |
| Focused browser checks | 8 | 8 passed in 43.5 seconds across Firefox, WebKit and both Chromium profiles. Overlaps the main suite |
| Static checks and build | Passed | Pint, configured PHPStan, clean npm install, Vite build, Node database guard and six offline deployment tests passed |
| Dependency checks | Missing-license warning | Strict Composer validation passed. Both Composer audits and npm audit reported zero advisories |
| Docker | 7 routes | Clean Compose install, seed and 7 HTTP 200 responses. 8 demo users, 12 example products and zero testimonials or seeded business metrics |

Checks do not establish physical device support, provider delivery or adoption. The candidate was evaluated locally. Hosted CI and public release verification remain separate steps.

### Standalone Lighthouse comparison

Three mobile measurements per page per run. Performance medians follow the page order in the earlier table.

| Page | Earlier baseline | First candidate run | Candidate rerun |
|---|---:|---:|---:|
| Home | 99 | 81 | 99 |
| Laptop listing | 100 | 98 | 99 |
| Product detail | 100 | 100 | 98 |
| Repair booking | 99 | 99 | 97 |
| Scrap rates | 100 | 100 | 100 |

The first run failed the homepage performance floor of 90. The representative trace showed 720 ms total blocking time. All three homepage samples on the unchanged rerun were 99–100. The cause of the variation is unconfirmed. Keep monitoring on subsequent release builds. Both runs measured 100 for accessibility and best practices on every page, with SEO 100 except booking at 66. The pre-existing noindex rule and all thresholds stayed unchanged. The second run passed all configured targets.
