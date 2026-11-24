# Phase 2 implementation: intelligence foundation

Phase 2 adds a Brand Brain, a fixture-backed AI Gateway and one grounded generation workflow. The work is on `feat/phase-2-intelligence-foundation`, branched from the local Phase 1 commit `3d689bf0`. It has not been pushed. [Validation evidence](PHASE_2_VALIDATION.md)

## What was built

- **Intelligence service** (`services/intelligence`). This is a private Node service written in strict TypeScript, using Fastify, Zod and `pg`. Node 24 or later runs the TypeScript directly, so there is no build step. Locally it listens on `127.0.0.1:4100`. In any other deployment, its host, port, database and secrets come from the environment.
- **Brand Brain.** A workspace can have several brands. Each brand holds versioned entries of 16 kinds: identity, positioning, biography, expertise, audience, pillar, voice, sample, story, fact, opinion, achievement, words to use, words to avoid, exclusion and correction.
  - Each entry records who supplied it, who approved it and when, along with its source, verification, sensitivity and status.
  - Every edit, correction, archive or restore writes a new version. The old version is marked superseded and is never deleted.
- **AI Gateway.** It covers the provider interface, model routing per task, versioned prompt files, output validation in two steps (schema, then rules), bounded retries within a deadline, and a ledger of attempts.
  - It tracks token usage and keeps estimated cost separate from provider-reported cost.
  - It enforces per-workspace monthly cost and request budgets and a per-minute rate limit.
  - Every request carries an ID and logs are redacted. The only provider is a deterministic, offline fixture.
- **Grounded draft workflow.** On Create > Brand Brain > Generate:
  1. A workspace member chooses a goal, an optional pillar, a network, a length and a topic.
  2. Laravel authorizes the request and Node assembles context from the Brand Brain.
  3. The gateway generates and validates the draft and records its provenance.
  4. The member edits the text and opens it in the existing composer.
  5. The composer saves it, and the existing approval rules apply.
- **Laravel integration.** This adds a client and an assertion signer, three workspace policy abilities, seven FormRequests and three controllers. The Brand Brain becomes a page in the Create area with Brain, Generate, History and Usage sections.

## Architecture

```mermaid
flowchart LR
    Browser["Vue / Inertia (Create > Brand Brain)"] --> Laravel["Laravel: session, policies, FormRequests"]
    Laravel -->|"HS256 assertion: user, workspace, one ability, 60 s, single use"| Node["Intelligence service (Fastify)"]
    Node --> Schema[("PostgreSQL schema `intelligence`\nrole personal_brand_os_intel")]
    Node --> Gateway["AI Gateway → fixture provider"]
    Laravel --> Public[("PostgreSQL schema `public`\nLaravel role")]
    Browser -->|"openPostComposer({ draft })"| Composer["Existing composer → posts (draft)"]
```

- **Laravel keeps** identity, sessions, workspaces, memberships, authorization, social accounts, the composer, drafts, approvals, scheduling, publishing, Horizon and Reverb. No existing behaviour changed.
- **Node owns** Brand Brain data, context assembly, prompts, generation runs, attempts, usage and budgets. It cannot read Laravel's tables, publish, or call MCP tools.
- **The browser never talks to Node.** Every call goes through a Laravel route. Laravel takes the workspace from the signed-in user's current workspace and never from the request.

### Deviations from the Phase 0 design

