# Herd local setup

The configured site is [http://postsensei.test](http://postsensei.test). Herd serves the workspace on loopback with PHP **8.4.25**, Imagick and HEIC. This installation uses HTTP and a loopback WebSocket so it can use the existing Herd setup without adding trust settings. The workspace uses existing PostgreSQL and Redis services.

## Start and stop

From the repository root, with Herd and the database services running:

```sh
herd links
herd which-php
./dev start
```

Open the Herd site in your browser. Run `./dev status` from another terminal to see the Horizon master and Laravel schedule. Press **Ctrl-C** in the `./dev start` terminal to stop its Horizon, schedule worker, and Reverb processes. The script signals its own child processes. Herd, PostgreSQL and Redis remain part of the host environment.

The app can render with a built asset bundle while the background services are off. Keep Horizon and the scheduler running for due posts to execute. Reverb provides live status updates while the page is open. A sleeping or powered-off Mac cannot execute scheduled automation.

```sh
curl -fsS -o /dev/null -w 'Herd health %{http_code}\n' http://postsensei.test/up
herd php artisan horizon:status --no-interaction
herd php artisan horizon:supervisors --no-interaction
herd php artisan schedule:list --no-interaction
herd php artisan queue:failed --no-interaction
lsof -nP -iTCP:18792 -sTCP:LISTEN
tail -f storage/logs/dev-horizon.log storage/logs/dev-schedule-work.log storage/logs/dev-reverb-start.log
```

Use the local Horizon dashboard at `/horizon`. Local mail and application errors go to `storage/logs/laravel.log`. Logs may contain signed links and local content. Keep them private.

## Intelligence service (Phase 2)

The Brand Brain and AI Gateway run as a private Node service in `services/intelligence`. Node 24 or later runs its TypeScript directly; the verified host has Node 26.12.1. [Phase 2 implementation](PHASE_2_IMPLEMENTATION.md)

**Start and stop.** `./dev start` applies the service's pending migrations and starts it with Horizon, the scheduler and Reverb, logging to `storage/logs/dev-intelligence.log`. **Ctrl-C** stops all of them. `./dev status` reports `Intelligence service: ready` or `not reachable`. To run the service alone, in its own terminal:

```sh
cd services/intelligence
npm run migrate      # apply pending migrations (idempotent)
npm start            # or: npm run dev  (restarts on file changes)
curl -fsS http://127.0.0.1:4100/ready
```

Laravel only shows Create > Brand Brain when `INTELLIGENCE_ENABLED=true`. When the service is down, the page renders and says so; nothing else in the app depends on it.

**First-time setup** (already done on this machine, November 24, 2026):

1. Back up the databases first, outside the repository:

   ```sh
   B="$HOME/Backups/postsensei/$(date +%F)-pre-intelligence"; mkdir -p "$B" && chmod 700 "$B"
   for db in postsensei_dev postsensei_test; do pg_dump -h 127.0.0.1 -Fc -f "$B/$db.dump" "$db"; done
   pg_dumpall -h 127.0.0.1 --roles-only -f "$B/roles.sql"
   ```

2. Install the service's locked dependencies: `cd services/intelligence && npm ci`.
3. Create `services/intelligence/.env` from `.env.example`. Generate the database password and the assertion secret with `openssl rand -hex 24` and `openssl rand -hex 32`. Copy `.env` to `.env.test` and set `INTELLIGENCE_DB_NAME=postsensei_test`.
4. As a PostgreSQL superuser (here, the macOS user `mehul`), provision the restricted role and the schema in both databases. The script is idempotent and never drops data:

   ```sh
   for db in postsensei_dev postsensei_test; do
     psql -h 127.0.0.1 -d "$db" -v ON_ERROR_STOP=1 -v role=postsensei_intel \
       -v password="$INTELLIGENCE_DB_PASSWORD" -f services/intelligence/db/provision.sql
   done
   ```

5. Run `npm run migrate` in the service. Then, for the test database, run `node --env-file=.env.test src/db/migrate.ts`.
6. In Laravel's `.env`, set `INTELLIGENCE_ENABLED=true`, `INTELLIGENCE_URL=http://127.0.0.1:4100` and the same `INTELLIGENCE_ASSERTION_SECRET`.

**Separation check.** The role `postsensei_intel` gets `permission denied for schema public`, and Laravel's `postsensei_dev` gets `permission denied for schema intelligence`. [Validation](PHASE_2_VALIDATION.md#database-separation)

**The sibling `trypost` database** (the read-only upstream checkout's) no longer accepts connections from every role. It was run on November 24, 2026, as `mehul`, after checking that nothing else needs it: no connections were open, the sibling checkout connects as `mehul` (owner and superuser), and the only other non-superuser login, `postiz-user`, owns its own `postiz-db-local` and has no grants in `trypost`.

```sh
psql -h 127.0.0.1 -d postgres -c 'REVOKE CONNECT ON DATABASE trypost FROM PUBLIC;'
# ACL is now {=T/mehul,mehul=CTc/mehul}; postsensei_intel gets "permission denied for database trypost".
# Undo: psql -h 127.0.0.1 -d postgres -c 'GRANT CONNECT ON DATABASE trypost TO PUBLIC;'
```

**Rollback.** Dump the `intelligence` schema first (`pg_dump -n intelligence`). Then run `services/intelligence/db/rollback.sql` in each database. It drops the schema, restores `public`'s default USAGE grant and revokes CONNECT. Finally, `DROP ROLE postsensei_intel;` and set `INTELLIGENCE_ENABLED=false`. Laravel's tables are untouched throughout. To return to the pre-Phase 2 state entirely, restore the dumps from step 1 with `pg_restore --clean -d <database> <file>`, which overwrites that database.

**Tests.**

```sh
cd services/intelligence && npm test && npm run typecheck   # refuses any database not ending in _test
```

The Laravel side uses the guarded test command below with `tests/Feature/Intelligence`.

## Create a local account and fixture channel

1. Open `/register` on the Herd site and use your own local email address and password. Sign in at `/login` in a new session. The self-hosted path creates the first workspace without requiring a subscription. If a verification prompt appears, open the verification URL from the local mail log while signed in.
2. Find your workspace UUID. The following command prints the names and IDs in the dedicated local application database.

   ```sh
   herd php artisan tinker --no-interaction --execute 'App\Models\Workspace::query()->get(["id", "name"])->each(fn ($workspace) => print($workspace->id." ".$workspace->name.PHP_EOL));'
   ```

3. Add a simulated channel and select it in the inherited composer.

   ```sh
   herd php artisan local:social-fixture WORKSPACE_UUID success --no-interaction
   herd php artisan local:social-fixture WORKSPACE_UUID retry --no-interaction
   herd php artisan local:social-fixture WORKSPACE_UUID unknown --no-interaction
   ```

   Each command is repeatable for the same workspace and outcome. The channel name starts with “Local publishing fixture”. The retry case simulates a 503 and follows the existing delayed job route. The unknown case displays Pending review. Reconciliation checks the locally recorded receipt and then finalizes the existing post.

   ```sh
   herd php artisan local:reconcile-publish POST_UUID --no-interaction
   ```

A member assigned “requires approval” can draft and submit a schedule request. An authorized reviewer approves it in the Approvals tab. Editing the scheduled post as the approval-required author can return it to that tab. Use a future time or the channel's next queue slot. The scheduler checks once per minute.

## Configure a fresh checkout

Link the project using `herd link postsensei` and `herd isolate 8.4`. Use the existing runtimes when available. To provision new databases on the verified local PostgreSQL instance, run these commands as a local database administrator. Skip them on the configured machine.

```sh
createuser --host=127.0.0.1 --pwprompt postsensei_dev
createdb --host=127.0.0.1 --owner=postsensei_dev postsensei_dev
createdb --host=127.0.0.1 --owner=postsensei_dev postsensei_test
psql -X --host=127.0.0.1 --dbname=postgres --set=ON_ERROR_STOP=1 \
  --command='REVOKE CONNECT ON DATABASE postsensei_dev, postsensei_test FROM PUBLIC;'
test -e .env || cp .env.example .env
```

Before package discovery or migrations, configure the ignored project `.env`. Use `APP_ENV=local`, `APP_URL` and `WEBHOOK_URL` pointing at the Herd site, `SELF_HOSTED=true` and a local database role with the password you chose. Remove inherited external keys or URLs from any copied machine-specific configuration.

| Area | Local configuration |
| --- | --- |
| PostgreSQL | `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=postsensei_dev`, `DB_USERNAME=postsensei_dev`. Set the password privately. Check for an overriding `DB_URL`. |
| Redis | `REDIS_HOST=127.0.0.1`, `REDIS_PORT=6379`, `REDIS_DB=14`, `REDIS_CACHE_DB=15`, `REDIS_PREFIX=postsensei-local:`, `HORIZON_PREFIX=postsensei-local:horizon:`. Use `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`. Check for an overriding `REDIS_URL`. |
| Storage and mail | `SESSION_DRIVER=database`, `FILESYSTEM_DISK=local`, `MAIL_MAILER=log`. |
| Reverb | `BROADCAST_CONNECTION=reverb`, `REVERB_SERVER_HOST=127.0.0.1`, `REVERB_HOST=127.0.0.1`, `REVERB_PORT=18792`, `REVERB_SERVER_PORT=18792`, `REVERB_SCHEME=http`. Generate unique local `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`. |
| Echo build | `VITE_REVERB_HOST=postsensei.test`, `VITE_REVERB_PORT=18792`, `VITE_REVERB_SCHEME=http`. Set `VITE_REVERB_APP_KEY` to the local Reverb public app key. |
| Safety | `LOCAL_REGISTRATION_ENABLED=true`, `LOCAL_PUBLISH_FIXTURE_ENABLED=true`, `POSTHOG_ENABLED=false`, `VITE_POSTHOG_ENABLED=false`, `NIGHTWATCH_ENABLED=false`, `TELESCOPE_ENABLED=false`. Keep social, Stripe and inference credentials blank. |

```sh
herd composer install --no-interaction --prefer-dist
herd composer check-platform-reqs
npm ci
herd php artisan key:generate --no-interaction
herd php artisan migrate --no-interaction
herd php artisan storage:link --no-interaction
herd php artisan passport:keys --no-interaction
herd php artisan db:seed --class='Database\Seeders\PassportSeeder' --no-interaction
npm run build
```

Generate the application and Passport keys on a fresh local setup only. Keep the original keys when resuming an existing development database. Check connectivity with `herd php artisan db:show --no-interaction` and `redis-cli -h 127.0.0.1 -p 6379 PING`. Verify that app and testing databases are separate before running tests.

## Frontend and tests

Use `npm run dev` for Vite hot reload and `npm run build` for standalone assets. Keep the Herd PHP launcher first on PATH so Wayfinder uses the expected PHP binary.

```sh
./node_modules/.bin/vue-tsc --noEmit
./node_modules/.bin/eslint .
PLAYWRIGHT_BROWSERS_PATH="$PWD/node_modules/.cache/ms-playwright" ./node_modules/.bin/playwright install chromium
```

The following commands use a shell-compatible, trusted local `.env` created for this project. They override its database and network-dependent test services inside a subshell. Avoid exporting credentials into your main terminal session.

```sh
(
    set -a
    . ./.env
    set +a
    # Local-only overrides that must not reach tests (phpunit.xml pins the test values).
    unset DB_URL REDIS_URL AVATARS_DISK LINKEDIN_PAGE_ENABLED FILESYSTEM_DISK R2_ACCESS_KEY_ID R2_SECRET_ACCESS_KEY R2_ENDPOINT R2_BUCKET R2_URL LEGAL_PAGES_ENABLED LEGAL_TERMS_URL LEGAL_PRIVACY_URL
    # Tests opt in to the Brand Brain and Crisp themselves; no real AI or chat keys.
    unset INTELLIGENCE_ENABLED CRISP_WEBSITE_ID OPENAI_API_KEY ANTHROPIC_API_KEY EXPLABS_API_KEY AI_TEXT_FAILOVER AI_TEXT_PROVIDER
    export APP_ENV=testing DB_DATABASE=postsensei_test
    export SESSION_DRIVER=array CACHE_STORE=array QUEUE_CONNECTION=sync
    export MAIL_MAILER=array BROADCAST_CONNECTION=null
    export PLAYWRIGHT_BROWSERS_PATH="$PWD/node_modules/.cache/ms-playwright"
    test "$DB_HOST:$DB_DATABASE" = "127.0.0.1:postsensei_test" || exit 1

    herd php -d memory_limit=512M vendor/bin/pest --compact tests/Feature/LocalPublishingFixtureTest.php
    herd php -d memory_limit=512M vendor/bin/pest --compact tests/Browser/ComposerApprovalTest.php
)
```

Pest's inherited `RefreshDatabase` prepares the disposable database. If you need to reset it explicitly, run `herd php artisan migrate:fresh --env=testing --no-interaction` only inside that guarded subshell, after confirming the configured connection with `herd php artisan db:show --env=testing --no-interaction`. The development database, Redis instances and unrelated workspaces are outside that reset.

## Troubleshooting and PHP 8.5

- **502 or no Herd response.** Check `herd links`, `herd which-php`, Nginx and the Herd PHP-FPM logs. In Phase 1, first requests timed out or returned 502 while Herd was recovering. The 8.4 FastCGI runtime eventually responded and the app's health, login and registration routes returned 200. A persistent failure is a host/runtime issue to diagnose separately from Laravel test results.
- **Imagick class missing or HEIC rejected.** Check the exact CLI binary and the site's PHP-FPM selection. `herd php -r 'echo PHP_VERSION, " ", extension_loaded("imagick") && Imagick::queryFormats("HEIC") ? "HEIC available" : "HEIC unavailable", PHP_EOL;'`. Homebrew PHP 8.5.11 lacks Imagick on this host. Separate PHP 8.5 verification should start with an authorized `herd php:install 8.5`, then check the installed runtime, extension and delegate, and run the focused tests before pinning a patch. The Docker target is PHP 8.5.12. An 8.4 extension build cannot load in PHP 8.5. [Herd PHP management](https://herd.laravel.com/docs/macos/technology/php-versions) · [Imagick installation](https://www.php.net/manual/en/imagick.installation.php)
- **Vite manifest missing or Echo cannot connect.** Build assets after editing `VITE_REVERB_*`, check Reverb's bound port and browser target, and remove no files belonging to another site. Keep Vite or a built manifest available.
- **Scheduled post remains queued.** Look for `posts:process-scheduled` in the schedule log. Confirm Horizon is running and the social queue is listed by its supervisor. Restart this project's foreground processes after PHP or worker configuration changes.
- **Registration returns 404.** The inherited self-hosted rule allows invitations. For local open registration, explicitly set `APP_ENV=local` and `LOCAL_REGISTRATION_ENABLED=true`. Keep normal production registration behavior.

## Phase 0 baseline reference


- Locked Composer and npm installs succeeded in the disposable checkout. Default sandbox DNS blocked the initial downloads. Authorized network retries succeeded. Composer needed a sequential retry after overlapping installs interfered with extraction. Composer warned about several test-only fixture classes outside PSR-4 autoload naming. The frontend install used `--ignore-scripts`, and `npm run build` later succeeded including Wayfinder generation.
- First Artisan startup without `APP_URL` failed with a null argument to `rtrim` in `config/filesystems.php`. With an explicit origin and safe overrides, package discovery, route list (329 non-vendor routes), schedule list and the Vite production client build passed (51.29 s, with a large-chunk warning). The project web server and production container were outside this check.
- Existing feature tests ran against a temporary PostgreSQL 17 cluster over a private Unix socket. The selected files cover home redirect, registration, authentication, workspace, posts, scheduling, publish jobs, AI assistant, media chunks, MCP workspace OAuth and Threads publisher. Pest required its supported CLI flags. At the default 128 MB limit a media test exhausted memory. At 512 MB the PHP 8.5.11 run reported **367 passed, 51 failed, 1,133 assertions**. Failures were in Workspace, Post and ChunkedAssetReceiver files, principally the missing Imagick class, with resulting response/assertion failures. The same 11 feature files passed under the explicit Herd PHP 8.4.25 binary with Imagick and HEIC, at the same 512 MB limit, with **418 passed and 1,739 assertions**. The 8.5 environment still needs a compatible extension and a verification run. PHP extensions compiled for 8.4 cannot be loaded in 8.5.
- With the disposable DB and test environment configured, the successful run used the equivalent command below with the explicit Herd PHP 8.4.25 executable.

```sh
CI=1 php -d memory_limit=512M vendor/bin/pest --compact --colors=never \
  tests/Feature/HomeRedirectTest.php \
  tests/Feature/Auth/RegistrationTest.php tests/Feature/Auth/AuthenticationTest.php \
  tests/Feature/WorkspaceControllerTest.php tests/Feature/PostControllerTest.php \
  tests/Feature/Commands/ProcessScheduledPostsTest.php \
  tests/Feature/Jobs/PublishToSocialPlatformTest.php \
  tests/Feature/Ai/PostAiAssistantTest.php tests/Feature/ChunkedAssetReceiverTest.php \
  tests/Feature/McpOAuthWorkspaceBindingTest.php \
  tests/Feature/Services/Social/ThreadsPublisherTest.php
```

- The isolated HTTP-kernel tests exercised app entry points without launching a web server. Live OAuth, social publishing, paid AI, persistent Redis worker, browser/Playwright, public webhook and hosting remain unverified. Baseline database and published content remained isolated.
