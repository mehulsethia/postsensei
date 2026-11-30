# Existing feature inventory

“Verified in tests” means the focused PHP feature suite exercised the stated subset with isolated data and test doubles. “Source verified” means implementation was inspected and the listed behavior still needs targeted runtime validation. External rows need credentials or service access. The [baseline report](LOCAL_SETUP.md) identifies the exact tests and where their evidence applies.

| Area | Status at audited revision | Direction and evidence |
| --- | --- | --- |
| Email auth, recovery, verification, sessions | Verified in tests for registration and login. Recovery and verification source verified. | Retain. `routes/auth.php`, auth controllers and auth feature tests |
| Google/GitHub login | Requires external credentials | Retain optional. Socialite controllers and toggle tests |
| Workspaces, invites, team roles, approval permissions | Workspace controller behavior verified in tests. Invitation and approval code source verified. | Retain. `WorkspaceController`, `WorkspacePolicy`, workspace/invite tests |
| Onboarding/goals/preferences, locales, dark mode, in-app tours | Implemented, runtime coverage limited | Extend where they support the editorial loop. Welcome/settings pages and locale/tour fixtures |
| Native channel connect, refresh, health and permission state | Requires external credentials per network | Retain adapters. `Auth/*Controller`, `SocialAccount`, refresh jobs |
| Composer, rich previews, channel variants, thread replies | Source verified. Threads publishing exercised with fakes. | Retain. `PostComposerDialog`, `PostPreviewer`, per-network validation and parity tests |
| Drafts, duplication, list/calendar/board and browser recovery | Verified in tests for the post controller. Browser flows source verified. | Retain. Post controller/actions and browser composer/history tests |
| Approval, rejection, notes, mentions, reactions | Implemented | Extend to versioned editorial approval. Post approval, note actions and policies |
| Queue, posting times, custom schedule, recurrence | Implemented | Retain. `Actions/Post/Queue`, `ReschedulePost`, `ScheduleNextOccurrence` |
| Immediate/scheduled publishing, backoff, partial results and recovery | Verified in tests with fakes. Live provider delivery requires credentials. | Retain. Publish jobs, status finalization, recovery and provider-specific tests |
| Direct/chunked uploads, signed upload, owned media | Verified in tests for chunk receipt. Signed uploads and imports source verified. | Retain. Media upload/import actions and ownership checks |
| Stock/GIF assets, drive/photos and design imports | Requires external credentials | Retain optional. Media source controllers/services |
| Ideas board, stages, labels and signatures | Implemented | Extend ideas into intake lineage. `Idea*Controller` and actions |
| Templates and reusable content | Implemented | Retain, add original playbooks. `PostTemplateController`, library picker |
| RSS feed reader and save-to-idea | Implemented, remote content required for live refresh | Extend into source evidence. RSS controllers, actions and fetch jobs |
| Video cross-posting | Partially implements product repurposing | Extend via new editorial transformations. Repurpose source factory selects Meta sources. `CaptionAdapter` adapts captions. |
| Channel and post insights, exports, posting activity and streaks | Partially implemented across providers | Extend once capability and metrics semantics are known. Analytics factories and report actions |
| Social comment/mention workflow | Partially implemented | Build approval-based engagement. Telegram inbound reactions and thread publishing exist. No cross-network inbox found. |
| REST, MCP, OAuth/keys, webhooks, Reverb | MCP token binding verified in tests. REST families, webhooks and Reverb source verified. | Retain as boundaries. `routes/api.php`, `routes/ai.php`, `WebhookService` and private channels |
| Email notifications and preferences | Implemented | Retain. `SendNotification`, `NotificationPreference`, Maizzle templates |
| AI caption, idea and alt text | Caption assistant verified in tests with fakes. Live inference requires configured provider. | Retain initially and review overlap once Gateway has parity. `app/Ai/Agents` |
| Stripe hosting billing | Requires paid integration for live payment processing | Retain existing self-hosted bypass. Delay changes. Cashier, billing controller and account models |
| Brand Brain, source citations, durable content strategy and editorial agent | Not implemented in target form | Add Phase 2–5. History includes removal of earlier brand columns and automation tables. |
| Lead attribution, lead magnets, design generation, multilingual repurposing pipelines | Not implemented in target form | Add after core publishing loop. Product telemetry and attribution fields serve different purposes. |
| Hosted vendor plans, asset rights and account-specific publishing scope | Unknown in runtime audit | Verify with platform test accounts and legal review at the corresponding milestone. |
