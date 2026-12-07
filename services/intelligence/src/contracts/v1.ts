/**
 * Intelligence service contract, version 1.
 *
 * Every request body Laravel may send and every response the service returns is defined
 * here. Breaking changes go into a v2 module served under /v2 while /v1 keeps working.
 * `npm run contract:export` writes these schemas to contracts/v1.json, which the Laravel
 * test suite reads to keep its enums and request builders in step.
 */
import { z } from 'zod';

export const CONTRACT_VERSION = 1;

export const ABILITIES = ['brand.read', 'brand.write', 'draft.generate', 'budget.manage', 'context.export', 'workspace.purge'] as const;
export type Ability = (typeof ABILITIES)[number];

export const ENTRY_KINDS = [
    'identity',
    'positioning',
    'biography',
    'expertise',
    'audience',
    'pillar',
    'voice',
    'sample',
    'story',
    'fact',
    'opinion',
    'achievement',
    'lexicon_use',
    'lexicon_avoid',
    'exclusion',
    'correction',
] as const;
export type EntryKind = (typeof ENTRY_KINDS)[number];

/** Kinds whose `attributes.terms` list is required: the terms are what they mean. */
export const TERM_LIST_KINDS: readonly EntryKind[] = ['lexicon_use', 'lexicon_avoid'];

export const ENTRY_STATUSES = ['active', 'archived', 'superseded'] as const;
export const VERIFICATIONS = ['confirmed', 'unverified'] as const;
export const SENSITIVITIES = ['normal', 'private'] as const;
export const SOURCE_TYPES = ['user_entered', 'imported', 'correction'] as const;
export const BRAND_STATUSES = ['active', 'archived'] as const;

export const OBJECTIVES = ['educate', 'share_story', 'opinion', 'announce', 'engage'] as const;
export const TARGET_PLATFORMS = ['generic', 'linkedin', 'threads'] as const;
export const LENGTHS = ['short', 'medium', 'long'] as const;

/**
 * Content frameworks a draft can follow. Each step names one part of the post, in order.
 * English only, like every PostSensei feature (DECISIONS.md 017). Laravel mirrors them in
 * App\Enums\Intelligence\Framework; IntelligenceContractTest keeps the two equal.
 */
export const FRAMEWORK_DEFINITIONS = [
    { key: 'aida', name: 'AIDA', steps: ['Attention', 'Interest', 'Desire', 'Action'], best_for: 'Moving the reader to act on something.' },
    { key: 'pas', name: 'PAS', steps: ['Problem', 'Agitate', 'Solution'], best_for: 'A pain your audience feels, and the way out.' },
    { key: 'bab', name: 'Before-After-Bridge', steps: ['Before', 'After', 'Bridge'], best_for: 'Showing a transformation and how to get there.' },
    { key: 'star', name: 'STAR', steps: ['Situation', 'Task', 'Action', 'Result'], best_for: 'A story of something you did and how it turned out.' },
    { key: 'fab', name: 'FAB', steps: ['Features', 'Advantages', 'Benefits'], best_for: 'Explaining a product, tool or offer.' },
    { key: 'hero', name: 'HERO', steps: ['Hook', 'Explanation', 'Result', 'Offer'], best_for: 'Teaching something and ending with an offer.' },
    { key: 'scqa', name: 'SCQA', steps: ['Situation', 'Complication', 'Question', 'Answer'], best_for: 'Explaining a problem and its answer clearly.' },
    { key: 'hear', name: 'HEAR', steps: ['Hook', 'Example', 'Analysis', 'Recommendation'], best_for: 'Breaking down an example and what to learn from it.' },
    { key: 'prep', name: 'PREP', steps: ['Point', 'Reason', 'Example', 'Point'], best_for: 'Making one argument stick.' },
    { key: 'cars', name: 'CARS', steps: ['Context', 'Action', 'Result', 'Significance'], best_for: 'Sharing a result and why it matters.' },
    {
        key: 'quest',
        name: 'QUEST',
        steps: ['Qualify', 'Understand', 'Educate', 'Stimulate', 'Transition'],
        best_for: 'Speaking to one audience and moving them to a next step.',
    },
    { key: 'sds', name: 'SDS', steps: ['Situation', 'Diagnosis', 'Solution'], best_for: 'Diagnosing a common mistake and fixing it.' },
] as const;

