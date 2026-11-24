# Product gap analysis

Priority is relative to the founder validation loop. Complexity estimates reflect ownership changes, external access and test effort. Competitive evidence and attribution are in [Reference research](REFERENCE_RESEARCH.md).

| Product module | TryPost baseline and reference signal | Proposed work and dependencies | Priority · complexity · phase |
| --- | --- | --- | --- |
| AI Head of Content | Prompt actions and MCP. Founder OS advertises a content director. Eden shows AI planning examples. | Durable plans and approval-gated orchestration. Requires Brand Brain, time/budget controls and workflow state. | High · high · 5 |
| Brand Brain | Onboarding preferences only. Founder OS describes voice/positioning. Eden has saved context. | Add verified facts, preferences, sources, samples, corrections and tenant-scoped retrieval. | High · high · 2 |
| Content Intelligence | RSS import and ideas. Eden advertises social research and discovery. | Start with cited RSS/URL briefs, dedupe and scoring. Add creator monitoring, newsletters, Reddit and YouTube only with approved data sources. | High · high · 3, 7 |
| Content Strategy | Calendar and posting goals. Founder OS provides positioning and playbooks. | Original audience/pillar models, campaign plans, schedules and experiments. Requires Brand Brain and outcome data. | High · medium · 3, 5 |
| Creation Studio | Vue composer, media, templates and caption/idea/alt text. Eden markets custom AI editing. | Extend with grounded text, critiques, structured brief, versioning and corrections, with Laravel composer handoff. | High · high · 3 |
| Platform OS | Native destinations in TryPost, Postiz and Mixpost. Founder OS shows LinkedIn, YouTube, Instagram and X examples. | Add format rules and editorial playbooks for LinkedIn/Threads first. Add X, Instagram, YouTube, Newsletter and Blog later. | High · high · 4, 9 |
| Repurposing | Meta-source video cross-post. Founder OS describes multi-asset repurposing. | Source-to-variant lineage and true format adaptation, including transcripts, short scripts and carousel outlines. | High · medium · 6 |
| Idea Capture | Idea board, feeds and image import. Eden markets unified saves and highlights. | Retain board. Add typed intake for links, text, files, screenshots and voice via transcription. Follow with source rights, deduplication and integrations. | High · medium · 3 |
| Publishing and Distribution | Established TryPost queues, approvals, statuses and adapters. Postiz and Mixpost offer comparable infrastructure. | Retain. Add adapter capability checks, reconciliation and explicit approval binding. Composio accesses verified scopes only. | High · high · 1, 6 |
| Engagement | Notes are internal and outbound threads are provider-specific. | Add contextual recommendations and approved replies, selectively by provider. Requires API grants, auditing and attribution. | Medium · high · 7 |
| Analytics and Growth | Snapshot-based insights for supported channels. Postiz/Mixpost include metrics models. | Add measurement taxonomy, experiments, business outcomes and feedback. LinkedIn insights remain dependent on API access. | Medium · high · 7 |
| Creative and Media | Uploads, conversions, stock, Canva and library. | Retain. Add editable branded artwork, transcripts and renderers. Defer video and generative workloads subject to memory and economics. | Medium · high · 6, 9 |
| Business and Monetization | Cashier is product billing. Founder OS markets content-to-client workflows and Eden offers commerce/email. | Model business conversions, lead interests and lead magnets. Use approved CRM/newsletter endpoints later. SaaS billing is a separate Phase 9 concern. | Later · high · 9 |
