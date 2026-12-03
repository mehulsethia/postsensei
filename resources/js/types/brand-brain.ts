/**
 * Brand Brain shapes, as the Intelligence service returns them through Laravel
 * (services/intelligence/src/contracts/v1.ts).
 */

export type EntryKind =
    | 'identity'
    | 'positioning'
    | 'biography'
    | 'expertise'
    | 'audience'
    | 'pillar'
    | 'voice'
    | 'sample'
    | 'story'
    | 'fact'
    | 'opinion'
    | 'achievement'
    | 'lexicon_use'
    | 'lexicon_avoid'
    | 'exclusion'
    | 'correction';

export type EntryStatus = 'active' | 'archived' | 'superseded';
export type Verification = 'confirmed' | 'unverified';
export type Sensitivity = 'normal' | 'private';
export type SourceType = 'user_entered' | 'imported' | 'correction';
export type TargetPlatform = 'generic' | 'linkedin' | 'threads';

export interface EntryAttributes {
    terms?: string[];
    platform?: TargetPlatform;
    source_url?: string;
}

export interface BrandEntry {
    id: string;
    entry_id: string;
    version: number;
    kind: EntryKind;
    title: string;
    body: string;
    attributes: EntryAttributes;
    status: EntryStatus;
    verification: Verification;
    sensitivity: Sensitivity;
    source_type: SourceType;
    source_reference: string | null;
    supplied_by: string;
    approved_by: string | null;
    approved_at: string | null;
    change_reason: string | null;
    supersedes_id: string | null;
    created_at: string;
}

export interface Brand {
    id: string;
    name: string;
    description: string;
    status: 'active' | 'archived';
    created_by: string;
    created_at: string;
    updated_at: string;
}

export interface BrandSummary extends Brand {
    entry_count: number;
}

export interface BrandDetail extends Brand {
    entries: BrandEntry[];
}

export interface BrandEvent {
    id: string;
    actor_id: string;
    action: 'created' | 'updated' | 'archived' | 'restored';
    details: Record<string, unknown>;
    created_at: string;
}

export interface BrandChanges {
    versions: BrandEntry[];
    events: BrandEvent[];
}

export interface ContextReference {
    entry_version_id: string;
    entry_id: string;
    version: number;
    kind: EntryKind;
    title: string;
}

export interface DraftOutput {
    content: string;
    hook: string;
    call_to_action: string | null;
    hashtags: string[];
    used_entry_ids: string[];
    rationale: string;
    needs_more_context: boolean;
    missing_context: string[];
}

export interface Generation {
    id: string;
    brand_id: string;
    status: 'reserved' | 'succeeded' | 'failed';
    task: string;
    task_version: string;
    prompt_hash: string;
    output_schema_version: string;
    provider: string;
    model: string;
    output: DraftOutput | null;
    context: ContextReference[];
    context_warnings: string[];
    usage: {
        input_tokens: number | null;
        output_tokens: number | null;
        estimated_cost_micros: number | null;
        actual_cost_micros: number | null;
        price_version: string;
    };
    attempts: number;
    latency_ms: number | null;
    error_code: string | null;
    created_at: string;
    replayed: boolean;
}

export interface UsageTotals {
    requests: number;
    input_tokens: number;
    output_tokens: number;
    estimated_cost_micros: number;
    actual_cost_micros: number | null;
}

export interface UsageSummary {
    period: { starts_at: string; ends_at: string };
    budget: {
        monthly_cost_limit_micros: number;
        monthly_request_limit: number;
        per_minute_request_limit: number;
        is_default: boolean;
    };
    used: UsageTotals & { succeeded: number; failed: number };
    by_model: Array<UsageTotals & { provider: string; model: string }>;
}

export interface KindOption {
    value: EntryKind;
    label: string;
    description: string;
    takes_terms: boolean;
    requires_terms: boolean;
}

export interface Option<T extends string = string> {
    value: T;
    label: string;
}

/** A content framework a draft can follow (App\Enums\Intelligence\Framework). */
export interface FrameworkOption extends Option {
    steps: string[];
    best_for: string;
}

export interface BrandBrainOptions {
    kinds: KindOption[];
    objectives: Option[];
    platforms: Option<TargetPlatform>[];
    lengths: Option[];
    frameworks: FrameworkOption[];
}

export interface BrandBrainPageProps {
    unavailable: boolean;
    brands: BrandSummary[];
    brand: BrandDetail | null;
    changes: BrandChanges | null;
    generations: Generation[];
    usage: UsageSummary | null;
    people: Record<string, string>;
    can: { manage: boolean; generate: boolean };
    options: BrandBrainOptions;
}

/** A section of the Brand Brain page: a heading over the kinds it groups. */
export interface KindGroup {
    key: string;
    title: string;
    description: string;
    kinds: EntryKind[];
}