| Design said | Built | Why |
| --- | --- | --- |
| Persisted intelligence worker | Generation runs inside the request; the run is recorded before the provider is called | The fixture provider answers in milliseconds. The run row, idempotency key and reclamation of abandoned runs already give replay and crash recovery. Add a worker when a real provider's latency needs one. |
| Drizzle or Prisma for SQL | Plain SQL migration files with a 60-line runner (checksums, advisory lock) | No ORM dependency, and every statement can be reviewed. |
| Row-level security as defence in depth | Workspace filters in every query, composite foreign keys, a dedicated role | Planned after the tenancy tests settle. See [limitations](PHASE_2_VALIDATION.md#limitations). |
| Reuse Laravel AI (`laravel/ai`) | Kept for its four existing features; not used by the new gateway | The founder placed the gateway, budgets and prompt versioning in Node. Moving the inherited features waits for parity. |

## Service contract (v1)

The contract lives in `services/intelligence/src/contracts/v1.ts`. `npm run contract:export` writes it to `contracts/v1.json`. Golden request bodies are in `contracts/fixtures/*.json`, and both test suites check them: Node parses each fixture, and Laravel asserts that its client sends exactly that body.

**Authentication.** Every `/v1` route requires `Authorization: Bearer <assertion>`:

- The assertion is a compact HS256 JWT, verified with a constant-time comparison.
- Claims: `iss`, `aud`, `sub` (user), `wid` (workspace), `abl` (abilities), `iat`, `exp`, `jti`.
- Laravel signs it with a 60-second lifetime. The service refuses one that lives longer than 120 seconds, is more than 5 seconds early or late, has an unknown ability, or has a `jti` already used.
- Each Laravel call carries only the ability it needs:

| Ability | Granted by `WorkspacePolicy` | Who has it |
| --- | --- | --- |
| `brand.read` | `viewBrandBrain` | Every workspace member |
| `brand.write` | `manageBrandBrain` | Workspace admins |
| `draft.generate` | `generateBrandDrafts` | Every member (same rule as `createPost`) |
| `budget.manage` | `manageBrandBrain` | Workspace admins |

| Method and path | Ability | Purpose |
| --- | --- | --- |
| `GET /health`, `GET /ready` | none | Liveness; readiness (database reachable) |
| `GET /v1/brands` | read | Brands of the workspace, with active entry counts |
| `POST /v1/brands` | write | Create a brand |
| `GET /v1/brands/:id` | read | Brand with every entry's current version (active and archived) |
| `PATCH /v1/brands/:id` | write | Rename, describe, archive or restore |
| `GET /v1/brands/:id/changes` | read | Latest entry versions and brand events |
| `GET /v1/brands/:id/generations` | read | Last 20 generation runs |
| `POST /v1/brands/:id/entries` | write | Create version 1 of an entry |
| `POST /v1/brands/:id/entries/:entryId/versions` | write | New version. Needs `expected_version`; `is_correction` needs `change_reason` |
| `POST /v1/brands/:id/entries/:entryId/status` | write | Archive or restore, as a new version |
| `GET /v1/brands/:id/entries/:entryId/history` | read | Every version, newest first |
| `POST /v1/generations` | generate | Generate a draft. Repeating an `idempotency_key` returns the stored run |
| `GET /v1/generations/:id` | read | One run with provenance |
| `GET /v1/usage` | read | This month's usage, total and per model, plus the budget |
| `PUT /v1/usage/budget` | budget | Set the workspace budget |

Errors are returned as `{ "error": { "code", "message", "request_id", "details?" } }`.

| Code | HTTP status |
| --- | --- |
| `unauthenticated` | 401 |
| `forbidden` | 403 |
| `not_found` | 404 (also for another workspace's ids) |
| `validation_failed` | 422 |
| `version_conflict`, `idempotency_conflict`, `generation_in_progress`, `brand_archived` | 409 |
| `budget_exceeded` | 402 |
| `rate_limited` | 429 |
| `generation_failed` | 502 |
| `internal_error` | 500 |

### Generation request and output

The request is `{ brand_id, idempotency_key, objective, pillar_entry_id, topic, instructions, platform, length }`. Task `draft.generate@1.0.0` returns `{ content, hook, call_to_action, hashtags, used_entry_ids, rationale, needs_more_context, missing_context }`.

Output validation runs in two steps:

1. **Schema.** Zod checks the output shape (strict object, lengths, hashtag format).
2. **Rules.** The content must fit the length and platform limit. `used_entry_ids` may only name versions that were in the context. No word to avoid and no exclusion term, private ones included, may appear in the content, hook, call to action or hashtags.

An invalid output is retried with the problems spelled out, three attempts at most within a 20-second deadline.

## Database

The schema is `intelligence`, in both `personal_brand_os_dev` and `personal_brand_os_test`. It is owned by the role `personal_brand_os_intel`, which is created by `services/intelligence/db/provision.sql`.

- That role cannot use `public`.
- Laravel's role cannot use `intelligence`.
- Migrations: `0001_brand_brain.sql`, `0002_gateway.sql` and `0003_fix_entry_guard_generated_column.sql`.

| Table | Holds |
| --- | --- |
| `brands` | A brand per workspace: name, description, active or archived, creator |
| `brand_events` | Brand created, updated (with previous values), archived, restored |
| `brand_entries` | One row per version. `entry_id` is the stable identity and `id` names the exact version. A trigger refuses deletes and any change other than marking a version superseded. A partial unique index allows one current version per entry. Composite foreign keys tie every row to its workspace. `search` is a weighted `tsvector`. |
| `generation_runs` | Request (secrets redacted), task and version, prompt hash, output schema version, provider, model, context (exact entry version ids), warnings, output, tokens, reserved, estimated and actual cost (micro-USD), price version, attempts, latency, error, and `UNIQUE (workspace_id, idempotency_key)` |
| `generation_attempts` | Every provider call: outcome, error code, tokens, costs, provider request id, latency |
| `workspace_budgets` | Per-workspace monthly cost and request limits and a per-minute limit (otherwise the environment defaults apply) |
| `used_assertions` | `jti` of every accepted assertion until it expires |

## Context assembly

`src/context/assemble.ts` builds the context for one request, in this order:

1. SQL filters on workspace, brand and `status = 'active'`.
2. **Private** entries never reach a provider. A private exclusion's terms are still enforced on the output.
3. **Unconfirmed** biography, stories, facts and achievements are left out.
4. Identity and positioning (3), voice (5), corrections (10), exclusions (20), the chosen pillar and words to use or avoid are always included.
5. Knowledge entries are ranked with full-text search on the topic and instructions (words OR-ed). Unmatched biography, expertise and audience are added as background. The total is capped at 12 items and 12,000 characters, with each body at most 1,500 characters.
6. Up to three writing samples, preferring the requested network.
7. Every title and body passes through secret redaction.
8. Warnings tell the user what was left out or missing.

`references` records exactly which versions reached the prompt.

## Prompts and injection defence

The prompts are `src/tasks/draft-generate/v1/system.md` and `task.md`. The prompt hash is the SHA-256 of the task id, the version and both files. A change means a new version directory.

All user-supplied text (brand context, topic, instructions) is embedded as JSON inside `<brand_context>` and `<request>` blocks. `<`, `>`, `&`, U+2028 and U+2029 are escaped, so no value can close its block. The system prompt treats both blocks as data, puts corrections and exclusions above everything else, and forbids invented facts. The output rules are enforced in code, whatever the model returns.

## Costs and budgets

All amounts are micro-USD.

- **Prices** come from a versioned table in `src/gateway/pricing.ts`. The fixture row is synthetic ($1 per million input tokens, $4 per million output) and the UI labels it as such.
- **Reservation.** Before a call, the run reserves `price × (estimated prompt tokens + maximum output tokens) × maximum attempts`. This happens under a per-workspace advisory lock, so concurrent requests cannot overspend.
- **Spend** counts reported cost where it exists, otherwise the estimate, and counts in-flight runs at their reservation.
- **Abandoned runs.** A run left `reserved` for more than twice the deadline is closed as failed and keeps its reservation as its estimated cost.
- **Reporting.** Usage reports estimated and reported cost separately. Reported cost stays empty unless every run in the period reported one.

## Laravel files

| Area | Files |
| --- | --- |
| Config | `config/intelligence.php`; `.env.example` (`INTELLIGENCE_*`) |
| Client | `app/Services/Intelligence/{AssertionSigner,IntelligenceClient}.php`, `app/Exceptions/Intelligence/IntelligenceException.php` |
| Enums | `app/Enums/Intelligence/{Ability,EntryKind,Objective,TargetPlatform,DraftLength,Verification,Sensitivity}.php` |
| Policy | `WorkspacePolicy::{viewBrandBrain,manageBrandBrain,generateBrandDrafts}` |
| HTTP | `BrandBrainController`, `BrandEntryController`, `BrandDraftController`; `Concerns/HandlesIntelligenceErrors`; `Middleware/App/EnsureIntelligenceEnabled`; 7 FormRequests in `Requests/App/BrandBrain`; 9 routes `app.create.brand.*` in `routes/app.php`, behind `EnsureHasWorkspace` |
| Props | `app/Actions/BrandBrain/BuildBrandBrainPageProps.php`; shared prop `brandBrainEnabled` |
| UI | `pages/create/BrandBrain.vue`; `components/create/brand/*` (8 components); `CreateTabs.vue` (Brand Brain tab); `lib/brandBrain.ts`; `types/brand-brain.ts` |
| Tests | `tests/Feature/Intelligence/*` (5 files); helpers in `tests/Pest.php` |
| Runner | `./dev start` runs the service's migrations and the service; `./dev status` checks it |

Laravel does not write any table for this feature. The draft becomes a TryPost post only when the user saves it in the composer.

## Environment variables

Laravel, in `.env`:

| Variable | Default | Purpose |
| --- | --- | --- |
| `INTELLIGENCE_ENABLED` | false | Shows the tab and registers the routes (404 when off) |
| `INTELLIGENCE_URL` | `http://127.0.0.1:4100` | Service base URL |
| `INTELLIGENCE_ASSERTION_SECRET` | none | Shared HS256 secret, at least 32 characters |
| `INTELLIGENCE_TIMEOUT` | 30 | Request timeout, in seconds |
| `INTELLIGENCE_CONNECT_TIMEOUT` | 2 | Connection timeout, in seconds |

`services/intelligence/.env` is documented in `services/intelligence/.env.example`. It holds the host and port, the database connection for the restricted role, the same assertion secret, the assertion issuer, audience, maximum lifetime and clock skew, `INTELLIGENCE_AI_PROVIDER=fixture`, the generation deadline and the default budgets.