export const FRAMEWORKS = ['aida', 'pas', 'bab', 'star', 'fab', 'hero', 'scqa', 'hear', 'prep', 'cars', 'quest', 'sds'] as const;
export type Framework = (typeof FRAMEWORKS)[number];

/** Where a source post came from. `manual` is text the user pasted or read from a screenshot. */
export const SOURCE_NETWORKS = [
    'x',
    'linkedin',
    'instagram',
    'threads',
    'facebook',
    'tiktok',
    'youtube',
    'bluesky',
    'mastodon',
    'pinterest',
    'web',
    'manual',
] as const;

/**
 * How a draft uses a source post: `replicate` writes the same idea in the brand's voice,
 * `own_take` builds on the user's own insight, `angle` follows one angle the user picked.
 */
export const REMIX_MODES = ['replicate', 'own_take', 'angle'] as const;

const id = z.uuid();
const text = (max: number) => z.string().trim().max(max);
const requiredText = (max: number) => z.string().trim().min(1).max(max);
const httpUrl = z.url({ protocol: /^https?$/, hostname: z.regexes.domain }).max(2000);
const term = z.string().trim().min(1).max(80);

const emptyToNull = (value: string | null): string | null => {
    if (value === '') {
        return null;
    }

    return value;
};

/** Optional free text where a blank value means "none". */
const optionalText = (max: number) => text(max).nullable().default(null).transform(emptyToNull);

export const entryAttributesSchema = z
    .object({
        terms: z.array(term).max(50).optional(),
        platform: z.enum(TARGET_PLATFORMS).optional(),
        source_url: httpUrl.optional(),
    })
    .strict();
export type EntryAttributes = z.infer<typeof entryAttributesSchema>;

const entryFields = {
    title: requiredText(200),
    body: text(20000).default(''),
    attributes: entryAttributesSchema.default({}),
    verification: z.enum(VERIFICATIONS).default('confirmed'),
    sensitivity: z.enum(SENSITIVITIES).default('normal'),
    source_reference: optionalText(2000),
};

const requireTermsForKind = (value: { kind: EntryKind; attributes: EntryAttributes }, ctx: z.RefinementCtx): void => {
    if (TERM_LIST_KINDS.includes(value.kind) && (value.attributes.terms ?? []).length === 0) {
        ctx.addIssue({ code: 'custom', path: ['attributes', 'terms'], message: 'Add at least one word or phrase.' });
    }
};

// ---- Requests ---------------------------------------------------------------------------

export const createBrandRequest = z.object({ name: requiredText(120), description: text(2000).default('') }).strict();

export const updateBrandRequest = z
    .object({ name: requiredText(120).optional(), description: text(2000).optional(), status: z.enum(BRAND_STATUSES).optional() })
    .strict()
    .refine((value) => Object.keys(value).length > 0, { message: 'Nothing to update.' });

export const createEntryRequest = z
    .object({ kind: z.enum(ENTRY_KINDS), ...entryFields })
    .strict()
    .superRefine(requireTermsForKind);

/** A new version of an existing entry. The kind never changes across versions. */
export const reviseEntryRequest = z
    .object({
        ...entryFields,
        expected_version: z.number().int().min(1),
        change_reason: optionalText(1000),
        is_correction: z.boolean().default(false),
    })
    .strict()
    .refine((value) => !value.is_correction || value.change_reason !== null, {
        path: ['change_reason'],
        message: 'Say what the correction fixes.',
    });

export const changeEntryStatusRequest = z
    .object({
        status: z.enum(['active', 'archived']),
        expected_version: z.number().int().min(1),
        change_reason: optionalText(1000),
    })
    .strict();

/** A post someone else published that a draft takes inspiration from. Its text is untrusted. */
export const sourcePostSchema = z
    .object({
        network: z.enum(SOURCE_NETWORKS),
        url: z.url().max(2000).nullable().default(null),
        author_name: text(200).default(''),
        author_handle: text(200).default(''),
        text: requiredText(10000),
        media_notes: text(2000).default(''),
    })
    .strict();

