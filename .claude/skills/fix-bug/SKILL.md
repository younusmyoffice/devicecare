---
name: fix-bug
description: Fix a defect with evidence — reproduce it, test hypotheses, make a minimal fix with a regression test, and verify. Use when something is broken, failing or behaving unexpectedly.
---

# Fix a bug

1. **Restate:** observed vs expected behaviour, steps, environment. Ask for anything missing.
2. **Reproduce first** (test, command or browser) and show the output. If you can't reproduce it, stop and say what you would need.
3. **Hypotheses:** list up to 3, each with a cheap way to test it. Run the tests. Confirm one with evidence (logs, output, `path:line`).
4. **Fix:** write a failing regression test where feasible, then the minimal fix. No unrelated changes; never silence the error.
5. **Verify:** the regression test, the related suite, and the original reproduction steps. Paste the results.
6. **Loop breaker:** after 2 failed fix attempts, stop. Write to `docs/STATUS.md` what was tried, what each attempt showed, and 3 new hypotheses, then recommend continuing in a fresh session.
7. Run the `checkpoint` skill. If the root cause is an environment fact or a design choice, record it in `AGENTS.md` → Gotchas or in `docs/DECISIONS.md`.
