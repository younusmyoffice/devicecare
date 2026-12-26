# Staging safeguards

This guide describes an operator-controlled Hostinger installation. No hosted access or real account data is needed for the [local demo](deployment/docker.md). Publishing source is separate from deployment.

1. Check the exact reviewed SHA, target, independent database, shared storage and prior release. Verify host identity with a trusted SSH configuration. Never copy production credentials, customer records, uploads or payment keys.
2. Use the [local deployment helper](LOCAL-DEPLOY.md) only with separate staging approval. Confirm SSH_TARGET privately. Stop on an unexpected identity, database, branch, unreviewed change or failed check. Do not enable Git-based automatic deployment.
3. Keep staging excluded from search and external providers disabled. Use fake payments and AI with local logs. Keep scheduled backups, monitoring and cleanup disabled on staging. Production backup policy is separate.
4. Keep environment and storage outside each release. Deploy into a new directory. Never reset the serving checkout or reseed. Preserve storage links. Provision approved policy files separately before any authorized CMS update.
5. Confirm the health endpoint, noindex header, booking, support, queue, scheduler and unchanged payment mode. Restore the previous application pointer on failure, check compatibility before schema changes and verify the site again. Keep the release receipt private.

See [release history](DEPLOY-LOG.md). Historical staging downloads contain separate materials with unresolved rights and must not be used as installation packages.
