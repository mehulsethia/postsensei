# PostSensei on Oracle Cloud (Always Free)

PostSensei Cloud runs on one Oracle Cloud A1 server (ARM, 3 OCPUs, 14 GB, 100 GB disk, Ubuntu 24.04, Mumbai), built and run with Docker Compose. Cloudflare Tunnel carries the traffic in; no web port is open on the server. Decision 029 records why.

| Container | What it runs |
| --- | --- |
| `app` | nginx, PHP-FPM, Reverb, Horizon and the scheduler (supervisord), Chromium for carousels |
| `intelligence` | The Node Intelligence service, on the internal network only |
| `pgsql` | PostgreSQL 18; the app's tables and the `intelligence` schema with its own role |
| `redis` | Queues, cache, Horizon |
| `cloudflared` | Cloudflare Tunnel (profile `tunnel`), started once a token is set |

## Files on the server (`/opt/postsensei`)

| File | Holds |
| --- | --- |
| `.env` | App settings and secrets, mode 600. Never in Git. Keep a copy in your password manager: `APP_KEY` decrypts every channel token, and the Passport keys sign every API and MCP token. |
| `intelligence.env` | Intelligence service settings, mode 600 |
| `compose.yaml`, `backup.sh`, `provision-intelligence.sh` | From this folder |
| `src/` | The source the images are built from |
| `backups/` | Nightly database dumps, 14 days |
| `REVISION` | The commit deployed |

## Deploy a change

**Normally GitHub Actions deploys** (`.github/workflows/deploy.yml`). A push to `dev` builds both images on GitHub's ARM runner, pushes them to GHCR (`ghcr.io/mehulsethia/postsensei-app` and `postsensei-intelligence`, tagged `<environment>-<sha>`) and deploys them to dev.postsensei.app. A push to `main` does the same for postsensei.app after you approve it (Actions → the run → Review deployments; the `production` environment requires your approval and only accepts `main`). The server only pulls and restarts: it writes `APP_IMAGE` / `INTELLIGENCE_IMAGE` into its `.env`, which the compose files read.

- The browser bundle's public settings are repository variables `DEV_VITE_*` and `PRODUCTION_VITE_*` (Settings → Secrets and variables → Actions → Variables). Change one when the Reverb key, PostHog key or docs URL changes on the server.
- Each environment holds `DEPLOY_SSH_KEY` (a key used only by Actions, `github-actions-deploy@postsensei` in the server's `authorized_keys`), `DEPLOY_HOST` and `DEPLOY_KNOWN_HOSTS`. To revoke it, delete that line from `~/.ssh/authorized_keys`.
- Intelligence database migrations are not run by a deploy: after a change in `services/intelligence/db`, run `./provision-intelligence.sh` in the stack's directory.

**By hand, as a fallback**, from the repository on your Mac (builds on the server):

```sh
POSTSENSEI_HOST=130.210.69.99 deploy/oracle/deploy.sh dev          # dev branch  -> dev.postsensei.app
POSTSENSEI_HOST=130.210.69.99 deploy/oracle/deploy.sh production   # main branch -> postsensei.app
```

It ships the branch as it is on GitHub (`origin/dev` or `origin/main`, never the working copy), rebuilds both images on the server and restarts the containers (a few seconds of downtime while `app` restarts; migrations run as it starts). Push before you deploy. `REVISION` names the branch and commit.

Work goes to `dev` first and is checked on dev.postsensei.app; production gets it by fast-forwarding `main` to `dev`. The dev stack lives in `/opt/postsensei-dev` (`compose.dev.yaml`) with its own database, Redis, storage, images and secrets. Production's tunnel reaches it as `http://dev-app:80` over the `postsensei-edge` network. On dev, PostHog, Nightwatch, backups, Crisp, Telegram and the founder emails are off, and Dodo is in test mode.

## Everyday commands (on the server)

```sh
ssh -i ~/.ssh/postsensei_deploy ubuntu@130.210.69.99
cd /opt/postsensei
docker compose ps                         # health of every container
docker compose logs -f app                # app, Horizon, Reverb and scheduler logs
docker compose exec app php artisan ...   # Artisan
curl -s http://127.0.0.1:8000/up          # the app answers locally
```

## Cloudflare Tunnel

1. Add `postsensei.app` to Cloudflare and switch the nameservers at Namecheap to the two Cloudflare gives.
2. Cloudflare dashboard > Zero Trust > Networks > Tunnels > Create a tunnel (Cloudflared), named `postsensei`. Copy the token from the install command.
3. Public hostnames for the tunnel, each to service `HTTP` `app:80`: `postsensei.app` and `docs.postsensei.app`.
4. Put the token in `.env` on the server as `CLOUDFLARE_TUNNEL_TOKEN="…"`, then `docker compose --profile tunnel up -d cloudflared`.

The app trusts the tunnel's forwarded client IP through `TRUSTED_PROXIES=172.30.0.0/24` (the Compose network).

## Backups

- **On the server:** `backup.sh` from cron at 02:30 UTC (`crontab -l`), custom-format `pg_dump`, 14 days.
- **Off the server (on since December 7, 2026):** the private R2 bucket `postsensei-backups`, reached by an API token limited to it. The app sends a database dump every 6 hours (`BACKUP_*` in `.env`, `backup:database`, kept 30 days under `postsensei/`), and `backup.sh` copies the uploaded media nightly to `postsensei/media` with rclone. The bucket has a 14-day lock rule (nothing can be deleted or overwritten for 14 days, not even with the token) and a 30-day lifecycle rule; media removed by it is uploaded again the next night.
- **Restore:** `docker compose exec -T pgsql pg_restore -U postsensei -d postsensei --clean --if-exists < backups/<file>.dump`.

Media uploads live in the `storage` Docker volume (`FILESYSTEM_DISK=public`). Moving them to R2 is a follow-up.

## Moving to another server

Same steps on any Docker host: copy `/opt/postsensei` (without `src/`), restore the latest dump, point the tunnel at the new server. Keep `.env` as it is: a new `APP_KEY` or new Passport keys would disconnect every channel and every connected AI app.
