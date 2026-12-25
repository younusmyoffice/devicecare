# Contributing

Start with [the first contribution guide](docs/community/FIRST_CONTRIBUTION.md). Until the owner settles licensing, discuss proposals first and hold code contributions that depend on redistribution rights. Read the [conduct policy](CODE_OF_CONDUCT.md).

## Prepare

1. Look for an existing [issue](https://github.com/younusmyoffice/devicecare/issues). File a synthetic reproduction with expected and actual results, version and environment. For a feature, describe the operator's task and why the current workflow falls short. Never disclose a vulnerability here.
2. Fork on GitHub when distribution rights are clear. Clone `https://github.com/younusmyoffice/devicecare.git`, add your fork as a separate remote and fetch the agreed base. Until the default is changed, confirm the review target with a maintainer. Use `git switch -c fix/slot-date origin/dev` for a focused change. Prefer `docs/`, `test/` or `feat/` for other work.
3. Follow [native setup](docs/getting-started/installation.md) or [Docker evaluation](docs/deployment/docker.md). Use throwaway databases and fake providers. Read [coding standards](docs/development/coding-standards.md).
4. Add a failing regression before the fix. Exercise both allowed and denied cases. Run [the test gates](docs/development/testing.md). Write imperative commits such as `fix: skip closed booking dates` and explain data implications in the body.

## Review

Push the topic branch to your own fork and open a focused PR against the agreed upstream branch. Link the issue and include test output, UI evidence, migration and rollback notes. Reviewers check correctness, scope, privacy, accessibility and backward compatibility. Address comments with incremental commits. Review timing depends on availability.

For documentation, run the steps in a fresh checkout and `make docs`. For [translations](docs/development/localization.md), preserve placeholders, include context and ask a fluent reader to review. Strip identifiers from screenshots.
