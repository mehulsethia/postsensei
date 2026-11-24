import { filled, isString } from '@/lib/helpers';
import { uuid } from '@/lib/uuid';
import type {
    BrandEntry,
    EntryKind,
    Generation,
    KindGroup,
    KindOption,
} from '@/types/brand-brain';

/**
 * Pure helpers for the Brand Brain page. Its copy is English only in Phase 2
 * (owner decision November 2026, docs/personal-brand-os/DECISIONS.md 010).
 */

export const KIND_GROUPS: KindGroup[] = [
    {
        key: 'identity',
        title: 'Identity and positioning',
        description: 'Who you are and what you stand for.',
        kinds: ['identity', 'positioning', 'biography'],
    },
    {
        key: 'authority',
        title: 'Expertise and audiences',
        description:
            'What you know, what you have achieved, and who you write for.',
        kinds: ['expertise', 'achievement', 'audience'],
    },
    {
        key: 'pillars',
        title: 'Content pillars',
        description: 'The themes your posts keep coming back to.',
        kinds: ['pillar'],
    },
    {
        key: 'voice',
        title: 'Voice and writing',
        description:
            'How you sound, with samples and the words you use or avoid.',
        kinds: ['voice', 'sample', 'lexicon_use', 'lexicon_avoid'],
    },
    {
        key: 'material',
        title: 'Stories, facts and opinions',
        description:
            'Material drafts may draw on. Only confirmed facts are stated as fact.',
        kinds: ['story', 'fact', 'opinion'],
    },
    {
        key: 'guardrails',
        title: 'Guardrails',
        description:
            'What drafts must never mention, and what is no longer true.',
        kinds: ['exclusion', 'correction'],
    },
];

export const kindOption = (
    kinds: KindOption[],
    kind: EntryKind,
): KindOption | undefined => kinds.find((option) => option.value === kind);

export const kindLabel = (kinds: KindOption[], kind: EntryKind): string => {
    const option = kindOption(kinds, kind);

    if (option === undefined) {
        return kind;
    }

    return option.label;
};

export const entriesOfGroup = (
    entries: BrandEntry[],
    group: KindGroup,
    showArchived: boolean,
): BrandEntry[] =>
    entries.filter((entry) => {
        if (!group.kinds.includes(entry.kind)) {
            return false;
        }

        if (showArchived) {
            return true;
        }

        return entry.status === 'active';
    });

/** The brand's active pillars: what a draft may be built around. */
export const activePillars = (entries: BrandEntry[]): BrandEntry[] =>
    entries.filter((entry) => {
        if (entry.kind !== 'pillar') {
            return false;
        }

        return entry.status === 'active';
    });

/** Turns "a, b\nc" into ['a', 'b', 'c']. */
export const parseTerms = (value: string): string[] =>
    value
        .split(/[,\n]/)
        .map((term) => term.trim())
        .filter((term) => term !== '');

export const termsText = (terms: string[] | undefined): string => {
    if (!filled(terms)) {
        return '';
    }

    return terms.join(', ');
};

/** Micro-USD as dollars, precise enough for sub-cent fixture costs. */
export const formatMicros = (micros: number | null): string => {
    if (micros === null) {
        return 'Not reported';
    }

    const dollars = micros / 1_000_000;

    if (dollars === 0) {
        return '$0.00';
    }

    if (dollars < 0.01) {
        return `$${dollars.toFixed(6)}`;
    }

    return `$${dollars.toFixed(2)}`;
};

export const microsToDollars = (micros: number): number => micros / 1_000_000;

/** The first characters of a prompt hash, enough to tell versions apart. */
export const shortHash = (hash: string): string => hash.slice(0, 10);

export const personName = (
    people: Record<string, string>,
    userId: string | null,
): string => {
    if (userId === null) {
        return 'Nobody';
    }

    return people[userId] ?? 'A former member';
};

/** Whether a generation's estimate came from the fixture's synthetic prices. */
export const isSyntheticPrice = (generation: Generation): boolean =>
    generation.usage.price_version.startsWith('fixture');

/** A fresh key for one Generate click, so a retried request never spends twice. */
export const newRequestKey = (): string => uuid();

/** The raw body of a failed useHttp request, when the error carries one. */
const errorBody = (error: unknown): string | null => {
    if (typeof error !== 'object' || error === null || !('response' in error)) {
        return null;
    }

    const { response } = error as { response: { data?: unknown } };

    if (!isString(response.data)) {
        return null;
    }

    return response.data;
};

/** The message Laravel sent with a failed JSON request, else the fallback. */
export const httpErrorMessage = (error: unknown, fallback: string): string => {
    const body = errorBody(error);

    if (body === null) {
        return fallback;
    }

    try {
        const { message } = JSON.parse(body) as { message?: unknown };

        if (isString(message) && filled(message)) {
            return message;
        }
    } catch {
        return fallback;
    }

    return fallback;
};
