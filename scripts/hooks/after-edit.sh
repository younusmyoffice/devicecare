#!/usr/bin/env bash
# Claude Code hook (PostToolUse on Edit|Write): fast check of the file that was just edited.
# Exit code 2 sends the error back to the agent so it fixes it. Tools that aren't installed are skipped.
# Keep every check fast (under ~2 seconds): it runs after each edit. Add your stack's checks below.
command -v jq >/dev/null 2>&1 || exit 0
f=$(jq -r '.tool_input.file_path // empty')
if [ -z "$f" ] || [ ! -f "$f" ]; then exit 0; fi
root="${CLAUDE_PROJECT_DIR:-.}"
has() { command -v "$1" >/dev/null 2>&1; }
check() { out=$("$@" 2>&1) || { echo "$out" >&2; exit 2; }; }

case "$f" in
  *.blade.php) ;; # Blade templates are compiled by Laravel before PHP executes them.
  *.php)
    if [ -x "$root/bin/php" ] && [ -x /opt/local/bin/php83 ]; then
      check "$root/bin/php" -l "$f"
    elif has php; then
      check php -l "$f"
    fi ;;
  *.js|*.mjs|*.cjs) if has node; then check node --check "$f"; fi ;;
  *.sh)   check bash -n "$f" ;;
  */tsconfig*.json|*.jsonc|*/.vscode/*.json) ;;   # JSON with comments: skip
  *.json) check jq empty "$f" ;;
esac
exit 0
