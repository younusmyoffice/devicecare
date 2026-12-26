# Troubleshooting

- **Production guard stops Composer** — copy .env.example first and confirm APP_ENV=local. Keep the guard intact.
- **Missing extension** — compare `./bin/php -m` with `composer check-platform-reqs` and the PHP version used by the web server.
- **Empty panel or missing styles** — run npm ci and npm run build, verify public/build/manifest.json, remove a stale local Vite hot file only after stopping Vite.
- **Unknown table** — verify the database host and schema before running migrate:status. Never solve this with a reset on shared data.
- **404 for sales or API** — check feature flags, clear local config cache, and restart workers.
- **Compose unavailable** — inspect `docker compose ps -a` and `docker compose logs init`. An exited init with code zero is expected. Choose a free DEMO_PORT if needed. Redact logs before sharing.
