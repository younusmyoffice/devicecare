---
name: new-feature
description: Build a feature end to end — spec with acceptance scenarios and assumptions, plan, small implementation slices with tests, verification and checkpoint. Use when asked to add, build or extend a feature.
---

# New feature

1. **Spec.** Copy `docs/specs/_TEMPLATE.md` to `docs/specs/<F-id>-<slug>.md` (next free ID in FEATURES.md). Fill in Outcome, Scope, Acceptance scenarios (normal, failure or permission, edge) and Assumptions with their source. Ask up to 5 questions. **Stop for approval.**
2. **Plan.** List the files to change and why, citing an existing pattern to copy (`path:line`); data or migration changes; risks; how you'll verify. **Stop for approval** if it touches more than 3 files or includes a migration.
3. Add or update the feature's row in `docs/FEATURES.md` (state: In progress).
4. **Implement in small slices.** Write tests from the acceptance scenarios, not from the code. After each slice, run lint, types and tests (commands in AGENTS.md) and paste the results.
5. **Verify** using the ladder in `docs/TESTING.md`. For UI, take screenshots at desktop and mobile size.
6. Fill in the spec's "Implementation notes", then run the `checkpoint` skill.
7. **Report:** files changed · verification (commands, results, environment) · not verified · follow-ups.

Rules: no new dependency without approval; no unrelated refactors; after 2 failed attempts at the same problem, switch to the `fix-bug` loop breaker.
