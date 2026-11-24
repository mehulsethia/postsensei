# Product specification

## First usable loop

1. A workspace member records a confirmed fact, writing sample or idea, or imports past posts and saved sources, and can inspect and correct each one's source.
2. The system proposes a LinkedIn post and a distinct Threads treatment from the same source, with a rationale, references and a versioned editable draft.
3. The founder reviews or rejects the drafts. Suggestions keep their input IDs and the user's corrections for later evaluation.
4. An approved revision can be handed to the existing composer. External execution requires an eligible destination and an application policy decision. A user can pause automation and inspect every attempted transition.
5. Where provider permissions allow, performance observations attach to the original asset, feed back into the Brand Brain and propose a follow-up experiment.
6. Links in published posts carry tracking, so clicks and leads can be traced back to the post and pillar that produced them.

The local release builds this loop progressively. Phase 2 delivered step 1 (manual entries) and a fixture version of step 2. [Implementation plan](IMPLEMENTATION_PLAN.md)

## Modules

| Layer | Module | Scope |
| --- | --- | --- |
| Brand Brain | Brand Brain | Versioned facts, stories, voice samples, pillars, audience, offers, goals and exclusions per brand, with provenance and a Private flag. Imported post history as voice and topic evidence. |
| Research | Library and capture | Saved links, articles, video transcripts, highlights, files, swipe files and research boards, each with source, capture time and usage rights. |
| Research | Content intelligence | Cited briefs from approved feeds, URLs and creators; deduplication; trend and opportunity scoring against the Brand Brain. |
| Strategy | Strategy and Head of Content | Audience and offer models, pillars, campaigns, a weekly plan and calendar, and recommendations with a stated reason, run as approval-gated workflows. |
| Production | Creation studio | Grounded drafts in the user's voice, critiques, targeted regeneration, versions and corrections, handed to the composer. |
| Production | Repurposing | One source to many native assets (posts, threads, carousels, scripts, newsletters) with lineage back to the source. |
| Distribution | Publishing | Inherited TryPost queues, approvals, statuses and adapters, with approvals bound to exact content and destination. |
| Learning | Analytics and feedback | Normalized metrics, content grading, experiments and feedback written to the Brand Brain with provenance. Unknown metrics stay unknown. |
| Monetization | Audience and revenue | Tracked links, lead magnets, newsletter and list growth through approved integrations, offers and attribution of leads and revenue to content. Native products later. |

## Core rules

- Workspaces own content, brand assets and publication rights. Each intelligence object belongs to a brand within that workspace.
- Record URL or internal source, capture time, evidence, usage rights and the author of consequential edits. Research claims point back to evidence. Personal stories come only from explicit user input.
- Distinguish plans, editable assets, approved revisions, publication intents and provider receipts. A substantive change requires a new approved revision.
- Store deduplication keys, run budgets, job outcomes and human decisions. Retry only with knowledge of the previous outcome or a provider contract that supports idempotency.
- Content marked Private never reaches a model. What may leave the machine is a user setting, decided before any real provider is used.
- Later modules ship only after earlier exit criteria are verified. See the [gap analysis](FEATURE_GAP_ANALYSIS.md).