export const generateDraftRequest = z
    .object({
        brand_id: id,
        idempotency_key: z.string().regex(/^[A-Za-z0-9_-]{8,100}$/),
        objective: z.enum(OBJECTIVES),
        pillar_entry_id: id.nullable().default(null),
        topic: text(2000).default(''),
        instructions: text(2000).default(''),
        platform: z.enum(TARGET_PLATFORMS).default('generic'),
        length: z.enum(LENGTHS).default('medium'),
        framework: z.enum(FRAMEWORKS).nullable().default(null),
        source: sourcePostSchema.nullable().default(null),
        mode: z.enum(REMIX_MODES).nullable().default(null),
        take: text(2000).default(''),
        angle: text(1000).default(''),
    })
    .strict()
    .superRefine((request, issue) => {
        if (request.source === null && request.topic.length < 3) {
            issue.addIssue({ code: 'custom', path: ['topic'], message: 'A topic of at least 3 characters is required without a source post.' });
        }

        if (request.source !== null && request.mode === null) {
            issue.addIssue({ code: 'custom', path: ['mode'], message: 'Choose how to use the source post.' });
        }

        if (request.source === null && request.mode !== null) {
            issue.addIssue({ code: 'custom', path: ['mode'], message: 'A mode needs a source post.' });
        }

        if (request.mode === 'own_take' && request.take.length < 3) {
            issue.addIssue({ code: 'custom', path: ['take'], message: 'Write your take: at least 3 characters.' });
        }

        if (request.mode === 'angle' && request.angle.length < 3) {
            issue.addIssue({ code: 'custom', path: ['angle'], message: 'Pick or write an angle.' });
        }
    });

/** Angles a draft could take on a source post, for the user to pick from. */
export const suggestAnglesRequest = z
    .object({
        brand_id: id,
        idempotency_key: z.string().regex(/^[A-Za-z0-9_-]{8,100}$/),
        source: sourcePostSchema,
        platform: z.enum(TARGET_PLATFORMS).default('generic'),
    })
    .strict();

/**
 * Brand context handed to a model outside this service (Claude through MCP). The same
 * selection rules as generation apply: private entries and unconfirmed facts never leave.
 */
export const brandContextRequest = z
    .object({
        topic: text(2000).default(''),
        instructions: text(2000).default(''),
        objective: z.enum(OBJECTIVES).nullable().default(null),
        pillar_entry_id: id.nullable().default(null),
        platform: z.enum(TARGET_PLATFORMS).default('generic'),
    })
    .strict();

export const updateBudgetRequest = z
    .object({
        monthly_cost_limit_micros: z.number().int().min(0).max(1_000_000_000),
        monthly_request_limit: z.number().int().min(0).max(1_000_000),
        per_minute_request_limit: z.number().int().min(1).max(1000),
    })
    .strict();

export type CreateBrandRequest = z.infer<typeof createBrandRequest>;
export type UpdateBrandRequest = z.infer<typeof updateBrandRequest>;
export type CreateEntryRequest = z.infer<typeof createEntryRequest>;
export type ReviseEntryRequest = z.infer<typeof reviseEntryRequest>;
export type ChangeEntryStatusRequest = z.infer<typeof changeEntryStatusRequest>;
export type GenerateDraftRequest = z.infer<typeof generateDraftRequest>;
export type SuggestAnglesRequest = z.infer<typeof suggestAnglesRequest>;
export type UpdateBudgetRequest = z.infer<typeof updateBudgetRequest>;
export type BrandContextRequest = z.infer<typeof brandContextRequest>;

// ---- Responses --------------------------------------------------------------------------

const timestamp = z.string();

export const brandSchema = z.object({
    id,
    name: z.string(),
    description: z.string(),
    status: z.enum(BRAND_STATUSES),
    created_by: id,
    created_at: timestamp,
    updated_at: timestamp,
});

export const entrySchema = z.object({
    id,
    entry_id: id,
    version: z.number().int(),
    kind: z.enum(ENTRY_KINDS),
    title: z.string(),
    body: z.string(),
    attributes: entryAttributesSchema,
    status: z.enum(ENTRY_STATUSES),
    verification: z.enum(VERIFICATIONS),
    sensitivity: z.enum(SENSITIVITIES),
    source_type: z.enum(SOURCE_TYPES),
    source_reference: z.string().nullable(),
    supplied_by: id,
    approved_by: id.nullable(),
    approved_at: timestamp.nullable(),
    change_reason: z.string().nullable(),
    supersedes_id: id.nullable(),
    created_at: timestamp,
});

