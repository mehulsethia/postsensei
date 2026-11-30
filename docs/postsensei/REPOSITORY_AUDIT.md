# Repository audit

## Checkout

- `main` was clean and aligned with the local `origin/main`, `upstream/main` and the read-only TryPost sibling when work began. All resolve to `6fa41145a5231aa287e9445fd4c60fd66303b609` (Threads reply publishing). The repository is non-shallow and has no tag on this exact commit. Recent changes include platform permission mapping (`7647e06e`) and Insights activity heatmap (`bca2fe33`).
- `origin` is `https://github.com/mehulsethia/postsensei.git` (public as of November 30, 2026). `upstream` uses the local `../trypost` checkout. That sibling's origin is `https://github.com/trypostit/trypost.git`. The support URL in Composer spells the GitHub organization differently. No remote synchronization was performed.
- PHP domain code lives in `app` with thin controllers, Form Requests, policies, actions, Eloquent models, listeners, observers, jobs and provider services. `resources/js` contains Vue pages, layouts, composables and generated route consumers. Locale resources, Maizzle email sources, release artifacts and Docker/CI live at the root. See [runtime topology and traces](CURRENT_ARCHITECTURE.md).

## Dependency and build evidence

| Component | Exact locked version or observed behavior |
| --- | --- |
| Backend | PHP 8.5 in CI and Docker baseline. Laravel 13.39.0, Inertia Laravel 3.5.1, Wayfinder 0.1.20, Socialite 5.27.0, Passport 13.7.5, Cashier 16.5.3, Boost 2.10.3 |
| Worker and realtime | Horizon 5.47.2, Reverb 1.10.2, Predis 3.5.1, Laravel MCP 1.1.0, Laravel AI 0.10.3 |
| Frontend | Vue 3.5.26, Inertia Vue 3.8.0, TypeScript 5.9.3, Vite 8.0.16, Tailwind 4.3.1, Tiptap 3.x, Reka UI, Echo |
| Toolchain | Vite requires Node ^20.19 or >=22.12 and concurrently requires >=22. Use current Node 22.x for CI parity. Symfony 8.1 and PHPUnit 13.4.5 require PHP >=8.4.1 in the inspected lock entries. Root Composer's PHP constraint is looser. |
| Build | Vite builds the Vue app and invokes PHP/Wayfinder route generation. `resources/views/app.blade.php` provides the shell. SSR config defaults off although Docker also builds an SSR bundle. The separate private Maizzle npm package supplies email templates and uses floating manifest constraints, so use its lockfile when running it. |
| Verification | Pest 5.3.4 and Playwright 1.61.1. `phpunit.xml` defines Unit/Feature. `tests/Pest.php` and test cases bootstrap Laravel. Browser tests run separately. `.github/workflows/tests.yml` uses PostgreSQL 16 and MySQL 8.4 for backend matrix runs, Redis 7 and PostgreSQL for sharded Chromium tests. Lint checks Pint, Prettier and ESLint. |
| Deployment | `docker/Dockerfile` assembles PHP-FPM/Nginx, Supervisor and Vite assets. `docker/entrypoint.sh` bootstraps key/storage/Passport, migrates and caches. Production Supervisor runs Horizon, scheduler and Reverb. `compose.prod.yaml` points to the upstream floating image and has a Caddy profile. Pin a fork-built image for any fork deployment. |

Sources include [Composer lock](../../composer.lock), [npm lock](../../package-lock.json), [Vite config](../../vite.config.ts), [test workflow](../../.github/workflows/tests.yml) and [Dockerfile](../../docker/Dockerfile).

## Risks and maintenance priorities

- Publishing is represented by intertwined lifecycle and provider states in `Post`. The October migration flattened `post_platforms` into destination-specific rows. The domain is still the authority for approval, retries, external IDs and recurrence. Reproduce state transitions, not merely request shapes, before moving ownership.
- `PublishToSocialPlatform::getPublisher()` is a concrete platform dispatch. Analytics has separate provider factories and the credentials model also contains reconnect logic. Extract a contract at the worker boundary only after two real integration cases show what it needs.
- Scheduled claim and broker enqueue are separate operations. A crash can leave a claimed row for recovery. A provider may acknowledge a write before Laravel records its ID. Neither queue locks nor unique IDs imply exactly-once external delivery.
- The generic Composer `dev` script listens to a subset of queues and does not run the scheduler or Reverb. Composer setup runs migrations with `--force`. Use the isolated setup procedure for initial validation.
- Authorization relies on application scoping and policy checks across Vue routes, REST, MCP, jobs and broadcasts. Review cross-tenant IDs on each new entry point. Passport audience and class of token matter as much as its signature.
- Optional telemetry and failure context can contain sensitive details. Review payload fields and retention before hosting. Details in [Security](SECURITY.md).
