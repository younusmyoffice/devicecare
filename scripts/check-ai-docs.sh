#!/usr/bin/env bash
# Checks the AI project docs against the kit's limits.
# Hard failures exit 1 (CI fails; in Claude Code the stop hook asks the agent to fix them). Warnings never fail.
# Usage: bash scripts/check-ai-docs.sh [--quiet]
cd "$(dirname "$0")/.." || exit 1
quiet=0; [ "${1:-}" = "--quiet" ] && quiet=1
fail=0; warned=0
err()  { echo "FAIL: $*" >&2; fail=1; }
note() { warned=1; [ "$quiet" = 1 ] || echo "warn: $*"; }

# 1. AGENTS.md is loaded in every session: keep it short
if [ -f AGENTS.md ]; then
  n=$(wc -l < AGENTS.md | tr -d ' ')
  [ "$n" -le 150 ] || err "AGENTS.md has $n lines (limit 150). Move details into docs/ and link to them."
else
  err "AGENTS.md is missing."
fi

# 2. STATUS.md is read at the start of every session: Current <= 60 lines, History <= 10 entries
if [ -f docs/STATUS.md ]; then
  cur=$(awk '/^## Current/{f=1;next} /^## /{f=0} f' docs/STATUS.md | wc -l | tr -d ' ')
  hist=$(awk '/^## History/{f=1;next} /^## /{f=0} f && /^### /' docs/STATUS.md | wc -l | tr -d ' ')
  [ "$cur" -le 60 ] || err "docs/STATUS.md 'Current' has $cur lines (limit 60). Shorten it."
  [ "$hist" -le 10 ] || err "docs/STATUS.md has $hist history entries (limit 10). Move older ones to docs/history/YYYY-MM.md."
fi

# 3. No secrets in instruction files and docs (prints file:line only, never the value)
pattern='(sk-[A-Za-z0-9_-]{20,}|sk_live_[A-Za-z0-9]{16,}|rk_live_[A-Za-z0-9]{16,}|gsk_[A-Za-z0-9]{20,}|AKIA[0-9A-Z]{16}|AIza[0-9A-Za-z_-]{30,}|ghp_[A-Za-z0-9]{30,}|github_pat_[A-Za-z0-9_]{30,}|xox[baprs]-[A-Za-z0-9-]{10,}|-----BEGIN [A-Z ]*PRIVATE KEY-----)'
# Allow only the six reviewed Cashify URL lines, by exact content and path.
# Changed URLs and identical text elsewhere still go through the credential check.
hits=$(python3 - "$pattern" <<'PYSCAN'
from pathlib import Path
import hashlib
import re
import sys

pattern = re.compile(sys.argv[1].encode())
catalog = Path("docs/business-content/reference-products.json")
reviewed = {
    "0fff933df7d697d8c42de9927cdf2f15665f8cfbf9c557fd2d2dad61684421ec",
    "5c0fd463bff83a412404d4685773bef88c4aaf268eecd72a2811ce3df1d09247",
    "75fc911c5e883f2dcb1525d598ae37df7c9b73cb43462efd439be3af77864ef7",
    "ef0dda6b4bcb1db00328ef7ff176f68656bed4d3146b24598795b1399f4ff6f9",
    "742e9bef4d37e175ee272ea7501618520690c4954f685f62ee755666eb24b6f2",
    "a4ab30805d782a949125e686627bc21a8b4d4f628f86a5c1e7ebda43e2a18e23",
}
files = [Path(name) for name in ("AGENTS.md", "CLAUDE.md", "GEMINI.md")]
for root in ("docs", ".claude"):
    files.extend(p for p in Path(root).rglob("*") if p.suffix in {".md", ".json", ".txt", ".sql"})
for path in files:
    if path.is_file():
        for number, line in enumerate(path.read_bytes().splitlines(), 1):
            if pattern.search(line):
                if path == catalog and hashlib.sha256(line).hexdigest() in reviewed:
                    continue
                print(f"{path}:{number}")
PYSCAN
) || exit 1
[ -z "$hits" ] || err "Possible secrets at: $hits— rotate them, then remove them from the files."

# 4. Placeholders left after setup (warning only)
if [ -f AGENTS.md ] && grep -q 'Filled in by the project-setup skill' AGENTS.md; then
  note "Setup not done yet: run the project-setup skill."
else
  for f in AGENTS.md docs/BRIEF.md docs/STATUS.md docs/FEATURES.md docs/ARCHITECTURE.md docs/TESTING.md docs/ENVIRONMENTS.md docs/DECISIONS.md; do
    [ -f "$f" ] || continue
    c=$(grep -cE '<[A-Za-z][^<>]{0,60}>' "$f")
    [ "$c" = 0 ] || note "$f still has $c line(s) with <placeholders>."
  done
fi

if [ "$fail" = 0 ]; then
  if [ "$quiet" = 0 ]; then
    if [ "$warned" = 1 ]; then echo "AI docs check passed (with warnings)."; else echo "AI docs check passed."; fi
  fi
  exit 0
fi
exit 1
