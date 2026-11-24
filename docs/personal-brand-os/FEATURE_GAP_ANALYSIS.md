# Product gap analysis

Priority is relative to the founder validation loop. Complexity reflects ownership changes, external access and test effort. Phase numbers are the approved [implementation plan](IMPLEMENTATION_PLAN.md); the proposed column follows the resequencing below. Competitive evidence is in [Reference research](REFERENCE_RESEARCH.md).

| Product module | Baseline and reference signal | Proposed work and dependencies | Priority · complexity | Plan phase → proposed |
| --- | --- | --- | --- | --- |
| Brand Brain | Phase 2 built versioned manual entries with provenance and Private. Founder OS describes voice and positioning. Eden has saved context. | Import past LinkedIn and Threads posts as voice samples and topic history. Voice evaluation set. Feedback from analytics. | High · high | 2 → 2.5, 3 |
| AI provider | Fixture provider only; synchronous with a 20-second deadline. | One approved adapter (decision 006), a generation worker and a measured voice score. | High · medium | 2 → 2.5 |
| Library and capture | Idea board, RSS feeds and image import. Eden markets unified saves, highlights, swipe files and boards. | Typed intake for links, text, files, video transcripts and highlights; swipe files and research boards; source rights and dedupe. Possible embeddings (pgvector needs approval). | High · high | 3 → 3 |
| Content intelligence | RSS import and ideas. Eden advertises discovery and creator research. | Cited briefs and opportunity scoring against the Brand Brain. Creator, newsletter, Reddit and YouTube sources only with approved data access. | High · high | 3, 7 → 3, 6 |
| Creation studio | Vue composer, media, templates, caption, idea and alt-text AI. | Grounded drafts, critiques, structured briefs, versions and corrections, handoff to the composer. | High · high | 3 → 3 |
| Platform playbooks | Native destinations. Founder OS shows LinkedIn, YouTube, Instagram and X examples. | LinkedIn and Threads format rules, validators and previews first; X, Instagram, YouTube, newsletter and blog later. | High · high | 4, 9 → 4, 9 |
| Strategy and Head of Content | Calendar and posting goals. Founder OS sells positioning, pillars and an AI content director. | Audience and offer models, pillars, weekly plan, calendar, approval-gated orchestration with budgets. | High · high | 5 → 5 |
| Repurposing | Meta-source video cross-post. Founder OS describes multi-asset repurposing. | Source-to-variant lineage; transcripts, threads, carousel outlines, short scripts, newsletter sections. | High · medium | 6 → 4, 6 |
| Publishing and distribution | Established TryPost queues, approvals, statuses and adapters. | Retain. Adapter capability checks, reconciliation and approval binding. Composio only for verified scopes. | High · high | 1, 6 → 1, 7 |
| Analytics and learning loop | Snapshot insights for supported channels. LinkedIn personal analytics depend on API access. | Measurement taxonomy, content grading, experiments and feedback written to the Brand Brain. | High · high | 7 → 6 |
| Outcome tracking | None beyond PostHog product analytics. | Tracked short links with UTM tags on published posts, clicks and leads attributed to post and pillar. Needs no network grant. | High · low | 9 → 6 |
| Engagement | Internal notes; provider-specific outbound threads. | Contextual reply suggestions and approved replies per provider. Requires grants, audit and attribution. | Medium · high | 7 → 8 |
| Audience growth and monetization | Cashier is product billing only. Eden offers email and commerce; Founder OS markets content-to-client systems. | Integrate an email platform first (list growth, lead magnets, landing pages), offers in the Brand Brain, lead and revenue attribution. Native products and payments later. | Medium · high | 9 → 7 |
| Creative and media | Uploads, conversions, stock, Canva and library. | Branded artwork, carousels, transcripts and renderers. Video and generative workloads deferred for memory and cost. | Medium · high | 6, 9 → 6, 9 |
| SaaS readiness | English-only Brand Brain (decision 010), single founder workspace. | Translation of all 16 locales, entitlements, export and deletion, billing tiers. | Later · high | 9 → 9 |

## Proposed resequencing

Proposed November 24, 2026 to match the widened [vision](PRODUCT_VISION.md). Not approved; the implementation plan is unchanged until the founder approves it.

| Proposed phase | Scope | Why |
| --- | --- | --- |
| 2.5 · Real model and evaluation | One approved provider adapter, generation worker, voice evaluation set from 20 to 30 real past posts. | Voice quality, the core differentiator, cannot be judged on the fixture provider. |
| 3 · Library, capture and studio | Eden-style library and swipe files, past-post import into the Brand Brain, cited briefs, studio editing. | "It knows what you've written" needs the corpus before strategy can use it. |
| 4 · LinkedIn and Threads | Playbooks, validators, previews and first repurposing (one source, two native drafts). | Unchanged first platforms. |
| 5 · Head of Content | Pillars, audience and offer models, weekly plan and calendar, approval-gated runs. | Unchanged. |
| 6 · Learning loop and outcomes | Analytics feedback into the Brand Brain, content grading, tracked links and lead attribution. | Moved earlier from 7: the learning loop is the differentiator, and tracked links work without network grants. |
| 7 · Monetization MVP | Email platform integration, lead magnets and landing pages, offer and revenue attribution. | Moved earlier from 9, integration first, native products later. |
| 8 · Composio, engagement and controlled autonomy | Adapters, reply suggestions, L3 and L4 pilots with opt-in scopes. | Combines the old Phases 6 and 7 publishing and autonomy work. |
| 9 · Platform expansion and SaaS | Further networks, creative rendering, translation, entitlements and billing. | Unchanged. Selective migration (old Phase 8) runs alongside whenever measured benefit justifies it. |
