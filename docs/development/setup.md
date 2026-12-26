# Development environment

Use [native installation](../getting-started/installation.md) for live source edits. Install Chromium with `npx playwright install chromium`. Keep a separate demo and test database. The containers in [Compose](../deployment/docker.md) run a copy of source baked into the image. Rebuild to evaluate changes.

For frontend iteration run `npm run dev` alongside the local PHP server. Stop Vite and build assets before browser tests. Inspect pending changes with git status. Never commit credentials, uploads or generated browser traces.
