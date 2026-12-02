---
name: deploy
description: Deploy to staging or production following docs/ENVIRONMENTS.md — pre-checks, documented deploy, smoke check, rollback plan. Only when a human explicitly asks to deploy.
disable-model-invocation: true
---

# Deploy

1. Confirm the target environment and the exact commit with the human. Production needs an explicit "yes" for this deploy.
2. **Pre-checks:** clean working tree; CI green for that commit; migrations reviewed (backwards compatible? backup taken?); the deploy section of `docs/ENVIRONMENTS.md` read.
3. **Deploy** with the documented method only (CI job or script). Never improvise commands against production, and label where each command runs.
4. **Smoke check** the URLs and flows listed in `docs/TESTING.md` → manual checks. Capture the evidence.
5. If anything fails, follow the rollback section of `docs/ENVIRONMENTS.md`, then report.
6. Run the `checkpoint` skill: what was deployed and where, with the evidence, and update "Last verified" in FEATURES.md for the features you checked.
