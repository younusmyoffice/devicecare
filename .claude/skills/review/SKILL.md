---
name: review
description: Strictly review a diff, branch or pull request in a fresh context — bugs, missing cases, security, weak tests, scope creep, outdated docs. Use before merging or when asked to review code.
---

# Review

A review must not run in the same context that wrote the code — the author is the worst reviewer of its own work.

- **Claude Code:** delegate to the `reviewer` agent (`.claude/agents/reviewer.md`). Tell it the base branch and the spec or feature ID, if there is one. Report its findings unchanged and ask the human which to fix.
- **Other tools:** start a new session and follow `.claude/agents/reviewer.md` there.

After the human decides: fix the accepted findings (normal rules apply), re-run the checks, then run the `checkpoint` skill.
