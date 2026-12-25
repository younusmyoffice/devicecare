# GitHub settings checklist

Owner review only. Use the repository Settings tab. No settings were changed.

- [ ] **General → About** (or the gear in the repository sidebar). Set the description to “Self-hosted Laravel platform for electronics repair, refurbished device commerce, buyback and e-waste collection supporting India's circular electronics economy.” Link to repository documentation until an approved generic demo exists. Do not direct evaluators to a real booking form.
- [ ] **Topics**. Use laravel, php, filament, livewire, e-waste, recycling, device-repair, refurbished, electronics, circular-economy, buyback, sustainability, pwa, india, inventory-management, repair-management, ecommerce and self-hosted. These correspond to the stack, workflows and objectives. Add open-source only after rights clearance and right-to-repair only if the owner adopts that advocacy position.
- [ ] **General → Features**. Keep Issues. Enable Discussions only with moderation capacity. Under Pull Requests enable squash merges, include PR titles and maintain a rollback record.
- [ ] **General → Default branch**. Compare codex/staging-catalog-preview, main and dev. Preserve the preview branch and staging tag. Merge reviewed changes via PR to dev and then main, run CI and inspect the README, notices and install path. With explicit approval choose main, then retarget open PRs, links and workflows. Keep visibility public only with a satisfactory privacy and rights review.
- [ ] **Rules → Rulesets**. Protect main against deletion and force pushes. Require PRs, resolved conversations and the actual CI test check once observed. Require independent approval when reviewers are available. Check GitHub plan availability first. Do not enable paid features.
- [ ] **Actions → General**. Read-only tokens, approval for external workflows, no write tokens or secrets for forks. Review minutes, storage and cancellation limits.
- [ ] **Security → Advanced Security**. Review dependency graph, Dependabot alerts, security updates and version PRs on the default branch. Enable private vulnerability reporting and confirm the report link as a non-admin. Inspect secret scanning and push protection availability.
- [ ] **Releases**. Manually draft a prerelease only after [release review](release-process.md). No automatic tag or publication.

## Suggested issue labels

| Label | Use |
| --- | --- |
| bug | Confirmed defect |
| enhancement | Behavior proposal |
| documentation | Instructions or examples |
| good first issue | Small, reproducible, scoped |
| help wanted | Maintainer welcomes assistance |
| accessibility | Interaction or assistive technology |
| translation | Locale and wording |
| testing | Automated or manual checks |
| performance | Measured latency or resource use |
| dependencies | Library maintenance |
| maintenance | Build or repository hygiene |
| discussion | Decision needed |
| needs reproduction | Missing reliable steps |
