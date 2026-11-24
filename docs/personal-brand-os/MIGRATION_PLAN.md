# Incremental migration plan

Use Laravel as the source of truth for auth, workspaces, composer, connection credentials and publication execution. Stabilize a local baseline, then add intelligence without redirecting user traffic away from inherited workflows.

1. Document observable contracts, including approval and recurrence, cancellation, local time with daylight saving transitions, retries, hidden token fields, media ownership and per-platform lifecycle. Add targeted fakes and contract tests when replacement begins.
2. Introduce Node behind an internal versioned protocol. Give it its own schema and independent deployment lifecycle. Start with reads and an explicit draft handoff. Use one writer for any database entity.
3. Populate derived state through a single producer and idempotent replay. Track watermarks. Test restores and event ordering. Compare shadow decisions without causing publication.
4. Move a capability using per-workspace routing only after comparison and rollback evidence. Test staged behavior and grant rollback authority to the owner. Drain incompatible jobs or version their payloads. Keep old read paths available for a bounded transition.
5. Retire routes/workers/data only after measured parity, no active consumers, reconciled receipts, data retention review and an operational rollback period. Do not migrate billing or login on the critical path for brand intelligence.

Preconditions for migrating publishing include known-outcome reconciliation, cross-tenant denial, approval fidelity, queue cancellation, retry budget, media parity and a rehearsal for interrupted writes. Database schema changes should be expand/contract. A rollback cannot undo a remote post. Keep its receipt in both projections before switching ownership. [Target architecture](TARGET_ARCHITECTURE.md)
