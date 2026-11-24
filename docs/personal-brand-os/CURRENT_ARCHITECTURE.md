# Current architecture and critical workflows

```mermaid
flowchart LR
    Browser["Vue / Inertia"] --> Web["Laravel web routes and policies"]
    REST["REST client"] --> API["Passport + workspace token context"]
    MCP["MCP client"] --> API
    Web --> Domain["Actions, observers and Eloquent"]
    API --> Domain
    Domain --> DB[("PostgreSQL")]
    Domain --> Files["Local or S3 media"]
    Scheduler["Laravel scheduler"] --> Domain
    Domain --> Queue["Redis queues / Horizon"]
    Queue --> Network["Native platform APIs"]
    Queue --> DB
    Queue --> Reverb["Reverb / Echo"]
    Reverb --> Browser
```

PostgreSQL is the Compose and sample environment engine. Laravel config has other drivers and CI covers MySQL. Redis carries locks, cache and queues in the repository-supported topology. HTTP is the Inertia web application, the workspace-scoped REST interface in `routes/api.php`, and the MCP server and OAuth routes in `routes/ai.php`. Middleware is wired in `bootstrap/app.php`, UI routes in `routes/{web,auth,app}.php` and membership checks in `app/Policies`. See [database details](DATABASE_ARCHITECTURE.md).

## Phase 2 addition: Intelligence service

Since Phase 2 the repository also contains `services/intelligence`, a private Node service (Fastify, strict TypeScript) for the Brand Brain and the AI Gateway. The browser reaches it only through Laravel routes under `create/brand`. Laravel signs a 60-second, single-use assertion for each call, naming the user, the current workspace and one ability. The service stores its data in the PostgreSQL schema `intelligence` under its own role and cannot read Laravel's tables. A generated draft becomes a TryPost post only when the user saves it in the existing composer. [Implementation](PHASE_2_IMPLEMENTATION.md)

| Workflow | Trace |
| --- | --- |
| Brand Brain edit | `pages/create/BrandBrain.vue` → `BrandEntryController` (FormRequest, `manageBrandBrain`) → `IntelligenceClient` (assertion with `brand.write`) → `POST /v1/brands/:id/entries[/:entryId/versions\|status]` → a new row in `intelligence.brand_entries`; the previous version is marked superseded |
| Grounded draft | `BrandGeneratePanel.vue` (useHttp with a request key) → `BrandDraftController` (`generateBrandDrafts`, `useAi`, throttle) → `POST /v1/generations` → idempotency check → context assembly → budget reservation under an advisory lock → fixture provider with schema and rule validation and retries → `generation_runs` and `generation_attempts` → JSON → `openPostComposer({ draft })` → existing `PostController@store` |

## Workflow traces

Field values, provider entitlements and live network behavior require runtime validation. File names below are relative to the repository root unless a namespace is given.

