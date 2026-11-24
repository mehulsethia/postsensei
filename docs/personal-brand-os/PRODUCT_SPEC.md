# Product specification

## First usable loop

1. A workspace member records a confirmed fact, writing sample or idea and can inspect and correct its source.
2. The system proposes a LinkedIn post and a distinct Threads treatment from the same source, with a rationale, references and a versioned editable draft.
3. The founder reviews or rejects the drafts. Suggestions retain the input IDs and user corrections for later evaluation.
4. An approved revision can be handed to the existing composer. External execution requires a separate eligible destination and application policy decision. A user can pause automation and inspect every attempted transition.
5. Where provider permissions allow, attach performance observations to the original asset and propose a follow-up experiment.

The first local release starts with a narrower prerequisite, an isolated working baseline with a fake provider. The implementation phases add the loop progressively. [Implementation plan](IMPLEMENTATION_PLAN.md)

## Core rules

- Workspaces own content, brand assets and publication rights. Associate each new intelligence object with a brand within that workspace.
- Record URL or internal source, capture time, evidence, usage rights and author of consequential edits. Research claims must point back to evidence. Approved personal stories come from explicit user input.
- Distinguish plans, editable assets, approved revisions, publication intents and actual provider receipts. A new approved revision is required after substantive changes.
- Store deduplication keys, run budgets, job outcomes and human decisions. Retry only with knowledge of the previous outcome or a provider contract that supports idempotency.
- Later releases add the remaining modules listed in the [gap analysis](FEATURE_GAP_ANALYSIS.md), after earlier exit criteria are verified.
