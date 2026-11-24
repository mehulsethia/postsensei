# Transitional and target architecture

The founder accepted Laravel, Vue/Inertia, PostgreSQL, Redis/Horizon and Reverb/Echo for the transitional architecture. Add one strict TypeScript service when the local baseline is accepted and the first Brand Brain workflow needs it. Node owns intelligence artifacts and run decisions. Laravel owns identity and all external publication execution. The browser continues through Laravel initially, including authorization and editing.

```mermaid
flowchart LR
    User["Founder / reviewer"] --> Vue["Vue editor and review"]
    Vue --> Laravel["Laravel identity and publishing"]
    Laravel -->|"Authenticated job / draft contract"| Node["Node intelligence service"]
    Laravel --> Legacy[("Laravel-owned tables")]
    Node --> Brain[("Intelligence schema")]
    Node --> AI["Gateway → approved providers"]
    Node --> Research["Approved research and ingestion"]
    Laravel -->|"Approved version + publish intent"| Workers["Horizon / provider adapters"]
    Workers --> Native["Native APIs"]
    Workers --> Composio["Composio"]
    Workers -->|"Receipts and eligible metrics"| Laravel
```

**Phase 2 status (November 24, 2026).** The intelligence service, its schema and role, the versioned contract v1, the fixture AI Gateway and the grounded draft workflow are built and validated locally. Built as designed: one Fastify service, one PostgreSQL server with separate schemas and roles, short-lived assertions, no Node access to publishing. Deviations: generation runs in the request rather than in a worker, migrations are plain SQL rather than an ORM, and row-level security is deferred. [Phase 2 implementation](PHASE_2_IMPLEMENTATION.md#deviations-from-the-phase-0-design)

## Contracts and deployment units

Laravel derives tenant and membership from its session and issues a short-lived audience-bound assertion for internal calls. Include actor, workspace, brand, purpose/scopes, request ID and expiry. Authenticate workloads independently and authorize user-initiated writes in the system that owns the resource. A draft handoff includes source IDs, validated text/media references and an idempotency key. Laravel stores its own post ID and emits a durable receipt/outbox record. Consume it idempotently and reconcile discrepancies. Keep stable user/workspace identifiers across services.

Keep the inherited Laravel application in Phase 1. In Phase 2, evaluate the existing Laravel AI and MCP capabilities, then introduce one intelligence service for Brand Brain, the AI Gateway and a grounded content workflow. Run one PostgreSQL server with separate schemas and roles. Add a private persistent Node worker as needed. Let Laravel serve the first review pages and use its ordinary realtime mechanisms. Node never receives unrestricted MCP publishing tools. Long term, move modules only when there is a clear operational or product benefit and verified parity. Both systems can remain in production if the boundary is serving its purpose.

| Choice | Recommendation and conditions to revisit |
| --- | --- |
| Node / web framework | Use supported Node with strict TypeScript. Begin with one Fastify boundary if an HTTP server is needed. NestJS adds convention and DI when team size or complexity warrants it. Next.js would duplicate the current web, session and rendering layers. |
| Relational storage | PostgreSQL matches the current examples and allows a clean schema split. MySQL remains a tested upstream compatibility target. SQLite is appropriate only for isolated fixtures or a separately validated local subset. If Node needs SQL mapping after contract validation, prefer a migration model the team can inspect, such as Drizzle. Prisma is an alternative if schema tooling saves sufficient work. |
| Retrieval | Start with metadata and full-text search. Consider pgvector after a retrieval evaluation demonstrates a benefit. Avoid a separate vector service initially. |
| Job execution | Use Laravel scheduling/Horizon for inherited work. Use durable PostgreSQL job/run records for initial intelligence and a bounded worker. Consider BullMQ when Node has a measured need for independent queue scaling. Temporal, LangGraph and Mastra can help more complex workflows once replay, branching and operational overhead justify them. |
| UI updates | Keep Reverb/Echo for existing views. SSE is a candidate for one-way AI progress or generation later. Socket.IO adds a second realtime transport without an initial use case. |
| Delivery and storage | Host-native local services and private disk first. Compose packages hosted topology. Use S3-compatible storage when workers run across hosts or provider media retrieval requires public reachability through controlled signed URLs. |
| Telemetry | Correlated structured logs and counters first. Add OpenTelemetry export when tracing across Laravel, Node, provider calls and queues needs centralized analysis. Avoid raw prompts/tokens in traces. |

See [agent state and retries](AGENT_ARCHITECTURE.md), [data ownership](DATABASE_ARCHITECTURE.md) and [release gates](MIGRATION_PLAN.md).
