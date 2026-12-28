# Release procedure

Use pre-1.0 while integrations and deployment contracts are still changing. Proposed tag v0.1.0-rc.1 denotes a first evaluation build. Never retag staging history. Record compatibility changes, patches and breaking changes explicitly.

1. Identify an approved SHA on the reviewed branch. Verify ownership, notices, changelog, outstanding advisories and operator migration plan.
2. Run [checks](../development/testing.md) from a clean checkout. Inspect the candidate in isolation with fake providers. Check backup restoration before any upgrade.
3. Produce a review-only source archive using `git archive --format=tar.gz -o ../devicecare-review.tar.gz HEAD`. Inspect `tar tzf` and SHA-256. Exclude unlicensed data and operational material in an approved export manifest before public distribution. Never upload the entire working tree.
4. With owner approval, tag the tested SHA and draft a GitHub prerelease with checksums, changes, known limitations and upgrade steps. Have another reviewer verify the download before publishing. Keep a rollback artifact. No automatic publication.

Run `make check-source` on the exact commit before adding an archive prefix. This checks the source tree exported from Git, including negative tests for unexpected data. Compare every attachment to the reviewed file list. Do not use the operator deployment bundle as a source release.
