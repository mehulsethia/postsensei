# Progress

Last updated November 24, 2026. The founder accepted Phases 0 and 1 and authorized Phase 2. Phase 1 is committed locally as `3d689bf0`, Phase 2 as `ab6af653`, and the design pass as `0f8a5f1` on `feat/personal-brand-os-design`. Nothing is pushed. The product vision was widened to the full Personal Brand OS (Eden + Founder OS + TryPost); see [Vision](PRODUCT_VISION.md).

| Milestone | Status |
| --- | --- |
| 0.1 License and repository identity | Verified at the exact commit. AGPL-3.0-only. Release and proprietary licensing decisions remain open. |
| 0.2–0.4 Code, workflows and features | Source traces cover the main web, REST, MCP, provider, queue, data and analytics paths. See [current architecture](CURRENT_ARCHITECTURE.md) and [inventory](EXISTING_FEATURES.md). |
| 0.5–0.6 Provider and reference review | Main external integrations and six Composio toolkits documented. Compared sampled sibling commits and public product evidence. Live grants and the Black Friday offer are unverified. |
| 0.7 Local readiness | Locked installs, Artisan startup and Vite build succeeded in a temporary checkout. Focused tests passed 418/418 with Herd PHP 8.4 and Imagick. PHP 8.5 without Imagick produced 51 failures. See [exact test results](LOCAL_SETUP.md). PHP 8.5 extension compatibility, browser and full asynchronous runtime remain Phase 1 checks. |
| 0.8–0.10 Gaps, architecture and phases | Gap matrix, data boundaries, gateway, autonomy policy, migration and exit criteria prepared. |

Recent changes are documentation, shared agent entry points and a scoped ignore exception for the documentation directory. Phase 1 carries forward those records. [Founder handoff](USER_HANDOFF.md)

## Phase 1 complete

Herd PHP 8.4.25 with Imagick and HEIC is the accepted interim runtime. The actual checkout has isolated local and test databases, Redis namespaces, local keys, log mail, Horizon, the scheduler and Reverb. The local publishing fixture passed inherited approval and scheduling, survived a worker stop and restart, and showed Published in Herd with private media. The Phase 0 file set passed 419 tests with its new local signup guard, with additional worker, media and browser checks passing. See [Phase 1 validation](PHASE_1_VALIDATION.md) for the tests, browser evidence and receipt reconciliation.

Phase 1 was reviewed, checked for secrets, revalidated (433 focused feature tests and 5 composer approval browser tests passed) and committed locally.

## Phase 2 implemented and committed, awaiting review

| Milestone | Status |
| --- | --- |
| 2.1 Inspection and plan | Done. Existing `laravel/ai` (4 stateless features, no brand context, no metering) and MCP tools were reviewed. The composer's `openPostComposer({ draft })` is reused for the handoff. |
| 2.2 Database | Done. Backups first, then the role `personal_brand_os_intel` and the schema `intelligence` in dev and test, with separation verified both ways. Three migrations. |
| 2.3 Service and contract | Done. Fastify service, strict TypeScript, contract v1 with exported JSON Schema and golden fixtures, single-use HS256 assertions with one ability each. |
| 2.4 Brand Brain | Done. Several brands per workspace, 16 entry kinds, append-only versions with provenance, corrections, archive and restore, enforced by a DB trigger. |
| 2.5 AI Gateway | Done (fixture provider only). Versioned prompts, schema and rule validation, retries, attempt ledger, estimated and actual cost kept apart, monthly and per-minute budgets under a lock, redaction, request IDs. |
| 2.6 Workflow and UI | Done. Create > Brand Brain (Brain, Generate, History, Usage), generation, review, then the existing composer. English only (decision 010). |
| 2.7 Validation | 101 Node tests and 58 Laravel Intelligence tests passed. Unit suite 2,207 passed. Feature suite 9,815 passed with 2 documented environment exclusions (`SyncOwnedMediaConcurrencyTest` needs `CREATEDB`); the Phase 1 regression in `XPublisherTest` was fixed in `15efde9b` (guard kept, test schedules its post). 46 affected browser tests passed. Live end-to-end run on Herd. |

Blockers and open items: choosing a real provider (data policy, budget), entering real Brand Brain content, and the limitations listed in [Phase 2 validation](PHASE_2_VALIDATION.md#limitations). [Implementation](PHASE_2_IMPLEMENTATION.md)

## Design pass (decision 015)

The app is branded Personal Brand OS: cream, ink and lime tokens in `resources/css/app.css`, an original "P" logo and favicons, and a brand panel on the auth screens in place of TryPost's testimonials. Founder OS is a visual reference only; its name is not used. Remaining "TryPost" strings (emails, other in-app copy, docs links) are a later pass.

Validation (November 24, 2026, guarded test environment from [Local setup](LOCAL_SETUP.md)): 23 changed browser tests passed (AuthBrandPanel, AuthTitles, AuthLanguageSwitcher, SidebarMenu, ComposerPreview). 402 feature tests passed (LocalizationParity, SingleLineCopy, Auth, Mail, MastodonController, Intelligence, LocalPublishingFixture). Pint, Prettier, ESLint and `vue-tsc` are clean. The full suites were not rerun.

## Phases 3 and 6 implemented, awaiting review

The founder replaced the roadmap on November 24, 2026 ([plan](IMPLEMENTATION_PLAN.md)): AI runs in their own Claude subscription through MCP (decision 018), carousels render with headless Chrome (decision 016), and Personal Brand OS features stay English only (decision 017). Uncommitted on `feat/personal-brand-os-design`. [Write-up](PHASE_3_6_IMPLEMENTATION.md)

| Milestone | Status |
| --- | --- |
| 3 · Claude through MCP | Done. Brand context export (`context.export`), four Brand Brain tools, two prompts, LinkedIn, Threads and X playbooks. Fixed a leak of private "words to use" into generation. Context export checked live against the demo brand; the MCP endpoint answers 401 with OAuth metadata. Claude's browser sign-in is the founder's step. |
| 6 · Carousels | Done. Templates, three layouts, two sizes, text to slides, live preview, PDF and PNG output, composer handoff, `create-carousel-tool`. Rendered with the real Chrome locally (4 slides per layout, and 15 slides). |
| 7 · Video | Waiting on the founder's brief. |

Validation (November 24, 2026, guarded test environment): service 108 tests and typecheck passed; Unit suite 2,207 passed; MCP, Intelligence, Carousel, Parity, Auth, localization and single-line copy features 2,282 passed (1 todo) after adding the new tools to the MCP authorization parity dataset (465 cases passed); 36 affected browser tests passed (Create Carousels, Brand Brain draft, Create shell, Create templates, sidebar). Pint, Prettier, ESLint and `vue-tsc` are clean. Full Feature suite: 9,885 passed, 1 todo, 3 failed. Two are the documented `SyncOwnedMediaConcurrencyTest` environment exclusion (the test role cannot `CREATEDB`). The third, `DesignSystemTest`, pinned TryPost's violet tokens and had failed since the committed design pass (`0f8a5f1`, not caught then because only focused suites ran); it now asserts the decision 015 tokens and passes.

## Next

Phase 4 (past posts into the Brand Brain) awaits approval. Phase 7 (video) waits on the founder's brief. A real API provider (decision 006) is only needed for unattended background work.
