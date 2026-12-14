# Environments

| Target | Setup and operation |
|---|---|
| Local development | Copy .env.example to .env before installing Composer dependencies. Configure an isolated MySQL database, generate the app key, migrate and seed, link storage, then run npm ci and npm run build. Follow the wrapper-based server command in the [README](../README.md) for port 8899 on this Mac. |
| Automated tests | phpunit.xml selects local devicecare_test. Playwright uses devicecare_e2e. Use generated fixtures and test seeders. |
| Hostinger staging | [mydeviceservice staging](https://digiscrap.mytechpark.com/) serves a manual dev checkout with shared environment configuration and media. Basic Auth protects customer pages. The queue worker and scheduler run every minute. |
| Production | Deployment status, approved domain and release authority are unknown. Confirm with the owner using [GO_LIVE.md](../GO_LIVE.md). |

APP_ENV and APP_URL identify the environment. DB_CONNECTION and DB_DATABASE select persistence. APP_STAGING_BASIC_AUTH and APP_STAGING_NOINDEX control staging access and indexing. See [.env.staging.example](../.env.staging.example) for variable names.

For deployment, backup and coordinated rollback, follow the [Hostinger runbook](HOSTINGER-STAGING.md). The staging account has a disk quota and PHP disables exec. Check /up, an authenticated catalog page, worker output and storage/logs after a release.
