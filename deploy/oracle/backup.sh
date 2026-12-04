#!/bin/sh
# Nightly database dump on the server (cron, see README.md). Keeps the last 14 days in
# /opt/postsensei/backups. This guards against mistakes, not against losing the server:
# turn on the app's off-site backups to a private R2 bucket (BACKUP_* in .env) as well.

set -eu

cd "$(dirname "$0")"

db_user=$(grep '^DB_USERNAME=' .env | cut -d= -f2- | tr -d '"')
db_name=$(grep '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '"')
target=backups/postsensei-$(date -u +%Y%m%dT%H%M%SZ).dump

mkdir -p backups
chmod 700 backups

docker compose exec -T pgsql pg_dump -U "$db_user" -d "$db_name" --format=custom > "$target.partial"
mv "$target.partial" "$target"
chmod 600 "$target"

find backups -name 'postsensei-*.dump' -mtime +14 -delete
