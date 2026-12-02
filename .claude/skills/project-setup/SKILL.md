---
name: project-setup
description: Fill in or refresh this project's AI docs (AGENTS.md and docs/BRIEF, STATUS, FEATURES, ARCHITECTURE, TESTING, ENVIRONMENTS, DECISIONS) and adapt the kit's scripts to the stack. For an existing project it reads the code; for a new, empty project it interviews the human first. Use the first time in a project, after big changes, or when the docs look stale.
---

# Project setup / refresh

Goal: every `<placeholder>` in the AI docs is replaced by a fact, or marked **Unknown — check by …**. Change docs and the kit's scripts only; don't write application code.

## 1. Safety first
- Run `git status` and note the branch. List uncommitted files in STATUS.md → "Uncommitted work"; don't touch them.
- If a doc existed before the kit was installed, merge: keep its facts, add the kit's missing sections, never delete content without saying so.
- Make sure `CLAUDE.md` contains the line `@AGENTS.md` and `GEMINI.md` contains `@./AGENTS.md`. Ask before deleting adapter files for tools the team doesn't use.

## 2A. New project (no application code yet)
Interview the human — at most 10 questions, asked in groups — then record the answers:
1. `docs/BRIEF.md`: users and their problem, scope in and out, constraints (budget, deadline, hosting, compliance), what success means.
2. **Stack:** propose one or two options that fit the constraints — popular, typed, convention-based, supported by the target hosting — with trade-offs. Record the human's choice and the reasons in `docs/DECISIONS.md`.
3. `docs/ARCHITECTURE.md` (planned), `docs/FEATURES.md` (rows as **Planned**), `docs/ENVIRONMENTS.md` (target hosting), `docs/TESTING.md` (planned approach).
4. `docs/STATUS.md`, milestone 1: a walking skeleton — the smallest end-to-end slice, deployed to the real hosting.
5. `AGENTS.md`: the stack, plus planned commands marked "planned" until the skeleton exists.
Don't write application code until the human approves the brief and the stack. Then continue at section 4.

## 2B. Existing project — discover, cheapest sources first
1. Manifests and lockfile names (package.json, composer.json, pyproject.toml, go.mod, Gemfile, pom.xml, Dockerfile…), CI workflows, README, existing docs.
2. Run `bash scripts/gen-context.sh` (it detects common stacks) and read `docs/generated/` — folders, the project's own commands, routes, schema.
3. Entry points: routes, controllers, CLI commands, jobs, cron, queue workers. Tests: folders, runner, CI jobs.
4. Existing docs: mark each as current, stale or superseded; list the result in STATUS.md.
- Don't read dependency folders, build output, media, data dumps or lockfile contents.
- Monorepo or several apps? Add a short `AGENTS.md` in each app folder with only that app's commands and map; keep the root one as the index.

## 3. Existing project — fill in, in this order
1. `AGENTS.md`: description, stack and versions, commands (only commands found in scripts or CI; run the safe ones such as tests and lint to confirm), map, a good example file to copy, gotchas. Under 150 lines.
2. `docs/BRIEF.md`: inferred from the README, UI and code; mark guesses "inferred — confirm".
3. `docs/ARCHITECTURE.md`
4. `docs/FEATURES.md`: one row per user-visible feature with entry-point paths and tests. **Implemented** if the code exists; **Verified** only if you ran a check now; otherwise **Unknown**.
5. `docs/TESTING.md`: run the full suite once if it's safe (no external side effects); record counts and duration in "Last full run".
6. `docs/ENVIRONMENTS.md`: from CI, deploy scripts and config. Variable names only — never secret values.
7. `docs/DECISIONS.md`: choices a newcomer would question, each with status "inferred — confirm with the team".
8. `docs/STATUS.md`: baseline. If the current milestone isn't clear, ask the human.
Remove each `<!-- guidance -->` comment once its section is filled, including the "Filled in by the project-setup skill" note in AGENTS.md.

## 4. Adapt the kit to the stack
- `scripts/hooks/after-edit.sh`: keep the checks for this stack's languages; add a fast per-file check if the stack has one (under ~2 seconds).
- `scripts/hooks/protect-files.sh`: add this stack's lockfiles or secret files if they're missing.
- `scripts/gen-context.sh`: add a schema or route command if detection didn't cover this stack.
- CI: if the project has CI, add the step `bash scripts/check-ai-docs.sh`. If it has none, propose the kit's CI template (`install.sh --with ci`), filled in with the real commands.

## 5. Rules
- Every fact comes from code, config, command output or the human — cite the source. Otherwise write **Unknown — check by …**.
- No secrets in any doc.
- Don't fix bugs now: list them in STATUS.md → "Known defects and risks".

## 6. Finish
- Run `bash scripts/check-ai-docs.sh` and fix every failure.
- Write the first checkpoint (`checkpoint` skill) named "Baseline".
- Report in under 15 lines: files filled, the top 10 Unknowns, checks run with results, a suggested first milestone, and optional skills worth installing for this project.
