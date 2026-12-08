#!/bin/sh
# Deploys a branch from GitHub to the PostSensei server: ships the branch's committed tree
# (never this checkout's working copy), rebuilds the images and restarts the containers.
# Migrations run when the app starts. Old images and build cache past 10 GB are deleted
# after each build, so the disk does not fill.
#
#   POSTSENSEI_HOST=<server ip> deploy/oracle/deploy.sh production   # main -> postsensei.app
#   POSTSENSEI_HOST=<server ip> deploy/oracle/deploy.sh dev          # dev  -> dev.postsensei.app
#
# Push the branch first: what is deployed is origin/<branch>, so the live site always
# matches a commit on GitHub. Settings and secrets stay on the server (.env, intelligence.env
# in /opt/postsensei and /opt/postsensei-dev).

set -eu

host="${POSTSENSEI_HOST:?Set POSTSENSEI_HOST to the server IP}"
key="${POSTSENSEI_SSH_KEY:-$HOME/.ssh/postsensei_deploy}"
ssh_cmd="ssh -i $key -o BatchMode=yes"

case "${1:-}" in
    production)
        branch=main
        dir=/opt/postsensei
        compose_file=compose.yaml
        service=app
        ;;
    dev)
        branch=dev
        dir=/opt/postsensei-dev
        compose_file=compose.dev.yaml
        service=dev-app
        ;;
    *)
        echo "Usage: deploy/oracle/deploy.sh production|dev" >&2
        exit 64
        ;;
esac

cd "$(dirname "$0")/../.."

git fetch --quiet origin "$branch"
revision="$(git rev-parse "origin/$branch")"
echo "Deploying $branch ($revision) to $dir"

git archive --format=tar "origin/$branch" | $ssh_cmd "ubuntu@$host" \
    "rm -rf $dir/src.new && mkdir -p $dir/src.new && tar -x -C $dir/src.new && rm -rf $dir/src && mv $dir/src.new $dir/src"

tunnel_step=true
if [ "$branch" = main ]; then
    tunnel_step="(grep -q '^CLOUDFLARE_TUNNEL_TOKEN=\"..*\"' .env && docker compose --profile tunnel up -d cloudflared || true)"
fi

$ssh_cmd "ubuntu@$host" "cd $dir \
    && cp src/deploy/oracle/$compose_file compose.yaml \
    && cp src/deploy/oracle/backup.sh src/deploy/oracle/provision-intelligence.sh . \
    && chmod +x backup.sh provision-intelligence.sh \
    && echo '$branch $revision $(date -u +%FT%TZ)' > REVISION \
    && docker compose build $service intelligence \
    && docker compose up -d --remove-orphans \
    && $tunnel_step \
    && docker image prune -f >/dev/null \
    && docker builder prune -f --max-used-space 10GB >/dev/null \
    && docker compose ps"
