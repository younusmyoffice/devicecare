#!/usr/bin/env bash
# Claude Code hook (Stop): when the agent finishes a turn, run the AI docs check.
# Exit 2 asks the agent to fix the docs before stopping; it never blocks twice in a row.
input=$(cat)
root="${CLAUDE_PROJECT_DIR:-.}"
[ -f "$root/scripts/check-ai-docs.sh" ] || exit 0
if ! command -v jq >/dev/null 2>&1; then
  # Without jq we can't detect a repeated stop, so report without blocking.
  (cd "$root" && bash scripts/check-ai-docs.sh --quiet) >&2 || exit 1
  exit 0
fi
[ "$(printf '%s' "$input" | jq -r '.stop_hook_active // false')" = "true" ] && exit 0
out=$(cd "$root" && bash scripts/check-ai-docs.sh --quiet 2>&1) && exit 0
echo "$out" >&2
echo "Fix these AI docs problems (see AGENTS.md) before finishing." >&2
exit 2
