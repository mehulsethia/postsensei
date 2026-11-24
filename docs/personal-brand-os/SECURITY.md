# Security and privacy

| Boundary | Inherited protections | Design and verification requirements |
| --- | --- | --- |
| Identity | Session auth, CSRF middleware, email verification/rate limits and Passport token types | Retain Laravel identity. Bind service messages to actor, audience, scopes, workspace, short expiry and request ID. Test revocation and role change mid-run. |
| Tenant | Workspace policy/membership, current workspace and token-bound workspace, private broadcast membership | Verify tenant in each model read/write and import/tool callback. Prove mismatched IDs fail closed across API, queued jobs, media and provider callbacks. Audit role and access changes. |
| Secrets | Encrypted Eloquent credentials, hidden serialized fields, Passport keys and redaction | Use dedicated keys by environment, encrypted backups and rotation. Store provider references where possible. Review redaction in raw response/error snapshots, jobs, logs and prompt traces. |
| Ingestion and outbound HTTP | `SafeHttpFetcher`, signed media upload, destination validation and size/rate limits | Credentials stay out of untrusted content. Allowlist protocols and services, check redirects, bound size/time, isolate parsers, validate evidence claims. Fetched text and tool responses cannot change policy or instructions. |
| External writes | Platform validation, action policy, approval and publishing state | Bind approval to revision hash, workspace, destination, actor and time window, revalidate at execution, log actor/intent/outcome. Treat an ambiguous write as unknown for reconciliation. Disable publishing by default for new AI workflows. |
| AI data | Existing AI calls use configured providers | Honor restricted source flags, permitted regions, model/provider retention choices and per-brand sharing permission. Filter external model fallback by privacy policy and cap cost. |
| Hosted operations | Production Docker entrypoint, locks, failed jobs and application logs | Isolate web, workers and data services. Restrict keys and data plane access. Encrypt backups, test restore, alert on oldest jobs and lost receipts. Keep templates and customer data exportable and deletable. |

Use structured audit records with actor, tenant, resource, action, revision, permission decision and outcome. Retention and personal data access are product decisions. Do not turn on upstream telemetry by default. Use staged providers and synthetic content for security and failure-path tests.

## Phase 1 enforcement

Open signup has a separate local-only opt-in. The simulated channel requires its own flag in local or testing and uses a reserved LinkedIn identity, a dummy credential and a local receipt. A worker encountering a marked account with the fixture disabled returns a failure before any native publisher can run. Verification and token refresh also intercept marked identities. Keep Herd and Reverb bound to loopback when using the local flags.

Publication jobs reload state and decline a draft, pending approval or settled post. The destination account must match the stored workspace and platform before publication. Approval continues to run through `PostApproval` and the actor's workspace permissions. A requester editing an approved scheduled post can return it to pending approval. Workspace and post broadcast channels check membership.

An ambiguous fixture result becomes Pending review. It can only be confirmed by its expected local receipt, and the replayed publish job leaves that state alone. This demonstrates reconciliation for the fixture. External providers retain their own delivery semantics and may require additional safeguards.

Local media previews retain the existing stored path. Unsigned local reads require an authenticated session, an allowed MIME type, and a media row in the current workspace. For post-owned media, the existing post visibility policy also applies. This includes pending-approval restrictions. Guests and other workspaces receive 404. Valid temporary signed URLs still go through Laravel's existing file-serving behavior.
