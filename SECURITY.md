# Security policy

There is no stable supported release or promised backport window. Review the current integration branch and identify the precise affected commit. The staging prerelease is historical.

## Reporting privately

Check [Security](https://github.com/younusmyoffice/devicecare/security) for **Report a vulnerability**. At audit time private reporting was disabled and no dedicated security address was verified. If unavailable, request a private channel from the owner without disclosing the issue, then wait for a verified private route. Never send customer records, production exports, secrets or exploitation details through public issues.

Privately include version, affected role, preconditions, synthetic reproduction, impact and possible remediation. Redact IDs, session data, credentials and attachments. Coordinate publication after a fix is available.

## Maintenance

Reproduce in isolation, restrict access to reports, determine affected versions, test regression and authorization boundaries, review dependencies and prepare a patch and advisory. Coordinate rotation of any exposed secrets with the operator. Deleting a file does not revoke credentials. No response deadline is promised.

The local demo uses predictable credentials. Never expose it to a network. Check [deployment safeguards](docs/deployment/production.md) before accepting real data.
