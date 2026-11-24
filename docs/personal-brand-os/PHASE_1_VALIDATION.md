# Phase 1 validation

Phase 1 acceptance passed on the supported Herd baseline. Date November 24, 2026. Branch `feat/phase-1-local-foundation`, starting commit `6fa41145a5231aa287e9445fd4c60fd66303b609`. Phase 0 working-tree material was preserved.

## Environment and safety

| Component | Observed configuration |
| --- | --- |
| Herd site | [http://personal-brand-os.test](http://personal-brand-os.test), loopback HTTP. `/up`, login and registration returned HTTP 200 after initial FastCGI 502/timeouts. |
| PHP | Herd `php84` CLI and `php84-fpm` serve and execute PHP 8.4.25. Imagick and the HEIC delegate are available. An FPM socket probe independently confirmed 8.4.25 and Imagick. Composer and the isolated workers used Herd PHP. Vite produced Wayfinder routes through the available PHP on PATH. Homebrew PHP 8.5.11 lacks Imagick. |
| Dependency and browser tools | Composer 2.10.2, Node 26.12.1, npm 11.20.0, Playwright 1.61.1 and its matching Chromium 149.0.7827.55. Existing PHP runtime and locked package versions were used. |
| PostgreSQL | Existing local 17.10 instance, restricted login, `personal_brand_os_dev` and disposable `personal_brand_os_test`. Fresh migrations and Passport seed succeeded. |
| Redis | Existing 8.8 server. Project queue/cache indexes 14 and 15, custom Redis key prefix and a separate Horizon prefix. |
| Persistence and credentials | Ignored project `.env`; generated application and Passport keys, loopback Reverb credentials, local storage, log mail and synthetic accounts. Paid inference, social credentials, Stripe and optional telemetry were absent from the local setup. |

Exact startup, shutdown, build, setup and reset commands are in [Local setup](LOCAL_SETUP.md). Scheduled posts need a running scheduler and Horizon. Reverb listens on loopback port 18792. A sleeping or powered-off Mac cannot run these processes. The validation launcher was stopped with Ctrl-C after testing. Horizon became inactive and Reverb stopped listening. Herd still returned HTTP 200 and PostgreSQL and Redis remained reachable.

## Runtime and workflow evidence

| Area | Evidence |
| --- | --- |
| Browser under the test harness | The application built real Vite assets with no frontend stubs. Chromium saved and edited a fixture draft as a member, requested scheduling, approved as its owner, processed the schedule and checked the Published status in the Sent details drawer. The harness uses a disposable database and synchronous queue execution for this test. |
| Herd browser | Real signup created a default workspace. A separate Chromium context logged in and reached the calendar. Workspaces, empty Insights, workspace and channel settings and the composer rendered over the Herd origin. Chromium uploaded a generated PNG in the composer and saved its draft. The recurring scheduler and Redis workers published it. Chromium reopened the Sent details and verified the Published badge and a decoded private image. Echo connected and subscribed, and no JavaScript page errors were observed. Media was verified through the inherited composer tray and post detail. This revision has no standalone workspace media-library page. |
| Live queue and restart | Three approved schedules were staged using the inherited actions, including actual invite acceptance. While the worker was stopped, `posts:process-scheduled` claimed them and Redis held three `PublishPost` jobs. Restarting `./dev start` drained both the default and `social-linkedin` queues. The recurring scheduler ran the same command on its minute tick. |
| Live fixture success | A text-only post settled to Published with a deterministic local receipt and stored reviewer. |
| Live fixture recoverable error | A post with one locally uploaded PNG first recorded a simulated 503, then published on the native delayed retry. The job recorded one receipt. |
| Live fixture ambiguous delivery | A synthetic receipt was recorded locally while the post showed Pending review. `local:reconcile-publish` checked the receipt and marked it Published without a second send. |
| Security | Feature regressions verify requester approval and reapproval, unauthorized approval denial, workspace-scoped post and channel access, private broadcast membership, fail-closed production fixture handling, mismatch of job workspace and destination rejection, replay and no provider HTTP calls. Private local media preview tests cover guests, foreign workspaces, approval visibility, and signed URL compatibility. |

These checks establish the fixture and normal Laravel domain transitions. Real provider delivery can still be ambiguous. The stopped-worker test covers recoverable queued work, while forced interruption during an in-flight external send remains outside this local fixture milestone.

## Resource observations

The revised Horizon profile started one worker per existing supervisor, with one shared worker covering enabled social queues. The measured 17 Laravel background processes accounted for **205.6 MiB summed RSS** in the sampled steady state. This sum counts shared pages per process and excludes Herd's web server, PostgreSQL, Redis and the browser. The prior configuration reached 33 Laravel background processes in the same local environment. The dependency and browser directories were approximately 386 MiB for Composer, 1.2 GiB for npm plus Chromium and 9.1 MiB for the frontend output.

## Checks and acceptance

| Check | Result |
| --- | --- |
| Phase 0 Pest file set | 419 passed, 1,742 assertions, including the new local signup guard. Phase 0 had 418 passed, 1,739 assertions. |
| Additional PHP coverage | 95 passed, 561 assertions for fixture outcomes, worker replay, approval and scoped channel access. The private-media and fixture selection also passed 31 tests and 173 assertions. The selections overlap on fixture tests. |
| Browser suite | 27 passed, 234 assertions covering auth rendering/sign-in, workspace creation, approvals, published state, channel settings and settings navigation. |
| Frontend | Production Vite build, Vue type check and non-mutating ESLint passed. The build emitted vendor annotation and chunk-size warnings. |
| Formatting | Pint covered the changed PHP. |

## Files and handoff

- The `dev` launcher manages the existing local asynchronous processes. Local flags and the smaller Horizon profile are in `.env.example`, `config/trypost.php` and `config/horizon.php`.
- `CreateLocalSocialFixture`, `ReconcileLocalPublication` and `LocalPublishFixture` implement the local-only service seam. The native publish and connection jobs retain their existing production implementations.
- `LocalMediaController` reuses the persisted private disk preview URL with workspace and post visibility checks. The dedicated image editor endpoint retains its prior behavior.
- Scoped backend and browser regressions cover the changed behavior. See the [documentation index](README.md) for the updated instructions, accepted decisions and roadmap.

Open follow-ups include PHP 8.5 with Imagick, optional local HTTPS, release branding and corresponding-source delivery. Keep the private development repository private. [Founder handoff](USER_HANDOFF.md) · [License audit](LICENSE_AUDIT.md)