| Workflow | Trace, storage and failure boundaries |
| --- | --- |
| Registration | `resources/js/pages/auth/Register.vue` → `routes/auth.php` → `RegisteredUserController::store(RegisterRequest)` → `Actions/User/CreateUser::execute` transaction creates `accounts` and `users`, sets owner and creates first workspace for standard signup. The `Registered` event, signed verification routes and mail path handle verification. Invites take a separate acceptance path with email checks. Registration can be disabled by middleware. |
| Sign-in and recovery | `auth/Login.vue` → `AuthenticatedSessionController::store(LoginRequest)` authenticates and regenerates the session. Auth routes also handle reset, logout and signed email verification. Google and GitHub have optional Socialite controllers separate from social publishing. CSRF, password hashing, session invalidation and login throttling live at web/auth boundaries. |
| Workspace creation | `workspaces/Create.vue` → `POST workspaces` in `routes/app.php` → `WorkspaceController::store` validates policy and account limits under transaction → `CreateWorkspace::execute` creates `workspaces`, attaches administrator membership in `user_workspace` and sets current workspace. `WorkspaceObserver::created` queues `SetupWorkspaceDefaults` after commit. Switching requires view permission. |
| Social connection | Network settings and `accounts/ConnectFinish.vue` → network auth routes in `routes/app.php` → e.g. `LinkedInController::connect/callback` or `ThreadsController` → provider consent and candidate identities → `SocialConnectionController` delegates confirm/finish → `SocialController::finish` checks workspace and selected identities → `SocialAccount::connectIdentity` locks and persists `social_accounts`. Scope checks, cancellation and retry UX differ by platform. Bluesky, Mastodon, Discord and Telegram use provider-specific flows. |
| Token handling | Provider redirect state is bound to the initiating session/workspace in social controllers. Callback exchange and connection confirmation produce encrypted token fields hidden by `SocialAccount`. `RefreshExpiringTokens` dispatches unique `RefreshSocialToken` jobs, `TokenRefreshClient` handles provider variants and publishing can refresh once on token expiry. Unrecoverable expiry marks channel status and triggers notifications. Passport tokens in `oauth_*` control app API/MCP access independently. |
| Draft creation and update | `publish/Index.vue` hosts `PostComposerDialog.vue` and composer history hooks. Save visits go to `PostController::store/update`, `StorePostRequest/UpdatePostRequest` and policies. `CreatePosts` resolves per-destination content and status, then `CreateChannelPost` persists rows under a common `post_group_id`, associates labels/media and allocates queue slots where applicable. A draft can have no target. REST and MCP reuse domain actions. Validation and permissions apply server-side. |
| Media uploads | Composer → `POST media/chunked` → `MediaUploadController::storeChunked` and `ChunkedAssetReceiver`. REST requests a signed URL from `Api/UploadController`, then `StoreSignedUpload` handles the token-bound upload. External sources use `StartMediaImport` and `ImportRemoteMedia`. `Media` and `SyncOwnedMedia` check workspace/owner in `medias`. Authenticated `MediaFileController`, signed URLs, type/byte/pixel limits and temporary-upload pruning cover reads and staging. |
| Scheduling | Composer, calendar, board and channel queue → `PostController`, `PostScheduleController::update`, `ChannelQueueController` → `ReschedulePost`, `UpdatePost`, queue slot actions and `PostApproval`. Locks serialize contested slots and state changes. Custom/queue/draft dates and recurrence use `posts` plus channel posting times. Required approvals defer externally visible state. Stale slot and too-late changes are rejected. |
| Job dispatch | `routes/console.php` calls `ProcessScheduledPosts` every minute under overlap and one-server locks. It conditionally claims due rows and dispatches `PublishPost`, which dispatches `PublishToSocialPlatform` onto the appropriate network queue. Immediate publish can dispatch after commit from a create action. Horizon supervises Redis queues and failures are persisted. `RecoverStuckPosts` revisits stalled work. |
| Social publishing | `PublishToSocialPlatform::handle` reloads state, skips closed work and applies account, scope and media gates. Overlap middleware and per-attempt uniqueness reduce concurrent sends. `getPublisher()` chooses classes such as `LinkedInPublisher` and `ThreadsPublisher`. Providers handle form-specific uploads, polling and replies. Store external IDs, URLs, response state and partial thread progress in `posts`. Google Business and TikTok have reconciliation jobs for asynchronous outcomes. |
| Success/failure | `FinalizePostPublication::handle` locks the row, leaves in-flight work alone and settles finished work. `ScheduleNextOccurrence` owns recurrence. `PostObserver` and listeners emit analytics and webhook updates, `PostStatusUpdated` broadcasts, and `SendNotification` honors email preferences. Processing errors use delayed retries. Provider limits use persisted `retry_at`. Expired credentials and terminal errors settle with categories. An ambiguous upstream result can still require reconciliation. |
| Analytics | Scheduled analytics dispatchers and `BootstrapAccountAnalytics` queue discovery and snapshot collection; factories under `Services/Analytics/Collectors` choose supported providers. Jobs populate `analytics_publications`, daily account/publication snapshots and `analytics_sync_states`. `insights/Index.vue` and channel Insights call `InsightsController` or REST analytics controllers and actions such as `BuildWorkspaceAnalyticsReport`. Provider failures can leave partial history. Threads is wired in all three factories. LinkedIn is absent from the audited collector factories. |
| AI assistance | Composer → `POST posts/ai/assist` → `PostAiAssistantController` and `AssistPostContent` → `PostWritingAssistant`. Alt text uses `MediaAltTextController` and `MediaAltTextGenerator`. Ideas use `IdeaGenerateController` → `GenerateIdea` → `IdeaGenerator`. These are bounded, request-driven Laravel AI calls using `config/ai.php`, workspace policy and request limits. No durable AI Head of Content, brand memory orchestration or autonomous editorial loop was found. |

## Asynchronous and external boundaries

- `routes/channels.php` registers per-post and per-workspace private channels. The channel classes check membership. Echo consumes Reverb updates.
- `app/Services/WebhookService.php` generates outbound workspace-scoped lifecycle messages. `DispatchWebhook` uses validated destinations, signing, retries and `webhook_logs`. `routes/webhook.php` wires the incoming Telegram webhook, which checks its secret header. Cashier handles Stripe's separate webhook surface.
- `bootstrap/app.php`, `app/Exceptions`, `config/logging.php` and `TokenRedactor` cover errors, secret redaction and reporting. `SafeHttpFetcher` guards external fetches. Review retention and redaction before enabling production monitoring.
