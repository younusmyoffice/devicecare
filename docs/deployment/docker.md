# Local Docker demo

Use Compose v2+ from the project root with Docker running. The image builds Vite assets with Node 24 and installs locked PHP dependencies on PHP 8.3. The allowlist excludes host environment files, databases, logs, uploads and vendor directories. MariaDB uses an internal network and persistent volume. Nothing in this configuration is intended for public hosting.

```sh
docker compose config -q
docker compose up -d --build
docker compose ps -a
docker compose run --rm --no-deps web db:seed --no-interaction
curl -f http://127.0.0.1:18080/up
```

Run the seed command once only on an empty demo. `make up`, `make demo` and `make down` are shortcuts. Set `export DEMO_PORT=18081` before starting if needed. The app binds to loopback on the host. Visit [the demo](../getting-started/demo.md).

Init waits for database health, persists a random app key in private storage and runs pending migrations. Web, scheduler and worker wait for init. Mail goes to logs. Check `docker compose logs worker scheduler` for work. Rebuild after edits. Stop with `docker compose down`. Keep both volumes together across restarts. Do not use the volume removal flag with data you need.

For a different demo identity use `export DEMO_SHOP_NAME="Maple Repairs"` before the first seed. Run `make setup` only once on empty volumes. The Make targets wait for the web container's local /up response. After `make stop`, use `make start` with the same environment and check the shop name. If startup fails, inspect `docker compose ps -a` and the init and web service logs locally. Keep log contents private.
