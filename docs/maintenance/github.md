# GitHub settings checklist

Owner review only. Use the repository Settings tab. No settings were changed.

- [ ] **General → About** (or the gear in the repository sidebar). Set the description to “Self-hosted Laravel platform for electronics repair, refurbished device commerce, buyback and e-waste collection supporting India's circular electronics economy.” Link to repository documentation until an approved generic demo exists. Do not direct evaluators to a real booking form.
- [ ] **Topics**. Use laravel, php, filament, livewire, e-waste, recycling, device-repair, refurbished, electronics, circular-economy, buyback, sustainability, pwa, india, inventory-management, repair-management, ecommerce and self-hosted. These correspond to the stack, workflows and objectives. Add open-source only after rights clearance and right-to-repair only if the owner adopts that advocacy position.
- [ ] **General → Features**. Keep Issues. Enable Discussions only with moderation capacity. Under Pull Requests enable squash merges, include PR titles and maintain a rollback record.
- [ ] **General → Default branch**. Compare codex/staging-catalog-preview, main and dev. Preserve the preview branch and staging tag. Merge reviewed changes via PR to dev and then main, run local validation and inspect the README, notices and install path. With explicit approval choose main, then retarget open PRs, links and workflows. Keep visibility public only with a satisfactory privacy and rights review.
- [ ] **Rules → Rulesets**. Protect main against deletion and force pushes. Require PRs, resolved conversations and recorded local verification. Require independent approval when reviewers are available. Check GitHub plan availability first. Do not enable paid features.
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

## Publication sequence for the local candidate

Read-only snapshot on 26 December 2026. The public repository has Issues on, Discussions off, no homepage or topics, no listed repository webhooks and no branch protections on the three visible branches. Vulnerability alerts, private reporting, automated security updates, secret scanning and push protection are disabled. Verify feature availability on the free plan. Confirm reporting is visible before revising SECURITY.md.

1. Seek separate approval for settings. Leave Discussions off until a moderator is assigned. Use the description “Laravel platform for electronics repair, refurbished device commerce, buyback and e-waste recycling, supporting the circular electronics economy.” Prefix it with “Open-source ” only after approval and publication of a license. Include right-to-repair if approved.
2. Actions is enabled with all actions allowed, read-only default tokens and no workflow PR approvals. The current candidate workflow matches pushes to main, dev and codex/**, plus pull requests and manual runs. Disable Actions with approval before opening a PR under the local-only testing policy. Until then hold PR creation. Attach local results and require review. Never require an unavailable hosted check.
3. Inspect repository applications and confirm no external hosting automation or branch polling before any push. No deployment job or repository webhook was found. This alone cannot exclude an external integration.
4. Review chore/open-source-readiness against dev (962f04b). Review the resulting dev against main (2ee568b), including the pre-existing difference. Check main as a signed-out visitor. Separately authorize moving the default from codex/staging-catalog-preview (ec8325e) to reviewed main. Preserve old references pending the rights decision.
5. To roll back, close an unmerged PR or revert the reviewed change through a new PR, recheck the resulting tree and restore prior settings from the snapshot where safe. Do not restore uncleared catalogs or access to restricted material. If the former default is unsafe, keep a reviewed safe default. Withdraw a defective prerelease with authorization and use a new version for corrections. Never force-push. A source rollback does not revoke previously downloaded copies.
