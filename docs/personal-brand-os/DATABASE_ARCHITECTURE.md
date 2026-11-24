# Database architecture and ownership

| Data | Existing evidence and ownership |
| --- | --- |
| Account and user | `accounts` owns billing/plan and workspaces. `users` stores account, current workspace, preferences and login identities. `plans`, `subscriptions` and `subscription_items` support Cashier. Laravel owns these rows. |
| Workspaces and role model | `workspaces.account_id` and owner column `user_id`. `user_workspace` grants membership, administrative rights and approval requirements. `workspace_invites` drives invitations. Read models use workspace filters and policies. |
| Credentials | `social_accounts` binds provider identity and encrypted access/refresh fields to a workspace. `media_source_connections` binds encrypted tokens to a user. `oauth_*` tables carry Passport grants and workspace binding with app-specific models. |
| Content and scheduling | `posts` carries workspace, social account, publication state, content, schedule and retry time, external IDs and content origin. `post_group_id` associates channel variations. October 8 migrations backfilled destination rows and dropped `post_platforms`. Captions, notes, labels, templates, signatures, ideas and feeds use separate supporting tables. |
| Media | `medias` binds asset metadata to the workspace and owner. Owner model includes post, idea, RSS item, user avatar and temporary uploads. Storage is local or S3-compatible. |
| Publication analytics | `analytics_publications`, `analytics_account_daily_snapshots`, `analytics_publication_daily_snapshots`, `analytics_sync_states`. Provider data may arrive asynchronously and has network-specific identity, coverage and retained history. |
| Queue, events and hooks | Redis for runtime jobs/cache/locks; `jobs`, `job_batches`, `failed_jobs` support configured Laravel backends. `webhooks` and `webhook_logs` track delivery. No full editorial audit ledger was found. |

Evidence in [migrations](../../database/migrations), [models](../../app/Models), [policies](../../app/Policies), [database configuration](../../config/database.php) and [inherited workflows](CURRENT_ARCHITECTURE.md).

## Proposed co-existence

Laravel grants a dedicated database role to its application-owned schema. Node receives permissions only for its own schema. Node writes `brands`, sources, fact/preference revisions, artifacts and asset lineage, decisions, policy snapshots, workflow jobs and AI usage. Every applicable table carries workspace and brand identifiers, with composite checks or keys to prevent cross-tenant references. Resolve Laravel object references by API/contract and immutable IDs. Service authorization precedes any query. Consider database RLS for Node as defense in depth after its tenant context and migration tooling are tested.

Create side-specific outbox/inbox records for asynchronous handoff. Dedupe receipts by event ID and version. Preserve event ordering per asset only where required. Track tombstones and complete a tenant purge across both ownership domains, backup lifecycle and vendors. Provide export that joins only user-authorized domain projections. Separate physical databases when backup, residency, performance or availability requirements justify the extra synchronization burden. Keep the same single-writer and event model through that transition.
