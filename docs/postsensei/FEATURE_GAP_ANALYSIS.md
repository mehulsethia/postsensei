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

## Resequencing

Superseded on November 24, 2026: the founder chose a narrower, personal-first plan (Claude through MCP, past-post import, tracked links, carousels, then video) and left Eden's commerce features out for now. See the [implementation plan](IMPLEMENTATION_PLAN.md). The module table above still describes the long-term product.
