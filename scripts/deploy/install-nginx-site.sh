#!/usr/bin/env bash
set -euo pipefail
umask 022

test "$(id -u)" -eq 0 || { printf '%s\n' 'Run this script as root on the VPS.' >&2; exit 1; }
test "${1:-}" = --config-reviewed || { printf '%s\n' 'Usage: install-nginx-site.sh --config-reviewed' >&2; exit 1; }
source_file=$(cd "$(dirname "$0")/../.." && pwd -P)/docker/production/mansecretpleasure/nginx-https.conf
site=/etc/nginx/sites-available/mansecretpleasure
known=8edc08f097e580b663e948ca30263fbd8c835d6b12941836c1747386f6f4b1d2
test -f "$source_file" && test -f "$site"
test -f /var/www/mansecretpleasure/current/public/server-down.html || { printf '%s\n' 'Activate the release with server-down.html first.' >&2; exit 1; }
if cmp -s "$source_file" "$site"; then
    printf '%s\n' 'The nginx site is already up to date.'
    exit 0
fi
test "$(sha256sum "$site" | cut -d' ' -f1)" = "$known" || { printf '%s\n' 'The live nginx site was changed by hand; compare it before replacing it.' >&2; exit 1; }
backup="/var/www/mansecretpleasure/backups/nginx-site-$(date -u +%Y%m%dT%H%M%SZ).conf"
cp -p "$site" "$backup"
restore_site() {
    cp -p "$backup" "$site"
    printf '%s\n' 'nginx refused the new site; the previous one was restored.' >&2
}
trap restore_site ERR
cat "$source_file" > "$site"
nginx -t
systemctl reload nginx
trap - ERR
printf 'nginx site updated. Backup: %s\n' "$backup"
