---
name: checkpoint
description: Record progress at the end of a stage, or on a pause, blocker or handoff — updates STATUS, FEATURES, specs, DECISIONS and gotchas with what changed and how it was verified. Use whenever a stage ends or the human says "checkpoint".
---

# Checkpoint

1. Collect facts: `git status`, `git diff --stat`, commits since the last checkpoint, and the commands and tests run in this session with their results. If unsure of a result, re-run it — never invent one.
2. `docs/STATUS.md`
   - Header: date, branch @ commit, person or tool + model.
   - **Current**: milestone, next action (one concrete step), blockers, uncommitted work, in-flight table.
   - New history entry at the top: Did / Checked (command → result, environment) / Not checked / Next.
   - Keep 10 history entries at most: move older ones to `docs/history/YYYY-MM.md` (newest first). Keep Current under 60 lines.
3. `docs/FEATURES.md`: update the rows you touched (state, paths, tests, last verified). **Verified** only with a passing check and its environment.
4. `docs/specs/<feature>.md`: fill in "Implementation notes" for what was built.
5. `docs/DECISIONS.md`: add an entry for every choice made between options in this stage.
6. `AGENTS.md` → Gotchas: add any environment fact discovered, with the date. Update Commands if they changed.
7. One home per fact: link instead of copying.
8. Run `bash scripts/check-ai-docs.sh` and fix any failure.
9. Report in 10 lines or fewer which docs changed and the next action.