export const brandEventSchema = z.object({
    id,
    actor_id: id,
    action: z.enum(['created', 'updated', 'archived', 'restored']),
    details: z.record(z.string(), z.unknown()),
    created_at: timestamp,
});

export const contextReferenceSchema = z.object({
    entry_version_id: id,
    entry_id: id,
    version: z.number().int(),
    kind: z.enum(ENTRY_KINDS),
    title: z.string(),
});

export const draftOutputSchema = z
    .object({
        content: z.string().trim().min(1).max(3000),
        hook: z.string().trim().min(1).max(300),
        call_to_action: z.string().trim().max(300).nullable(),
        hashtags: z.array(z.string().regex(/^#[\p{L}\p{N}_]{1,50}$/u)).max(5),
        used_entry_ids: z.array(id).max(50),
        rationale: z.string().trim().max(1000),
        needs_more_context: z.boolean(),
        missing_context: z.array(z.string().trim().min(1).max(200)).max(5),
    })
    .strict();
export type DraftOutput = z.infer<typeof draftOutputSchema>;

/** What angles.suggest returns: why the source works, then angles the brand could take on it. */
export const anglesOutputSchema = z
    .object({
        why_it_works: z.string().trim().min(1).max(800),
        angles: z
            .array(
                z
                    .object({
                        title: z.string().trim().min(1).max(80),
                        angle: z.string().trim().min(1).max(500),
                        hook: z.string().trim().min(1).max(200),
                        framework: z.enum(FRAMEWORKS).nullable(),
                    })
                    .strict(),
            )
            .min(3)
            .max(5),
    })
    .strict();
export type AnglesOutput = z.infer<typeof anglesOutputSchema>;

export const usageSchema = z.object({
    input_tokens: z.number().int().nullable(),
    output_tokens: z.number().int().nullable(),
    estimated_cost_micros: z.number().int().nullable(),
    actual_cost_micros: z.number().int().nullable(),
    price_version: z.string(),
});

export const generationSchema = z.object({
    id,
    brand_id: id,
    status: z.enum(['reserved', 'succeeded', 'failed']),
    task: z.string(),
    task_version: z.string(),
    prompt_hash: z.string(),
    output_schema_version: z.string(),
    provider: z.string(),
    model: z.string(),
    output: draftOutputSchema.nullable(),
    context: z.array(contextReferenceSchema),
    context_warnings: z.array(z.string()),
    usage: usageSchema,
    attempts: z.number().int(),
    latency_ms: z.number().int().nullable(),
    error_code: z.string().nullable(),
    created_at: timestamp,
    replayed: z.boolean(),
});

export const angleSuggestionSchema = z.object({
    id,
    brand_id: id,
    task: z.string(),
    task_version: z.string(),
    provider: z.string(),
    model: z.string(),
    output: anglesOutputSchema,
    usage: usageSchema,
    replayed: z.boolean(),
});

export const usageSummarySchema = z.object({
    period: z.object({ starts_at: timestamp, ends_at: timestamp }),
    budget: z.object({
        monthly_cost_limit_micros: z.number().int(),
        monthly_request_limit: z.number().int(),
        per_minute_request_limit: z.number().int(),
        is_default: z.boolean(),
    }),
    used: z.object({
        requests: z.number().int(),
        succeeded: z.number().int(),
        failed: z.number().int(),
        input_tokens: z.number().int(),
        output_tokens: z.number().int(),
        estimated_cost_micros: z.number().int(),
        actual_cost_micros: z.number().int().nullable(),
    }),
    by_model: z.array(
        z.object({
            provider: z.string(),
            model: z.string(),
            requests: z.number().int(),
            input_tokens: z.number().int(),
            output_tokens: z.number().int(),
            estimated_cost_micros: z.number().int(),
            actual_cost_micros: z.number().int().nullable(),
        }),
    ),
});

export const ERROR_CODES = [
    'unauthenticated',
    'forbidden',
    'not_found',
    'validation_failed',
    'version_conflict',
    'idempotency_conflict',
    'generation_in_progress',
    'budget_exceeded',
    'rate_limited',
    'brand_archived',
    'generation_failed',
    'internal_error',
] as const;
export type ErrorCode = (typeof ERROR_CODES)[number];

export const errorSchema = z.object({
    error: z.object({
        code: z.enum(ERROR_CODES),
        message: z.string(),
        request_id: z.string(),
        details: z.unknown().optional(),
    }),
});
