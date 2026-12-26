#!/usr/bin/env bash
# Set values in the production .env on Hostinger without pasting them into chat or git.
#
#   bash deploy/set-production-env.sh MAIL_USERNAME MAIL_PASSWORD
#   TARGET=staging bash deploy/set-production-env.sh DB_PASSWORD
#
# Each value is typed at a hidden prompt, sent over SSH on stdin (never on a command
# line), written to mydeviceservice/shared/.env (or staging/shared/.env with
# TARGET=staging; mode 600, previous copy kept as .env.bak), then the config cache is
# rebuilt. Values are never printed.
set -euo pipefail

[ $# -ge 1 ] || { echo "Usage: bash deploy/set-production-env.sh KEY [KEY ...]" >&2; exit 1; }

SSH_KEY="${SSH_KEY:-$HOME/.ssh/digipark_deploy}"
SSH_TARGET="${SSH_TARGET:?Set SSH_TARGET to the verified account@host}"
SSH_PORT="${SSH_PORT:-65002}"
case "${TARGET:-production}" in
  production) APP_DIR=mydeviceservice ;;
  staging) APP_DIR=staging ;;
  *) echo "TARGET must be production or staging" >&2; exit 1 ;;
esac

payload=""
for key in "$@"; do
  [[ "$key" =~ ^[A-Z][A-Z0-9_]*$ ]] || { echo "Invalid key: $key" >&2; exit 1; }
  read -rsp "$key: " value; echo
  [ -n "$value" ] || { echo "Empty value for $key; nothing changed." >&2; exit 1; }
  payload+="$key"$'\t'"$(printf '%s' "$value" | base64 | tr -d '\n')"$'\n'
done

printf '%s' "$payload" | ssh -i "$SSH_KEY" -p "$SSH_PORT" -o BatchMode=yes "$SSH_TARGET" "export APP_DIR=$APP_DIR; "'
set -e
D="$HOME/domains/mydeviceservice.com/$APP_DIR"
PHP=/opt/alt/php83/usr/bin/php
umask 077
cp "$D/shared/.env" "$D/shared/.env.bak"
$PHP -r '"'"'
$file = $argv[1];
$lines = file($file, FILE_IGNORE_NEW_LINES);
while (($row = fgets(STDIN)) !== false) {
    [$key, $b64] = explode("\t", rtrim($row, "\n"), 2);
    $value = base64_decode($b64, true);
    $quoted = "\"" . addcslashes($value, "\"\\$") . "\"";
    $found = false;
    foreach ($lines as $i => $line) {
        if (str_starts_with($line, $key . "=")) { $lines[$i] = $key . "=" . $quoted; $found = true; }
    }
    if (! $found) { $lines[] = $key . "=" . $quoted; }
    echo "set ", $key, PHP_EOL;
}
file_put_contents($file . ".tmp", implode("\n", $lines) . "\n");
chmod($file . ".tmp", 0600);
rename($file . ".tmp", $file);
'"'"' "$D/shared/.env"
cd "$D/current" && $PHP artisan optimize >/dev/null && echo "config rebuilt"
'
