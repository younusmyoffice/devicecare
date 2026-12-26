# Environments

| Target | Setup and operation |
|---|---|
| Local development | Copy .env.example to .env before installing Composer dependencies. Configure an isolated MySQL database, generate the app key, migrate and seed, link storage, then run npm ci and npm run build. Follow the wrapper-based server command in the [README](../README.md) for port 8899 on this Mac. |
| Automated tests | phpunit.xml selects local devicecare_test. Playwright uses devicecare_e2e. Use generated fixtures and test seeders. |
| Hostinger staging | [Staging safeguards](HOSTINGER-STAGING.md). Independent data, simulated providers and no indexing. |
| Production | [Separate release approval and private operator configuration](PRODUCTION-DEPLOY.md) are required. |

APP_ENV and APP_URL identify the environment. DB_CONNECTION and DB_DATABASE select persistence. APP_STAGING_BASIC_AUTH and APP_STAGING_NOINDEX control staging access and indexing. See [.env.staging.example](../.env.staging.example) for variable names.

For deployment, backup and coordinated recovery follow [the operator guide](LOCAL-DEPLOY.md). Never point local demos or test commands at hosted databases.
