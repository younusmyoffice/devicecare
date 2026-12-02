# AI-Assisted Development Playbook

How to start, run and rescue software projects with AI coding assistants, with fewer hallucinations and lower token and credit spend. It works with any stack and any assistant: Claude Code, Codex, Cursor, Copilot, Gemini CLI and others.

> **This file is for you, not for the AI.** It is long on purpose. Don't attach it to coding sessions. Copy only the templates in Part 15 into each project. An assistant pays for every line it reads, on every turn.

**Contents**

1. [The five rules](#1-the-five-rules)
2. [Why assistants hallucinate and burn credits](#2-why-assistants-hallucinate-and-burn-credits)
3. [Quick start: any project in 30 minutes](#3-quick-start-any-project-in-30-minutes)
4. [Before starting a new project](#4-before-starting-a-new-project)
5. [Joining or rescuing a project midway](#5-joining-or-rescuing-a-project-midway)
6. [The project files: what to create and why](#6-the-project-files-what-to-create-and-why)
7. [Reducing hallucinations](#7-reducing-hallucinations)
8. [Reducing tokens and credits](#8-reducing-tokens-and-credits)
9. [The daily working loop](#9-the-daily-working-loop)
10. [Several people, agents or tools on one project](#10-several-people-agents-or-tools-on-one-project)
11. [Security](#11-security)
12. [If your product itself calls AI models](#12-if-your-product-itself-calls-ai-models)
13. [Anti-patterns](#13-anti-patterns)
14. [Your Project Progress kit: keep, change, add](#14-your-project-progress-kit-keep-change-add)
15. [Templates to copy](#15-templates-to-copy)

---

## 1. The five rules

1. **Files are the memory; chats are disposable.** The assistant forgets everything between sessions, and it loses detail when a long chat is compacted. Anything that must survive goes into files in the repository: status, decisions, gotchas, commands.
2. **No evidence, no "done".** "Done" means a command output, a passing test or a screenshot, from a named environment. Code that exists is *implemented*, not *verified*.
3. **Small context, small steps.** Use one task per session and keep diffs small. Both cost and error rate rise as the conversation grows.
4. **Enforce with tools, not words.** Linters, type checkers, tests, hooks and CI run every time and cost zero tokens. Instructions are suggestions; tools are guarantees.
5. **One home per fact.** Duplicate or stale documents are the most common source of confident wrong answers. Each fact lives in one file, and every other file links to it.

---

## 2. Why assistants hallucinate and burn credits

The assistant knows only two things: what it learned in training, and what is in the current context. It re-sends the whole conversation on every turn. Almost every problem comes from that.

| What goes wrong | Typical cause | Fix |
|---|---|---|
| Invents functions, options, columns, routes | Version mismatch, or no contract in context | Pin versions, check the installed source, generated schema files ([7](#7-reducing-hallucinations)) |
| "Fixes" something that was intentional, or re-argues old choices | The decision was never written down | `DECISIONS.md` ([6](#6-the-project-files-what-to-create-and-why)) |
| Follows an outdated plan | Several overlapping docs, no dates | One home per fact, "verified at" stamps ([6](#6-the-project-files-what-to-create-and-why)) |
| Says it's done, but it's broken | No feedback loop | Definition of done and the verification ladder ([9](#9-the-daily-working-loop)) |
| Goes in circles on a bug | Context full of failed attempts | Stop after two tries, then start a fresh session with the evidence ([7](#7-reducing-hallucinations)) |
| Forgets details halfway through | A long session got compacted | Checkpoints in `STATUS.md` ([9](#9-the-daily-working-loop)) |
| Bills grow fast | Long sessions, large always-loaded files, pasted logs, repeated attachments, the biggest model for everything, rework | [8](#8-reducing-tokens-and-credits) |

---

## 3. Quick start: any project in 30 minutes

The fastest route is the **Project AI Kit** (`project-ai-kit.zip`): run its installer, then the `project-setup` skill, and the agent fills in everything below from your code. By hand:

1. Commit or stash current work. Note what is half-done.
2. Create `AGENTS.md` from [15.1](#151-agentsmd). Fill in the real commands, map, rules and gotchas, in 150 lines or fewer.
3. Create `CLAUDE.md` containing the single line `@AGENTS.md`. For other tools, see [15.2](#152-tool-adapters-and-personal-file).
4. Create `docs/STATUS.md` from [15.3](#153-docsstatusmd). Add the current milestone, the next action and a feature table with honest states; *Unknown* is fine.
5. Create `docs/DECISIONS.md` from [15.4](#154-docsdecisionsmd). Write down the 3–5 choices a newcomer would question.
6. Add guardrails: tool permissions and hooks ([15.7](#157-claudesettingsjson-and-hook-scripts)), and make sure CI runs lint and tests.
7. Set spending limits in every AI tool and API dashboard.

From then on, start every session with "Read docs/STATUS.md, then …". End every stage with a checkpoint.

---

## 4. Before starting a new project

**Decide these yourself, not the AI**

- **A one-page brief:** users, problem, what's in and out of scope, constraints (budget, hosting, compliance, deadline) and how you'll measure success. The AI can draft it, but you edit it and you own it. If the AI writes the spec and then builds it, nobody has checked its assumptions.
- **Definition of done.** [15.1](#151-agentsmd) has a starting version.
- **What the AI may never do,** such as touch production, force-push, delete data, spend money or email users.

**Choose a stack the AI knows well**

- Popular, stable, well-documented frameworks produce far fewer hallucinations than new or niche libraries.
- Pin exact versions with lockfiles, and write those versions in `AGENTS.md`.
- Prefer typed code with strict static analysis: TypeScript strict mode, mypy, PHPStan and similar. A type checker catches invented properties instantly and for free.
- Keep files and functions reasonably small and well named. The AI navigates by names and pays for every line it reads.
- **Mind the model's knowledge cutoff.** A library or major version released after the model was trained is unknown to it, so it fills the gaps with the older API. Give it the official docs and add a gotcha such as "uses X v5 — APIs differ from v4".
- **Prefer frameworks with strong conventions** (Laravel, Rails, Django, Next.js, Spring). The AI knows where things go, and you spend fewer tokens explaining a custom structure.
- **Fast feedback matters:** quick tests and builds make "run it, don't guess" cheap. Slow builds push agents to guess.
- **Explicit code beats magic.** Heavy metaprogramming, custom DSLs and in-house frameworks need extra docs and examples.

**Set up the repository before the first feature**

- **Basics:** git with a branch model (feature branch → pull request → `main`), `.gitignore`, `.env.example` with variable names only, a formatter, a linter, a test runner, and CI that runs them on every pull request.
- **A walking skeleton:** the smallest end-to-end version (one page, one database write), deployed to the real hosting in week one. A hosting quirk found in week one is cheap; found at launch, it is expensive.
- **Environments:** local, staging and production, each with its own database and its own keys. Also a scripted way to get a sanitized copy of production data for local work.
- **Deploy and rollback** scripted and run by CI, not typed by hand.

**Set up the AI side from day one:** `AGENTS.md`, `STATUS.md`, `DECISIONS.md`, permissions and hooks, and budget limits.

---

## 5. Joining or rescuing a project midway

1. **Freeze.** Commit or stash, create a branch, and list any uncommitted work in `STATUS.md`.
2. **Audit read-only first.** Ask for an assessment, not fixes: does it build, run, pass its tests and deploy? What is verified, what is only implemented, what is unknown? Fixing during an audit hides what was broken.
3. **Make it run locally** with realistic data. Write down every manual step needed; these become the commands and gotchas in `AGENTS.md`.
4. **Build a safety net before changing anything:** a few tests that record what the critical flows do today, plus a smoke test in CI. After that, an AI change can't silently break them.
5. **Triage the docs.** List every document and mark each as current, stale or superseded. Merge the useful facts into the file set in [Part 6](#6-the-project-files-what-to-create-and-why), then add a "Superseded by …" line to the old documents or delete them. A stale plan the AI reads is worse than no plan.
6. **Generate references** (schema, routes, structure) with [15.8](#158-scriptsgen-contextsh).
7. **Write the project files:** `AGENTS.md` from what you learned, a baseline `STATUS.md`, and a `DECISIONS.md` entry for every "why is it like this?" you uncovered.
8. **Only now prioritize,** and start the first stage.

---

## 6. The project files: what to create and why

The most valuable, in order: `AGENTS.md` → `STATUS.md` → `DECISIONS.md` → CI and hooks. `SKILL.md` files are useful, but they optimize repeated procedures; they are not the foundation.

### Tier 1 — every project

| File | What it holds | When the AI reads it | Size budget |
|---|---|---|---|
| `AGENTS.md` | Commands, map, rules, definition of done, gotchas | Every session (always loaded) | 150 lines or fewer |
| `CLAUDE.md` / `GEMINI.md` / `.github/copilot-instructions.md` | One-line import of `AGENTS.md`, plus tool-specific extras | Every session | A few lines |
| `docs/STATUS.md` | Current milestone, next action, in-flight work with evidence, recent history | Start of every session | "Current" 60 lines or fewer; latest ~10 history entries |
| `docs/FEATURES.md` | Inventory of every feature: state, where it's implemented, its tests, when last verified | When a task touches a feature | One row per feature |
| `docs/DECISIONS.md` | Dated decisions: context, choice, consequences, when to revisit | When relevant | 3–6 lines per decision |
| `.env.example` | Variable names, no values | When configuring | — |
| CI workflow | Lint, types, tests, build, guards | Runs automatically | — |

### Tier 2 — when the project grows

| File | What it holds | When the AI reads it |
|---|---|---|
| `docs/ARCHITECTURE.md` | Components, data flow, key paths, links to sources of truth (2 pages max) | When designing |
| `docs/TESTING.md` | How to run tests, test suites, test data, manual checks, last full run | When verifying |
| `docs/specs/<feature>.md` | Outcome, scope, acceptance scenarios, assumptions, verification plan | While building that feature |
| `docs/generated/*` | Schema, routes, folder map, produced by a script and never edited | Instead of exploring the code |
| `docs/ENVIRONMENTS.md` (or a section of `AGENTS.md`) | Local, staging and production; deploy and rollback; where each command runs | Operations tasks |
| Folder-level `AGENTS.md` / `CLAUDE.md` (e.g. `frontend/`) | Rules that apply only to that folder | Only when working there |
| `docs/history/YYYY-MM.md` | Archived `STATUS.md` history | Rarely |

### Tier 3 — automation and enforcement

| File | What it does | Cost |
|---|---|---|
| `.claude/settings.json` (or your tool's equivalent) | Permissions (deny secrets and dangerous commands) and hooks | 0 tokens: the tool enforces it |
| `scripts/hooks/*` | Format or lint the edited file, protect files | 0 tokens |
| `.claude/skills/<name>/SKILL.md` | Step-by-step procedures you repeat: release, deploy, add a module, data fix | Only the name and description are always loaded; the steps load when used |
| `.claude/agents/<name>.md` | Focused helpers (reviewer, test writer, explorer) with their own instructions and limited tools | Runs in its own context; only its summary returns |
| `.github/pull_request_template.md` | What changed, how it was verified, risk, rollback | — |
| `.mcp.json` | Only the external tools this project needs | Each server adds tool definitions to context |
| `~/.claude/CLAUDE.md` (personal, outside the repository) | Your preferences for all projects: language level, verbosity, "ask before committing" | Every session; keep to about 30 lines |

### How to write these files

- **Write rules as short, checkable instructions.** "Run `npm test` and paste the last 10 lines before saying done", not "make sure code quality is high".
- **Record gotchas:** facts the AI cannot guess, such as a function your host disables, a library bug, or "this table is shared with another app". Each gotcha you write down saves a debugging round in every future session.
- **Leave out:** tutorials, long history, secrets, wishes nobody enforces, and anything a linter already enforces.
- **Stamp facts that can go stale,** e.g. "Verified 2026-12-01 at commit a1b2c3d."
- **Mark generated files.** They begin with "Generated by …, do not edit."
- **When a document is replaced,** put "Superseded by X" at the top, or delete it.

### Which mechanism for which job

| You want… | Use | Why |
|---|---|---|
| A rule that must never be broken | Hook, permission or CI check | Enforced every time, at zero token cost |
| Facts and conventions needed every session | `AGENTS.md` | Always loaded |
| A multi-step procedure you repeat | Skill | Loaded only when needed |
| A second opinion, or a broad search | Subagent | Keeps the main context clean |
| What's happening now, and what's next | `STATUS.md` | Single source of current truth |
| Why something is the way it is | `DECISIONS.md` | Stops the AI re-arguing or "fixing" intentional choices |
| How one feature must behave | Spec file | Acceptance checks exist before the code does |

**A skill is worth it when** you have explained the same procedure twice, it has fixed steps and commands, and a mistake in it is costly. **It's not worth it** for general knowledge the model already has, for one-off tasks, or for rules a hook can enforce.

---

## 7. Reducing hallucinations

### Give it the truth

- **Contracts as files:** database schema, API spec, types, route list, all generated by a script. The AI copies from them instead of guessing.
- **Exact versions in `AGENTS.md`, plus a rule:** check function signatures in the installed source (`vendor/`, `node_modules/`, site-packages) or in that version's official docs, never from memory. Most invented APIs are real APIs from a different version.
- **Point to an example:** "Do it the same way as `src/orders/OrderController.ts`." An example beats a description, and it uses fewer tokens.
- **Name the environment and the data:** "local, with a production copy from 1 December". Work done against the wrong data looks right and is wrong.

### Make guessing visible

- **Allow "Unknown":** "If you can't verify something, write Unknown and say how to check it." A model that's allowed to say Unknown guesses less.
- **Citations:** every claim about existing code cites `path:line`.
- **An assumptions table in every plan or spec:** the assumption, its source (you said it, or it was inferred), and whether it's confirmed. Review it before building.
- **For big tasks:** "Ask me up to 5 questions before you start."
- **External facts** (prices, limits, API behaviour, package names) need a source link or a live check; otherwise they're labelled *unverified*.

### Close the loop

- **Plan first** for any change that touches more than one file. Approve the plan, then build.
- **Write tests from the spec, not from the code.** For logic, write the failing test first, then the code. Add the rule: "Don't change a test to make it pass unless the test is wrong, and explain why."
- **Run, don't reason.** After each step, run the linter, type checker, tests and the app, and paste the real output.
- **Check UI visually** with a screenshot at desktop and mobile size, in light and dark mode.
- **Use a separate reviewer:** a fresh session or reviewer agent reviews the diff and is asked to *find bugs*, not to approve. Whoever wrote the code, person or AI, is the worst reviewer of it.

### Break loops early

- **After two failed attempts at the same fix, stop.** Have the AI summarise the evidence and list three *different* hypotheses, then start a fresh session with that summary. A context full of wrong attempts keeps producing variations of them.
- **Restart the session when:** the chat was compacted or summarized; you switch to an unrelated task; the AI repeats an idea you already rejected; or it contradicts a file it read earlier.

### Watch for these specific failures

| Failure | What to do |
|---|---|
| **Fake packages:** a suggested library name that doesn't exist (attackers register such names) | Before installing, check it exists, is maintained and is widely used |
| **Silenced errors:** catch-all handlers, error suppression, skipped tests, disabled lint rules added "to make it work" | Ban them in `AGENTS.md` and check reviews for them |
| **Scope creep:** unrelated refactors inside a bug fix | Ask for minimal diffs and reject unrelated changes |
| **Optimistic reports:** "everything works" with no commands shown | Require the report format: changed / verified (how) / not verified |
| **Things text search can't see:** text inside images, strings built at runtime, generated code | Say *how* "done" will be checked, not only *what* done means |

---

## 8. Reducing tokens and credits

**Where the credits go**

1. The conversation is re-sent every turn, so each message in a long session costs more than the last.
2. Always-loaded instructions and tool definitions.
3. File reads, logs, images and attachments.
4. Rework from wrong guesses.
5. Using the most powerful model for everything.

Rough guide: 1 token ≈ 4 characters of English, so 100 lines of Markdown ≈ 1,500 tokens.

### Sessions

- **One task per session.** Start with "Read docs/STATUS.md, then <task>", end with a checkpoint, then clear. Resuming from a 60-line status file costs a few thousand tokens; dragging a two-day chat along costs far more, on every message.
- **Don't chain "continue" across unrelated work.** Do batch small related requests into one message.
- **Keep the start of a session stable:** same instruction files, same tools, same model. Providers cache a repeated beginning and bill it at a fraction of the price. Switching models, toggling tools or rewriting instruction files mid-session throws that cache away.

### Always-loaded content

- **Keep `AGENTS.md` to 150 lines or fewer.** Link to documents instead of pasting them in, move rarely needed procedures into skills, and put folder-specific rules in folder files.
- **Connect only the MCP servers and plugins this project uses.** Each one adds tool definitions to the context.
- **Look at what fills the context,** for example with `/context` in Claude Code.

### Reading

- **Give paths, not contents.** Let the AI search (grep) and read line ranges rather than whole files.
- **Logs:** paste the error and about 20 lines around it, not 2,000 lines.
- **Screenshots:** crop to the relevant area.
- **Attach a large file once per session.** For example, a 31 KB Markdown kit is roughly 8,000 tokens; attached three times in one message, that's about 24,000 tokens before any work starts.
- **Keep heavy folders out of reach:** dependencies, build output, minified files, uploaded media, lockfiles and data dumps.
- **Use generated reference files** (schema, routes, folder map). Each one replaces dozens of exploratory reads.

### Work

- **Plan before coding.** Rework is the biggest hidden cost.
- **Use subagents for broad searches and reviews.** Only their summary enters the main context.
- **Let tools do the checking.** Hooks and CI run formatters, linters and tests for free, and catch errors before the AI spends tokens on them.
- **Ask for compact output:** diffs instead of whole files, no restating the question, tables for status.

### Model choice

| Task | Model | Thinking/effort |
|---|---|---|
| Search, summarise logs, rename, write docs, follow an existing pattern | Small and fast | Low |
| Normal feature work with a clear spec | Standard | Medium |
| Architecture, hard bugs, security review, data migrations | Strongest | High |

A pattern that works well: plan with the strongest model, then carry out the approved plan with a cheaper one. Expensive mistakes justify expensive models; mechanical work doesn't.

### Budget hygiene

- **Hard monthly limits** with alerts at 50% and 80% in every tool and API account.
- **Weekly:** look at usage by project. Find the three most expensive sessions and why; usually it's a long session, large reads or a loop.

---

## 9. The daily working loop

**Session start (2 minutes)**

> Read docs/STATUS.md (the Current section), check the branch and `git status`, then summarise the next action in 3 lines. Don't change anything yet.

This confirms you both have the same understanding, cheaply.

**Write each task in this shape**

```text
Goal: <one user-visible outcome>
Context: <files or folders to look at; an example to copy>
Constraints: <no new dependencies, keep the API stable, budget…>
Done when: <normal case> + <one failure case>, verified by <test / command / screenshot>
Out of scope: <what not to touch>
Report: files changed · commands run with results · what is not verified
```

- *Bad:* "Fix login and make it production ready."
- *Good:* "Goal: users locked out after 5 failed logins can log in again after 15 minutes. Context: `src/auth/`; copy the throttle pattern in `src/api/rateLimit.ts`. Done when: test `auth.lockout` passes and the 6th attempt shows 'Try again in 15 minutes'. Out of scope: password reset."

**Steps:** plan → you approve → implement in small slices → verify after each slice → review with fresh eyes → checkpoint → commit and pull request.

**The verification ladder.** Report the highest rung reached:

1. Builds, lint and types pass
2. Unit tests pass
3. Integration tests pass
4. Ran the app and exercised the path (for UI, a screenshot)
5. Staging, with production-like data
6. Production smoke check after deploy

**Session end (2 minutes):** checkpoint `STATUS.md` (what changed, how it was verified, what wasn't, next action), commit, clear.

**Weekly (15 minutes):**
- Archive old `STATUS.md` history.
- Delete or mark stale docs.
- Regenerate the reference files.
- Add any new gotchas.
- Check the "revisit when" triggers in `DECISIONS.md`.
- Review AI spend.

---

## 10. Several people, agents or tools on one project

- **One writer per area at a time.** Parallel agents work on separate branches or git worktrees, never on the same files.
- **Commit small and often.** The next tool or session treats a large uncommitted tree as the truth, half-finished work included.
- **Share state only through repository files** (`STATUS.md`, `DECISIONS.md`, specs), never "the other chat knows".
- **Use the same `AGENTS.md` for every tool;** each tool's own file just imports it.
- **Give AI-written pull requests the same review and CI as human ones,** and merge only when green.
- **Record which tool and model did each stage** in its `STATUS.md` entry. It helps when results differ.

---

## 11. Security

- **Never paste secrets** (passwords, API keys, tokens, private keys) into a chat or commit them. If it happens, rotate the secret the same day. The AI only ever needs the variable *name*.
- **Least privilege:** by default the AI gets no production credentials or SSH access. Production changes go through CI with an approval step.
- **Deny risky actions in the tool's permissions:** reading secret files, force-pushing, destructive commands. Deny lists are a seatbelt, not a wall; the real protection is not having production secrets on the machine at all.
- **Destructive actions** (delete, migrate, overwrite, email users, take payments) need a dry run, a backup and explicit approval.
- **No real customer data in prompts.** Use sanitized copies.
- **Review AI code for the classics:** missing authorization (users reading each other's data), injection, XSS, unsafe file uploads, secrets written to logs.
- **Keep every AI change in git with a clear message.** That history is your audit trail.

---

## 12. If your product itself calls AI models

**Fewer hallucinations**

- **Ground answers in your own content:** retrieve the most relevant few passages and instruct the model to answer only from them, or say the topic isn't covered.
- **Structured output with schema validation.** Reject invalid output and retry once.
- **Low temperature** for factual tasks.
- **Citations** back to the source passage, plus an "I don't know" path.
- **Human approval** before anything becomes official or published content.
- **An evaluation set:** 20–100 real examples with expected results, run on every prompt or model change. Prompts are code: version them in the repository and review changes.
- **Store 👍/👎 feedback** and review it.

**Lower cost**

- **Route each task to the smallest model** that passes the evaluation set.
- **Cap output tokens, and cap retries.**
- **Cache results that many users share** (summaries, generated quizzes) instead of regenerating them.
- **Put the fixed part of a prompt first** and the variable part last, so provider caching applies.
- **Send only the relevant passages,** not whole documents.
- **Use batch endpoints for non-urgent jobs;** major providers typically charge about half price for them.
- **Set quotas per user and plan, hard spending caps at the provider, and alerts.**
- **Log tokens, model, latency and cost per feature** from day one.

---

## 13. Anti-patterns

| Anti-pattern | Why it hurts | Do instead |
|---|---|---|
| 600-line instruction file | Paid on every turn; the important rules get buried | 150 lines or fewer, plus links and skills |
| `STATUS.md` used as a diary | Grows forever and is read every session | "Current" 60 lines or fewer; archive the history |
| Several overlapping plan or status docs | The AI follows the wrong one | One home per fact; "Superseded by" banners |
| "Fix everything" / "make it production ready" | Huge, shallow and expensive | A scoped list with acceptance checks |
| The AI marks its own work as done | Optimistic claims | Evidence plus a fresh-eyes review |
| One chat for days | Compaction loses facts; every message costs more | One session per task, plus checkpoints |
| Arguing with a loop | The same wrong idea, more tokens | Stop after two tries; fresh session with the evidence |
| Two agents editing the same files | Overwrites and contradictions | Branches or worktrees; one writer per area |
| Trusting docs over code | Docs drift | Code and tests are the truth; stamp docs with dates |
| Skills for everything | Maintenance cost and confusion | Skills only for repeated procedures |
| Weakening checks to get green | Hides real bugs | Fix the cause; ban it in the rules |
| Secrets pasted into chat | Leaks, then forced rotation | Variable names only; a password manager |
| AI acting directly on production | Irreversible mistakes | CI deploys, approvals, backups |

---

## 14. Your Project Progress kit: keep, change, add

**Keep — the strongest ideas in it**

- **Implemented** (code exists) versus **Verified** (a check passed, in a named environment). This one distinction prevents most false "done" claims.
- A checkpoint at the end of every stage, and on every pause or handoff.
- `AGENTS.md` as the single source, with thin adapters for each tool.
- "Mark it Unknown", and "one authoritative home per fact".

**Change**

- **Pick one place for history.** Stage history in `STATUS.md` *and* in `IMPLEMENTATION.md` will drift apart. Use `STATUS.md` with rotation: the latest ~10 entries there, older ones in `docs/history/`.
- **Add size budgets.** Nothing in the kit stops the status log from growing forever, and it's read at the start of every session. A log that grows by hundreds of lines in a few days becomes the biggest token cost in the project.
- **Write the rules as short bullets.** The kit's `AGENTS.md` section is dense paragraphs. Assistants follow short imperative checklists more reliably, and they cost fewer tokens.
- **The skill duplicates the rules.** If `AGENTS.md` carries the checkpoint rule, the skill is optional. Keep it only as an explicit command (e.g. `/project-progress`) for baselines.
- **The all-in-one file is for setup only.** Don't attach it to everyday sessions.

**Add — things the kit doesn't cover**

- **`DECISIONS.md`,** so the AI stops re-arguing or undoing past choices.
- **Commands and gotchas in `AGENTS.md`:** the facts the AI cannot guess.
- **Generated reference files:** fewer exploratory reads, and fewer invented columns and routes.
- **Enforcement:** hooks, permissions and CI guards, which are rules that can't be forgotten.
- **Definition of done and the verification ladder,** with a fixed report format.
- **The loop breaker:** stop after two failed attempts.
- **A security and secrets policy.**
- **Cost controls:** model routing, session hygiene, budgets.
- **Coordination between agents:** branches or worktrees, one writer per area.
- **Date stamps on facts that go stale.**

---

## 15. Templates to copy

Ready-to-install versions of these files — plus `FEATURES.md`, `TESTING.md`, `ENVIRONMENTS.md`, seven core skills, nine optional skills, a reviewer agent, a docs check that enforces the size limits, and an installer — are in the **Project AI Kit** (`project-ai-kit.zip`).

### 15.1 `AGENTS.md`

```markdown
# <Project name>

<One sentence: what it is and who uses it.>
Stack: <language/framework and versions>. Exact versions: <lockfile names>.

## Commands
| Task | Command | Runs where |
|---|---|---|
| Install | `<cmd>` | local |
| Run | `<cmd>` | local |
| Test (all / one) | `<cmd>` / `<cmd> <name>` | local, CI |
| Lint + types | `<cmd>` | local, CI |
| Deploy | CI on merge to `main` — never by hand | CI |

## Map
- `<dir>/` — <what lives there>
- `<dir>/` — <what lives there>
- Generated references (do not edit): `docs/generated/` — refresh with `scripts/gen-context.sh`
- Status: `docs/STATUS.md` · Decisions: `docs/DECISIONS.md` · Architecture: `docs/ARCHITECTURE.md`

## Rules
- Follow the patterns in neighbouring files. Ask before adding a dependency.
- Check signatures in the installed source (`<vendor dir>`) or that version's docs — never from memory.
- Cite `path:line` for claims about existing code. If you can't verify something, write **Unknown** and how to check it.
- Don't edit a test to make it pass unless the test is wrong; say why.
- Never weaken checks to get green (skips, catch-alls, disabled rules).
- Never read or print secrets. Use the variable names in `.env.example`.
- Never run commands against production. Label every command with where it runs.
- Ask before anything destructive or irreversible.

## Definition of done
1. Code plus tests for the normal case and one failure case.
2. `<lint>` and `<test>` pass — paste the last lines of output.
3. Behaviour checked by running the app (UI: screenshots at desktop and mobile size).
4. Checkpoint in `docs/STATUS.md`; a `docs/DECISIONS.md` entry if you chose between options.

Report: files changed · how verified (commands + results, environment) · not verified.

## Workflow
- Start: read `docs/STATUS.md` → Current; check the branch and `git status`.
- Plan before editing more than one file; wait for approval on big changes.
- After 2 failed attempts at the same fix: stop, summarise the evidence, propose new hypotheses.
- End of each stage: checkpoint `docs/STATUS.md`. Keep Current under 60 lines; move old history to `docs/history/`.

## Gotchas (add when discovered; date them)
- <YYYY-MM-DD> <fact the AI can't guess, e.g. "the host disables function X; use Y">
```

### 15.2 Tool adapters and personal file

| Tool | File | Content |
|---|---|---|
| Claude Code | `CLAUDE.md` | `@AGENTS.md`, plus any Claude-only notes below it |
| Gemini CLI | `GEMINI.md` | `@./AGENTS.md` |
| GitHub Copilot | `.github/copilot-instructions.md` | "Follow AGENTS.md at the repository root." |
| Codex, Cursor and most others | — | Read `AGENTS.md` directly |

Personal preferences that apply to every project go in `~/.claude/CLAUDE.md` (or your tool's equivalent), outside the repository:

```markdown
# My preferences
- Explain in simple English. Short answers; tables for comparisons.
- Ask before committing, pushing, deploying or deleting.
- Never ask me to paste secrets — tell me which variable to set.
```

### 15.3 `docs/STATUS.md`

```markdown
# Status
Updated <YYYY-MM-DD> · branch `<branch>` @ `<commit>` · by <person / tool + model>

## Current
**Milestone:** <observable outcome> — exit when <check>.
**Next action:** <one concrete step>.
**Blockers:** <none / list>.

| Item | State | Evidence (where verified) | Next |
|---|---|---|---|
| <feature> | Verified | `<test>` passed, CI run <id>; staging check <date> | — |
| <feature> | Implemented | `<path:line>`; not run yet | add test |
| <feature> | Unknown | not examined | audit |

States: Planned · In progress · Implemented (code exists) · Verified (check passed — name the environment) · Blocked · Unknown

## History (latest 10 — older entries in docs/history/)
### <YYYY-MM-DD> · <stage> · <in progress / done / blocked>
- Did: <what, which files; uncommitted work marked as such>
- Checked: `<command>` → <result> (<environment>)
- Not checked: <what and why>
- Next: <first concrete step>
```

### 15.4 `docs/DECISIONS.md`

```markdown
# Decisions
Newest first. Append only — to change a decision, add a new one that supersedes it.

## D-003 · <YYYY-MM-DD> · Use PostgreSQL full-text search instead of Elasticsearch
- Context: <the problem and the constraints at the time>
- Decision: <what we chose>
- Consequences: <what this makes easier or harder>
- Revisit when: <the trigger, e.g. "search exceeds 1M documents">
```

### 15.5 `docs/specs/<feature>.md`

```markdown
# <Feature>
Status: draft / agreed / shipped · Owner: <name> · Tracking: <issue / STATUS row>

## Outcome
<Who needs what, and why. How success is measured.>

## Scope
In: <…> · Out: <…>

## Acceptance scenarios
| # | Given | When | Then |
|---|---|---|---|
| 1 | <normal case> | <action> | <observable result> |
| 2 | <failure or permission case> | <action> | <observable result> |
| 3 | <edge case> | <action> | <observable result> |

## Assumptions — confirm before building
| Assumption | Source (user said / inferred) | Confirmed? |
|---|---|---|

## Design notes
<Data changes, endpoints or screens, dependencies, risks.>

## Verification plan
<Which tests, which manual checks, in which environment.>
```

### 15.6 Skill example: `.claude/skills/release/SKILL.md`

A skill is a named procedure with a short description; the tool loads the steps only when needed. Claude Code keeps skills in `.claude/skills/<name>/SKILL.md`; other tools use their own folder with the same idea.

```markdown
---
name: release
description: Prepare and verify a release (checks, changelog, version, tag). Use when asked to release, cut a version or ship to production.
---

# Release
1. Confirm the branch is `main`, the tree is clean, and CI is green on HEAD. If not, stop and report.
2. Run `<all-checks command>`. Stop on any failure and report it.
3. Draft CHANGELOG entries from `git log <last-tag>..HEAD --oneline`.
4. Bump the version in `<file>`.
5. Show the diff and the proposed tag. **Wait for approval.**
6. After approval: commit, tag, push the tag. Never force-push.
7. Checkpoint the release in `docs/STATUS.md`.
```

### 15.7 `.claude/settings.json` and hook scripts

This is the Claude Code format; other tools have equivalents. Hooks run your scripts automatically, at zero token cost.

```json
{
  "permissions": {
    "allow": [
      "Bash(git status)",
      "Bash(git diff:*)",
      "Bash(git log:*)",
      "Bash(npm test:*)",
      "Bash(npm run lint:*)"
    ],
    "deny": [
      "Read(./.env)",
      "Read(./.env.local)",
      "Read(./.env.production)",
      "Read(./secrets/**)",
      "Bash(git push --force:*)",
      "Bash(git push -f:*)"
    ]
  },
  "hooks": {
    "PreToolUse": [
      {
        "matcher": "Edit|Write",
        "hooks": [{ "type": "command", "command": "\"$CLAUDE_PROJECT_DIR\"/scripts/hooks/protect-files.sh" }]
      }
    ],
    "PostToolUse": [
      {
        "matcher": "Edit|Write",
        "hooks": [{ "type": "command", "command": "\"$CLAUDE_PROJECT_DIR\"/scripts/hooks/after-edit.sh" }]
      }
    ]
  }
}
```

`scripts/hooks/protect-files.sh` blocks edits to protected files. Exit code 2 blocks the edit and tells the AI why. It needs `jq`.

```bash
#!/usr/bin/env bash
path=$(jq -r '.tool_input.file_path // empty')
case "$path" in
  *.env.example) exit 0 ;;
  *.env|*.env.*|*/secrets/*|*package-lock.json|*composer.lock|*yarn.lock)
    echo "Protected file: $path. Ask the human to change it." >&2; exit 2 ;;
esac
exit 0
```

`scripts/hooks/after-edit.sh` checks the file that was just edited; when the check fails, the error goes straight back to the AI.

```bash
#!/usr/bin/env bash
f=$(jq -r '.tool_input.file_path // empty'); [ -z "$f" ] && exit 0
case "$f" in
  *.ts|*.tsx|*.js|*.jsx|*.css|*.json) npx --no-install prettier --write "$f" >/dev/null 2>&1 || true ;;
  *.php) out=$(php -l "$f" 2>&1) || { echo "$out" >&2; exit 2; } ;;
  *.py)  ruff check "$f" >&2 || exit 2 ;;
esac
exit 0
```

Make both scripts executable with `chmod +x scripts/hooks/*.sh`.

### 15.8 `scripts/gen-context.sh`

Regenerates small reference files that the AI reads instead of exploring the code. Run it after schema or route changes, or in CI.

```bash
#!/usr/bin/env bash
set -euo pipefail
out=docs/generated; mkdir -p "$out"
stamp="<!-- Generated by scripts/gen-context.sh on $(date +%F). Do not edit. -->"

# Folder map, without dependency and build folders
{ echo "$stamp"; find . -maxdepth 3 \( -name node_modules -o -name vendor -o -name .git -o -name dist -o -name build \) -prune -o -type d -print | sort; } > "$out/folders.md"

# Keep only the lines for your stack:
# pg_dump --schema-only "$DATABASE_URL"                 > "$out/schema.sql"
# mysqldump --no-data -u root <db>                      > "$out/schema.sql"
# php artisan route:list                                > "$out/routes.txt"
# python manage.py show_urls                            > "$out/routes.txt"
# npx prisma format && cp prisma/schema.prisma "$out/"
```

### 15.9 `.github/pull_request_template.md`

```markdown
## What and why
<one paragraph>

## How it was verified
<commands with results, environment, screenshots>

## Risk and rollback
<what could break; how to undo>

- [ ] Tests added or updated (normal case + one failure case)
- [ ] `docs/STATUS.md` / `docs/DECISIONS.md` updated
- [ ] No secrets, debug code or unrelated changes
```

### 15.10 Short prompts

| Moment | Prompt |
|---|---|
| Start | Read docs/STATUS.md (Current), check the branch and git status, summarise the next action in 3 lines. Don't change anything yet. |
| Read-only audit | Assess <scope> without changing anything. For each feature: Implemented / Verified (where) / Unknown, with path:line evidence. List risks by impact. |
| Plan | Plan <task>: files to change and why, assumptions with their source, risks, and how you'll verify it. Ask me up to 5 questions. Wait for my OK. |
| Implement | Use the task shape in [Part 9](#9-the-daily-working-loop). |
| Debug | Bug: <observed> when <steps>; expected <result>. First reproduce it and show the output. Then list 3 hypotheses and how to test each. Fix only after one is confirmed. |
| Loop breaker | Stop. Summarise what we tried, what each attempt showed, and 3 new hypotheses we haven't tried. Write it to docs/STATUS.md so we can continue in a fresh session. |
| Review | Review this diff as a strict reviewer: bugs, missing cases, security issues, unrelated changes. Cite path:line. Don't praise; don't rewrite. |
| Checkpoint | Checkpoint now in docs/STATUS.md: what changed (files), how it was verified (commands, results, environment), what isn't verified, the next action. |
| Resume | Resume from docs/STATUS.md. Confirm against git log and git status that the next action is still outstanding before continuing. |
| Cost check | List the files and outputs you read this session that we didn't need, and suggest one AGENTS.md or workflow change to avoid them next time. |
