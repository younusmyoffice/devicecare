#!/usr/bin/env bash
# Invoked via scripts/deploy with the archive on stdin. Never run from a web root.
set -euo pipefail
umask 077
target=$1
commit=$2
digest=$3
[[ "$commit" =~ ^[a-f0-9]{40}$ && "$digest" =~ ^[a-f0-9]{64}$ ]]
base="$HOME/domains/mydeviceservice.com"
web="$base/public_html"
case "$target" in
    staging) root="$base/staging"; web="$web/staging"; site=https://staging.mydeviceservice.com ;;
    production) root="$base/mydeviceservice"; site=https://mydeviceservice.com ;;
    *) exit 2 ;;
esac
php=/opt/alt/php83/usr/bin/php
shared="$root/shared"
current="$root/current"
[[ -L "$current" && -L "$web/public" && -f "$web/.htaccess" && -d "$root/releases" ]]
exec 9>"$base/.mydeviceservice-deploy.lock"
flock -n 9 || { echo 'Another release is running' >&2; exit 1; }
old=$(readlink -f "$current")
[[ "$old" == "$root/releases/"* && -d "$old" ]]
if [[ "$target" == production ]]; then
    [[ "$(cat "$base/staging/current/.verified-release")" == "$commit $digest" ]]
fi
links() {
    [[ "$(readlink -f "$web/public")" == "$PWD/public" ]]
    [[ "$(readlink -f .env)" == "$shared/.env" && -f .env ]]
    [[ "$(readlink -f storage)" == "$shared/storage" && -d storage/app/private ]]
    [[ "$(readlink -f public/storage)" == "$shared/storage/app/public" && -d public/storage ]]
}
cd "$old"
links
free=$(df -Pk "$root" | awk 'END {print $4}')
(( free > 1048576 )) || { echo 'Less than 1 GiB available'; exit 1; }
work=$(mktemp -d "$root/.release.XXXXXXXX")
release="$root/releases/${commit:0:12}-${work##*.}"
switch() {
    ln -s "$1" "$work/next" && mv -Tf "$work/next" "$current"
}
artisan() { "$php" artisan "$@" --no-interaction; }
rollback=0
cleanup() {
    code=$?
    trap - EXIT
    set +e
    if (( rollback )); then
        echo "Release failed. Restoring $old. Database migrations are retained." >&2
        if switch "$old" && cd "$old" && artisan view:cache && artisan queue:restart && links; then
            echo "Previous release restored." >&2
        else
            echo "URGENT: verify current link, views and queue manually." >&2
        fi
        code=1
    fi
    rm -rf -- "$work"
    exit "$code"
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM
printf '%s\n' "$4" > "$work/verify.php"
cat > "$work/archive"
printf '%s  %s\n' "$digest" "$work/archive" | sha256sum -c -
verify() { "$php" "$work/verify.php" "$target" "$@"; }
verify check
name="$(date -u +%Y-%m-%d-%H-%M-%S)-${work##*.}.zip"
artisan backup:run --only-db --disable-notifications --filename="$name"
verify db "$name"
if [[ "$target" == production ]]; then
    artisan backup:run --only-files --config=upload_backup --disable-notifications --filename="$name"
    verify uploads "$name"
fi
health() {
    local rc=0
    artisan app:health-check --json --no-alert > "$work/health.json" || rc=$?
    "$php" -r '
        $report = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
        if (count($report["results"]) < 8 || (int)$argv[3] !== ($report["ok"] ? 0 : 1)) exit(1);
        foreach ($report["results"] as $row) {
            if ($row["ok"] === true) continue;
            if ($argv[2] === "staging" && $row["check"] === "Last files backup"
                && str_contains($row["detail"], "no backup found")) continue;
            fwrite(STDERR, "Failed health check: ".$row["check"].PHP_EOL);
            exit(1);
        }
    ' "$work/health.json" "$target" "$rc"
}
health
echo "Previous release $old. Preparing $release"
mkdir -m 755 "$release"
cd "$release"
umask 022
tar -xzf "$work/archive" --no-same-owner --no-same-permissions
ln -s "$shared/.env" .env
ln -s "$shared/storage" storage
ln -s "$shared/storage/app/public" public/storage
mkdir -p bootstrap/cache
umask 077
verify check
artisan config:cache
verify check
artisan route:cache
artisan event:cache
artisan migrate --force
artisan sitemap:generate
# Static XML is served by the web server under a separate identity.
chmod 0644 public/sitemap.xml
# View cache is shared. Restore it even if compilation fails before the switch.
rollback=1
artisan view:cache
switch "$release"
links
artisan queue:restart
# Long-lived PHP workers can resolve current to the old release for 120 seconds.
echo 'Waiting for Hostinger PHP path cache expiry'
sleep 125
css=$("$php" -r 'echo json_decode(file_get_contents("public/build/manifest.json"), true, 512, JSON_THROW_ON_ERROR)["resources/css/app.css"]["file"];')
[[ -n "$css" ]]
for sample in 1 2 3; do
    html=$(curl -fsS --max-time 30 -H 'Cache-Control: no-cache' "$site/?release=$commit-$sample")
    [[ "$html" == *"$css"* ]] || { echo "Unexpected stylesheet, expected $css"; exit 1; }
done
echo "HTTP stylesheet verified $css"
for path in / /up /login /repair /repair/book /warranty /sitemap.xml; do
    status=$(curl -sS --max-time 30 -D "$work/headers" -o /dev/null -w '%{http_code}' "$site$path")
    echo "$path $status"
    [[ "$status" == 200 ]]
    if [[ "$path" == / ]]; then
        if [[ "$target" == staging ]]; then
            grep -Eiq '^x-robots-tag:.*noindex' "$work/headers"
        elif grep -Eiq '^x-robots-tag:.*noindex' "$work/headers"; then
            exit 1
        fi
    fi
done
if [[ "$target" == staging ]]; then
    for provider in cashfree razorpay payouts; do
        status=$(curl -sS --max-time 30 -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' --data '{}' "$site/webhooks/$provider")
        echo "Disabled $provider $status"
        [[ "$status" == 403 ]]
    done
fi
health
echo "$commit $digest" > .verified-release
rollback=0
echo "$target verified at $commit"
