import type { Actor } from '../auth/assertion.ts';
import type { EntryKind, GenerateDraftRequest } from '../contracts/v1.ts';
import type { Queryable } from '../db/pool.ts';
import { redactSecrets } from '../gateway/redact.ts';
import { ServiceError } from '../http/errors.ts';

/** One entry version as the model sees it. `ref` is the exact version id. */
export type ContextItem = { ref: string; kind: EntryKind; title: string; body: string };

export type ContextReference = { entry_version_id: string; entry_id: string; version: number; kind: EntryKind; title: string };

export type AssembledContext = {
    brand: { name: string; description: string };
    identity: ContextItem[];
    voice: ContextItem[];
    useTerms: string[];
    avoidTerms: string[];
    exclusions: ContextItem[];
    corrections: ContextItem[];
    pillar: ContextItem | null;
    knowledge: ContextItem[];
    samples: ContextItem[];
    /** Every version that reached the prompt, for provenance. */
    references: ContextReference[];
    /** Terms the output must never contain: words to avoid plus every exclusion's terms, private ones included. */
    forbiddenTerms: string[];
    warnings: string[];
    secretsRedacted: number;
};

type Candidate = {
    id: string;
    entry_id: string;
    version: number;
    kind: EntryKind;
    title: string;
    body: string;
    attributes: { terms?: string[]; platform?: string };
    verification: 'confirmed' | 'unverified';
    sensitivity: 'normal' | 'private';
    matches: boolean;
    rank: number;
};

/** Kinds that state facts about the person. Unverified ones never reach a draft as fact. */
const FACTUAL_KINDS: readonly EntryKind[] = ['biography', 'story', 'fact', 'achievement'];
const KNOWLEDGE_KINDS: readonly EntryKind[] = ['biography', 'expertise', 'audience', 'story', 'fact', 'opinion', 'achievement', 'pillar'];
/** Background that helps even when it does not match the topic's words. */
const BACKGROUND_KINDS: readonly EntryKind[] = ['biography', 'expertise', 'audience'];

export const LIMITS = {
    identity: 3,
    voice: 5,
    corrections: 10,
    exclusions: 20,
    knowledge: 12,
    background: 4,
    samples: 3,
    bodyChars: 1500,
    knowledgeChars: 12000,
} as const;

const truncate = (value: string, max: number): string => {
    if (value.length <= max) {
        return value;
    }

    return `${value.slice(0, max - 1)}…`;
};

const plural = (count: number, one: string, many: string): string => {
    if (count === 1) {
        return `1 ${one}`;
    }

    return `${count} ${many}`;
};

const loadCandidates = async (db: Queryable, actor: Actor, brandId: string, query: string): Promise<Candidate[]> => {
    // The topic's words are OR-ed so an entry matching any of them ranks; the workspace and
    // brand filters run before any ranking.
    const { rows } = await db.query(
        `WITH q AS (SELECT replace(plainto_tsquery('english', $3)::text, '&', '|')::tsquery AS query)
         SELECT e.id, e.entry_id, e.version, e.kind, e.title, e.body, e.attributes, e.verification, e.sensitivity,
                (numnode(q.query) > 0 AND e.search @@ q.query) AS matches,
                CASE WHEN numnode(q.query) > 0 THEN ts_rank(e.search, q.query) ELSE 0 END AS rank
           FROM brand_entries e, q
          WHERE e.workspace_id = $1 AND e.brand_id = $2 AND e.status = 'active'
          ORDER BY rank DESC, e.created_at DESC`,
        [actor.workspaceId, brandId, query],
    );

    return rows as Candidate[];
};

/**
 * Builds the Brand Brain context for one draft request.
 *
 * Order of operations matters for safety: workspace and brand filters in SQL, then
 * exclusion of private and unverified factual material, then ranking, then size limits.
 * Every body is passed through secret redaction before it can reach a provider.
 */
