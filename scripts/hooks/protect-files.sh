#!/usr/bin/env bash
# Claude Code hook (PreToolUse on Edit|Write): blocks direct edits to secrets and lockfiles.
# Exit code 2 blocks the edit and tells the agent why. Needs jq; without jq nothing is blocked.
command -v jq >/dev/null 2>&1 || exit 0
path=$(jq -r '.tool_input.file_path // empty')
case "$path" in
  *.env.example) exit 0 ;;
  *.env|*.env.*|*/staging-secrets/*|*/secrets/*|*.pem|*package-lock.json|*yarn.lock|*pnpm-lock.yaml|*bun.lockb|*composer.lock|*poetry.lock|*Pipfile.lock|*uv.lock|*Gemfile.lock|*Cargo.lock|*go.sum)
    echo "Protected file: $path. Secrets and lockfiles are changed by a human or by the package manager, not by direct edits." >&2
    exit 2 ;;
esac
exit 0
