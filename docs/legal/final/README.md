# Operator policy inputs

Production and staging need six separately approved Markdown files from the operator. Store these outside Git and provision them privately using the filenames in [the publisher](../../../app/Console/Commands/PublishLegalPages.php). The publisher clears review flags, so check every text and run with --dry-run first. The release archive includes no operator policies. The optional FAQ command expects a private docs/FAQ-DRAFT.md outside local testing and refuses production.

The local and testing environments use [fictional policies](../../examples/policies) for rendering and workflow checks. Never promote those records or copy the sample text into an operational environment.
