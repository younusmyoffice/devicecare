# DeviceCare v0.1.0-rc.1

Proposed first open-source evaluation release. [Original code, documentation and fixtures](LICENSE) are available under MIT. See [third-party notices](THIRD_PARTY_NOTICES.md).

## Try it locally

Verify the archive digest against SHA256SUMS, extract into a new directory and open a shell there. Use Docker Compose v2 with a fresh project and no existing database volumes.

~~~sh
docker compose up -d --build
docker compose run --rm --no-deps web db:seed --no-interaction
~~~

Seed once. Visit [the local demo](http://127.0.0.1:18080/) and use the [demo accounts](docs/getting-started/demo.md). Stop with docker compose down. See [native setup](docs/getting-started/installation.md) for PHP 8.3 development.

## What to evaluate

Book a weekday repair, review a quotation and follow a job through handover. Try optional inventory, buyback, collection, warranty, reporting and staff workflows with synthetic records. The wizard skips Sunday, test database resets require explicit isolation and incomplete staging authentication fails closed.

## Known limitations

This candidate has no stable support window. Hosted installation needs independent security, tax, legal and provider setup. Example policy files and FAQs are fictional. Existing operators must provision approved texts outside Git. No migration is added relative to dev at 962f04b. Never seed an existing installation. Optional AI support is experimental, disabled in Compose and tested with a fake driver. Some staff text remains English. Local browser results cannot certify physical devices or accessibility.

## Review and contribution

Use [testing instructions](docs/development/testing.md), [contribution guidelines](CONTRIBUTING.md), the [pilot worksheet](docs/community/FEEDBACK_GUIDE.md) and [private security reporting](SECURITY.md). Planned attachments are the reviewed source archive and SHA256SUMS. Never reuse historical catalog downloads.
