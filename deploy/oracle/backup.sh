#!/bin/sh
# Nightly backup on the server (cron, see README.md).
#
# 1. A database dump kept for 14 days in /opt/postsensei/backups. This guards against
#    mistakes, not against losing the server: the app also sends a dump to the private R2
#    bucket every 6 hours (BACKUP_* in .env, `backup:database`).
# 2. When BACKUP_ENABLED is true, the uploaded media (the `storage` volume) is copied to the
#    same bucket under <BACKUP_DIRECTORY>/media with rclone, run as a throwaway container.
#    Files already there are left alone (`--ignore-existing`): the bucket's lock rule refuses
#    overwrites, and its lifecycle rule removes copies after 30 days, so the next night
#    uploads them again.

set -eu

cd "$(dirname "$0")"

env_value() {
    grep "^$1=" .env | tail -n 1 | cut -d= -f2- | tr -d '"'
}

db_user=$(env_value DB_USERNAME)
db_name=$(env_value DB_DATABASE)
target=backups/postsensei-$(date -u +%Y%m%dT%H%M%SZ).dump

mkdir -p backups
chmod 700 backups

docker compose exec -T pgsql pg_dump -U "$db_user" -d "$db_name" --format=custom > "$target.partial"
mv "$target.partial" "$target"
chmod 600 "$target"

find backups -name 'postsensei-*.dump' -mtime +14 -delete

if [ "$(env_value BACKUP_ENABLED)" != "true" ]; then
    exit 0
fi

RCLONE_CONFIG_R2_TYPE=s3
RCLONE_CONFIG_R2_PROVIDER=Cloudflare
RCLONE_CONFIG_R2_ENDPOINT=$(env_value BACKUP_ENDPOINT)
RCLONE_CONFIG_R2_ACCESS_KEY_ID=$(env_value BACKUP_ACCESS_KEY_ID)
RCLONE_CONFIG_R2_SECRET_ACCESS_KEY=$(env_value BACKUP_SECRET_ACCESS_KEY)
RCLONE_CONFIG_R2_NO_CHECK_BUCKET=true
export RCLONE_CONFIG_R2_TYPE RCLONE_CONFIG_R2_PROVIDER RCLONE_CONFIG_R2_ENDPOINT \
    RCLONE_CONFIG_R2_ACCESS_KEY_ID RCLONE_CONFIG_R2_SECRET_ACCESS_KEY RCLONE_CONFIG_R2_NO_CHECK_BUCKET

media_target="r2:$(env_value BACKUP_BUCKET)/$(env_value BACKUP_DIRECTORY)/media"

docker run --rm \
    -e RCLONE_CONFIG_R2_TYPE -e RCLONE_CONFIG_R2_PROVIDER -e RCLONE_CONFIG_R2_ENDPOINT \
    -e RCLONE_CONFIG_R2_ACCESS_KEY_ID -e RCLONE_CONFIG_R2_SECRET_ACCESS_KEY -e RCLONE_CONFIG_R2_NO_CHECK_BUCKET \
    -v postsensei_storage:/media:ro \
    rclone/rclone:latest copy /media "$media_target" --ignore-existing --stats-one-line --stats 0 -q

echo "$(date -u +%FT%TZ) media copied to $media_target"
