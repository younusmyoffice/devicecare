---
name: resume
description: Start or resume work in this project — load the current status, compare it with git, and confirm the next action before changing anything. Use at the start of a session or after switching tools or machines.
---

# Resume

1. Read `docs/STATUS.md` → **Current** only, and the Rules in `AGENTS.md`.
2. Run `git status`, `git branch --show-current` and `git log --oneline -10`.
3. Compare with STATUS: commits since the last checkpoint? Uncommitted work it doesn't mention? A "next action" that is already done?
4. If STATUS and git disagree, say so and propose the correction. Don't silently rewrite the docs.
5. Reply in 8 lines or fewer: branch and state, date of the last checkpoint, next action, blockers, anything inconsistent.
6. Wait for the human to confirm before editing code.
