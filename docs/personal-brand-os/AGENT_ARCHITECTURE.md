# Agent and workflow architecture

The Head of Content is a persistent workflow coordinator with a task catalog and narrow capabilities. It plans and critiques through structured calls. Application policy controls permissions and external effects.

| Responsibility | Initial execution model |
| --- | --- |
| Brand Strategist, Content Strategist, Growth Analyst and Experiment Manager | Versioned prompt skills plus validated output schemas for strategy, calendar proposals, hypotheses and interpretation. Deterministic metric aggregates and experiment assignment. |
| Research Analyst, Trend Scout and Fact Checker | Scheduled fetch and scoring jobs with allowlisted tools. Structured extraction and citation checks against source IDs. Flag insufficient evidence for review. |
| Copywriter, Storytelling Specialist, Platform Specialist and Editorial Reviewer | Bounded draft, adapt and critique steps, with schema and format validation and retrieval of approved stories. Request human review where facts or tone are uncertain. |
| Creative Director and Repurposing Specialist | Structured briefs and format-specific variants. Deterministic rendering where practical. Queue transcription or rendering only when selected. |
| Publishing Coordinator | Deterministic policy, schedule and dispatch checks, then a command to Laravel. Model can propose times and channels. |
| Engagement Manager | Read eligible events, propose responses and route to approval. Application policy governs scope and frequency. |

Persist `queued → running → needs_review → approved → dispatched → completed`, with failed, cancelled, stale and uncertain states. Record one immutable decision per consequential transition and save input/output revisions, prerequisite IDs, attempt count, lease, retry deadline and cost reservation. Workers claim by transaction and renew a lease. A restart recovers expired work. Repeated deliveries dedupe by logical operation. Use a durable outbox for external handoffs. An unknown remote receipt enters reconciliation. Put spent retries into a reviewable terminal queue rather than blindly replaying.

Use deterministic checks for state, approval validity, dates, platform constraints, quotas and tenant boundaries. At most a bounded number of calls per run, with explicit token, money, action and time limits. Allow a configured model chain only within the run's data policy. Failures, pause and user cancellation keep completed artifacts and revoke the ability to claim new side effects. Recheck the pause state before dispatch.

| Level | Permission boundary |
| --- | --- |
| 1 · Copilot | User starts every run and explicitly approves external actions. Default. |
| 2 · Proactive Assistant | Scheduled research, recommendations and drafts within agreed scopes. External actions still need approval. |
| 3 · Managed Autonomy | Plan, draft and propose schedules automatically. Publishing needs approval tied to revision and destination. |
| 4 · Controlled Autopilot | Explicit opt-in to a strategy and narrowly budgeted publication policy, with kill switch and review thresholds. |
| 5 · Autonomous Head of Content | Repeated research, plan, distribution and feedback across approved scopes. Requires audited recovery, editorial acceptance metrics and tested safeguards before release. |

Workflow state lives in the application database. Jobs execute resumable units. Specialist names describe responsibilities rather than separate resident services.
