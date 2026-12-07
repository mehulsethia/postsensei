#!/bin/sh
# Deploys the working tree of this checkout to the PostSensei server: copies the source,
# rebuilds the images and restarts the containers. Migrations run when the app starts.
# Old images and build cache past 10 GB are deleted after each build, so the disk does not fill.
#
#   POSTSENSEI_HOST=<server ip> deploy/oracle/deploy.sh
#
# Settings and secrets stay on the server (/opt/postsensei/.env, intelligence.env).

set -eu

host="${POSTSENSEI_HOST:?Set POSTSENSEI_HOST to the server IP}"
key="${POSTSENSEI_SSH_KEY:-$HOME/.ssh/postsensei_deploy}"
ssh_cmd="ssh -i $key -o BatchMode=yes"

cd "$(dirname "$0")/../.."

revision="$(git rev-parse HEAD)"
if [ -n "$(git status --porcelain)" ]; then
    revision="$revision (+ uncommitted changes)"
fi

rsync -az --delete -e "$ssh_cmd" \
    --exclude='.git/' --exclude='node_modules/' --exclude='/vendor/' --exclude='.env' --exclude='.env.*' \
    --exclude='/public/build/' --exclude='/public/hot' --exclude='/public/storage' \
    --exclude='/storage/logs/*' --exclude='/storage/framework/*/*' --exclude='/storage/app/*' --exclude='/storage/*.key' \
    --exclude='/bootstrap/cache/*.php' --exclude='/extensions/chrome/dist/' --exclude='/.phpunit.cache/' --exclude='.DS_Store' \
    ./ "ubuntu@$host:/opt/postsensei/src/"

scp -q -i "$key" -o BatchMode=yes deploy/oracle/compose.yaml deploy/oracle/backup.sh deploy/oracle/provision-intelligence.sh "ubuntu@$host:/opt/postsensei/"

$ssh_cmd "ubuntu@$host" "cd /opt/postsensei && echo '$revision $(date -u +%FT%TZ)' > REVISION \
    && chmod +x backup.sh provision-intelligence.sh \
    && docker compose build app intelligence \
    && docker compose up -d --remove-orphans \
    && (grep -q '^CLOUDFLARE_TUNNEL_TOKEN=\"..*\"' .env && docker compose --profile tunnel up -d cloudflared || true) \
    && docker image prune -f >/dev/null \
    && docker builder prune -f --max-used-space 10GB >/dev/null \
    && docker compose ps"