export const assembleContext = async (
    db: Queryable,
    actor: Actor,
    brand: { id: string; name: string; description: string },
    request: Pick<GenerateDraftRequest, 'topic' | 'instructions' | 'pillar_entry_id' | 'platform'> & { objective: GenerateDraftRequest['objective'] | null },
): Promise<AssembledContext> => {
    const query = `${request.topic} ${request.instructions}`.trim();
    const candidates = await loadCandidates(db, actor, brand.id, query);
    const warnings: string[] = [];
    let secretsRedacted = 0;

    const toItem = (candidate: Candidate): ContextItem => {
        const title = redactSecrets(candidate.title);
        const body = redactSecrets(truncate(candidate.body, LIMITS.bodyChars));
        secretsRedacted += title.count + body.count;

        return { ref: candidate.id, kind: candidate.kind, title: title.text, body: body.text };
    };

    const forbiddenTerms = new Set<string>();
    const useTerms = new Set<string>();
    let privateCount = 0;
    let unverifiedCount = 0;

    const eligible = candidates.filter((candidate) => {
        if (candidate.kind === 'lexicon_avoid' || candidate.kind === 'exclusion') {
            for (const term of candidate.attributes.terms ?? []) {
                forbiddenTerms.add(term);
            }
        }

        // A private entry never reaches a provider. A private exclusion still applies: its
        // terms are enforced on the output above, without its text being sent.
        if (candidate.sensitivity === 'private') {
            privateCount++;

            return false;
        }

        if (candidate.verification === 'unverified' && FACTUAL_KINDS.includes(candidate.kind)) {
            unverifiedCount++;

            return false;
        }

        // Words to use are sent to the provider, so only those of entries that may be sent.
        if (candidate.kind === 'lexicon_use') {
            for (const term of candidate.attributes.terms ?? []) {
                useTerms.add(term);
            }
        }

        return true;
    });

    if (privateCount > 0) {
        warnings.push(`${plural(privateCount, 'private entry was', 'private entries were')} kept out of the prompt.`);
    }

    if (unverifiedCount > 0) {
        warnings.push(`${plural(unverifiedCount, 'unverified fact or story was', 'unverified facts or stories were')} left out until confirmed.`);
    }

    const ofKind = (...kinds: EntryKind[]): Candidate[] => eligible.filter((candidate) => kinds.includes(candidate.kind));

    let pillar: Candidate | null = null;

    if (request.pillar_entry_id !== null) {
        pillar = ofKind('pillar').find((candidate) => candidate.entry_id === request.pillar_entry_id) ?? null;

        if (pillar === null) {
            throw new ServiceError('validation_failed', 'The request is invalid.', {
                issues: [{ path: 'pillar_entry_id', message: 'Pick an active content pillar of this brand.' }],
            });
        }
    }

    const knowledgePool = ofKind(...KNOWLEDGE_KINDS).filter((candidate) => candidate.id !== pillar?.id);
    const matched = knowledgePool.filter((candidate) => candidate.matches);
    const background = knowledgePool.filter((candidate) => !candidate.matches && BACKGROUND_KINDS.includes(candidate.kind)).slice(0, LIMITS.background);

    const knowledge: Candidate[] = [];
    let knowledgeChars = 0;

    for (const candidate of [...matched, ...background]) {
        const size = Math.min(candidate.body.length, LIMITS.bodyChars) + candidate.title.length;

        if (knowledge.length >= LIMITS.knowledge || knowledgeChars + size > LIMITS.knowledgeChars) {
            break;
        }

        knowledge.push(candidate);
        knowledgeChars += size;
    }

    if (matched.length === 0 && query !== '') {
        warnings.push('Nothing in the Brand Brain matched this topic, so the draft leans on general brand context.');
    }

    if (request.objective === 'share_story' && !matched.some((candidate) => candidate.kind === 'story')) {
        warnings.push('No saved story matched this topic. Add the story to the Brand Brain for a grounded draft.');
    }

    const identity = ofKind('identity', 'positioning').slice(0, LIMITS.identity);
    const voice = ofKind('voice').slice(0, LIMITS.voice);

    if (identity.length === 0 && voice.length === 0) {
        warnings.push('This brand has no identity or voice entries yet, so the tone may not sound like you.');
    }

    // Samples on the requested platform first, then the best topic matches.
    const samples = ofKind('sample')
        .toSorted((a, b) => Number(b.attributes.platform === request.platform) - Number(a.attributes.platform === request.platform))
        .slice(0, LIMITS.samples);

    const corrections = ofKind('correction').slice(0, LIMITS.corrections);
    const exclusions = ofKind('exclusion').slice(0, LIMITS.exclusions);

    const selected = [...identity, ...voice, ...corrections, ...exclusions, ...(pillar === null ? [] : [pillar]), ...knowledge, ...samples];
    const lexicon = ofKind('lexicon_use', 'lexicon_avoid');

    const references = [...selected, ...lexicon].map((candidate) => ({
        entry_version_id: candidate.id,
        entry_id: candidate.entry_id,
        version: candidate.version,
        kind: candidate.kind,
        title: candidate.title,
    }));

    const description = redactSecrets(brand.description);
    secretsRedacted += description.count;

    const context: AssembledContext = {
        brand: { name: brand.name, description: description.text },
        identity: identity.map(toItem),
        voice: voice.map(toItem),
        useTerms: [...useTerms],
        avoidTerms: [...new Set(lexicon.filter((c) => c.kind === 'lexicon_avoid').flatMap((c) => c.attributes.terms ?? []))],
        exclusions: exclusions.map(toItem),
        corrections: corrections.map(toItem),
        pillar: pillar === null ? null : toItem(pillar),
        knowledge: knowledge.map(toItem),
        samples: samples.map(toItem),
        references,
        forbiddenTerms: [...forbiddenTerms],
        warnings,
        secretsRedacted: 0,
    };

    context.secretsRedacted = secretsRedacted;

    if (secretsRedacted > 0) {
        warnings.push(`${plural(secretsRedacted, 'secret-looking value was', 'secret-looking values were')} removed from the brand context.`);
    }

    return context;
};
