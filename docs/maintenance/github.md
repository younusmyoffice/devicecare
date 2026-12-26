# Repository administration

Issues, Discussions, private vulnerability reporting and Dependabot alerts are enabled. GitHub Actions remains enabled for tests. No paid services are authorized. The About text describes electronics repair, refurbished device commerce, buyback and e-waste recycling. Add the open-source topic and description prefix only when the license is visible on the default branch.

## Publication sequence

1. Recheck repository hooks, GitHub Apps, external host polling and workflows on each destination. The only checked-in workflow runs validation on PRs, selected pushes and manual dispatch. It has read-only repository contents permission and no deploy step. Stop if deployment or billing is possible.
2. Verify the reviewed commit, complete local test results, package contents and owner approval. Push only the candidate branch. Open a PR from chore/open-source-readiness into dev. Review all changes between dev and main before a second PR. Do not bypass failed checks.
3. Keep codex/staging-catalog-preview as the default until a reviewed main passes, the owner approves the exact change and no hosting automation can run. Verify license, documentation, issue forms and security reporting after migration.
4. Before tagging, inspect automatic source archives as well as attached files. Keep historical asset decisions separate. Obtain approval for the exact tag and checksum manifest.
5. Close an unmerged PR or revert through a reviewed PR. Confirm that a rollback cannot reinstate private data or unlicensed materials. Restore earlier settings only when safe and approved. Withdraw defective assets separately. Never force-push or reuse a published tag.
