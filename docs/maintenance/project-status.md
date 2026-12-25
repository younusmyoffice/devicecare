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
