#!/bin/sh
# Creates the Intelligence service's own role and schema (DECISIONS.md 003 and 012), then runs
# its migrations. Safe to run again: the provisioning skips what exists and the migrator skips
# what was applied. Run from /opt/postsensei after `docker compose up -d pgsql`.

set -eu

cd "$(dirname "$0")"

role=$(grep '^INTELLIGENCE_DB_USER=' intelligence.env | cut -d= -f2- | tr -d '"')
password=$(grep '^INTELLIGENCE_DB_PASSWORD=' intelligence.env | cut -d= -f2- | tr -d '"')
db_user=$(grep '^DB_USERNAME=' .env | cut -d= -f2- | tr -d '"')
db_name=$(grep '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '"')

docker compose exec -T pgsql psql -v ON_ERROR_STOP=1 -U "$db_user" -d "$db_name" \
    -v role="$role" -v password="$password" < src/services/intelligence/db/provision.sql

docker compose run --rm --no-deps intelligence node src/db/migrate.ts
