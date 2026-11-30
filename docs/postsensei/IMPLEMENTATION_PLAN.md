# Implementation roadmap

Proceed by explicit milestone approval. On November 24, 2026 the founder replaced the Phase 3–9 roadmap with the plan below, shaped by what helps them personally first. Its key choices: AI runs in the founder's own Claude subscription through MCP, not paid API calls (decision 018); Eden's creator-commerce features (storefronts, email lists, products) are out of scope for now.

| Phase | Objective | Status |
| --- | --- | --- |
| 0 · Audit | Baseline, licensing, architecture and evidence. | Done |
| 1 · Local foundation | Herd runtime, isolated databases, workers, publishing fixture. | Done |
| 2 · Intelligence foundation | Brand Brain, Intelligence service, fixture AI Gateway, grounded draft workflow. | Done |
| 3 · Claude through MCP | Claude reads the Brand Brain (`get-brand-context-tool`), the network playbooks (LinkedIn, Threads, X), writes and repurposes posts in the user's voice, saves drafts and new Brand Brain entries. Prompts `write-post` and `repurpose-post`. Local only, Claude first. | Implemented, awaiting review ([write-up](PHASE_3_6_IMPLEMENTATION.md)) |
| 4 · Past posts into the Brand Brain | Threads through its API; LinkedIn through the member data export; X through its archive. Imported posts become writing samples with their metrics. | Next, awaiting approval |
| 5 · Learning loop | Tracked short links with UTM tags on published posts; clicks and leads per post, pillar and hook; "what works" fed back into the Brand Brain. | Planned |
| 6 · Carousels | Templates (layout, size, colors, type, author line); any text into slides; PDF for LinkedIn, PNG slides elsewhere, rendered by headless Chrome; in the app and as `create-carousel-tool` for Claude. | Implemented, awaiting review ([write-up](PHASE_3_6_IMPLEMENTATION.md)) |
| 7 · Video | Video from text and templates, powered by Claude. | Waiting on the founder's brief |
| 8 · Workspace experience | Inspired by Mixpost's UX, built as our own code (its Pro edition is proprietary): **Home** (what needs you today, runway, this week, best time, reuse a winner), **Queue** as a fourth Publish view across all channels, **Media** as a Create tab (folders, favourites, search, alt text, where each file is used), **Insights → What works** (results by pillar, hook, format and hashtag; the Phase 5 learning loop's first surface) and **Inbox** (comments and replies per network, triaged, answered with Claude in your voice). Approved November 24, 2026; thorough testing waits for the founder's real channels. | Implemented, awaiting real-channel testing ([write-up](MILESTONE_8_IMPLEMENTATION.md)) |
| Later | An API key for unattended background work (decision 006), the Head of Content weekly planner, more networks, ChatGPT and remote access, SaaS packaging (translation, billing). | Not scheduled |

Every phase keeps the standing rules: workspace isolation, approval before external writes, no publishing to real accounts without separate authorization, focused regression tests, results recorded in [Progress](PROGRESS.md).

## Sidebar after milestone 8

```
Home            what needs you today, and how you are doing
Create          Ideas · Brand Brain · Templates · Carousels · Feeds · Media
Publish         List · Calendar · Board · Queue (all channels)
Inbox           comments and replies, answered in your voice
Insights        Overview · What works · per-channel insights
Repurpose
```

The order follows the product's loop: plan, create, publish, engage, learn. Queue and Media are views of existing areas, not new sidebar items. Competitor analytics are left out: networks do not give apps other accounts' data.
