# Security policy

## Report a vulnerability

Use [GitHub private vulnerability reporting](https://github.com/younusmyoffice/devicecare/security/advisories/new). Sign in to GitHub and include the affected revision, role, preconditions, impact and a minimal reproduction with invented records. Private reporting was verified enabled on this repository during release preparation.

Do not disclose security details in public issues, discussions or pull requests. Remove passwords, tokens, identity documents, customer details and deployment information. If reporting becomes unavailable, ask the maintainer for a private channel without including the vulnerability.

## Support and handling

There is no stable release or guaranteed backport window. Include the exact revision even for a prerelease. The maintainer reproduces issues in isolation, checks affected versions, reviews authorization and regression tests, then coordinates fixes and disclosure. Rotate exposed credentials separately. A source change alone cannot revoke them.

Local demos have predictable credentials and fictional policies. Keep them on loopback. See the [deployment safeguards](docs/deployment/production.md) before considering an operational installation.
