import { createHash } from 'node:crypto';

import { estimateTokens } from '../pricing.ts';
import { ProviderError, type Provider, type ProviderRequest, type ProviderResponse } from '../types.ts';

/**
 * Deterministic, offline provider. The same prompt always yields the same draft, no network
 * call is made and nothing is billed.
 *
 * It reads only what a real model would read, the rendered prompt, and builds a plain draft
 * from the brand context in it, so the whole gateway (rendering, validation, provenance,
 * usage) runs for real. Tests can script misbehaviour per call.
 */
export type FixtureBehaviour =
    | 'ok'
    | 'invalid_json'
    | 'schema_violation'
    | 'unknown_ref'
    | 'forbidden_term'
    | 'transient_error'
    | 'fatal_error'
    | 'quota_exhausted'
    | 'timeout';

export type FixtureProvider = Provider & { calls: ProviderRequest[] };

type Item = { ref: string; kind: string; title: string; body: string };
type BrandContext = {
    brand: { name: string };
    identity: Item[];
    voice: Item[];
    pillar: Item | null;
    knowledge: Item[];
    use_terms: string[];
    avoid_terms: string[];
    notes: string[];
};
type RequestData = { topic: string; objective: string };

const between = (text: string, open: string, close: string): string => {
    const start = text.indexOf(open);
    const end = text.indexOf(close, start + open.length);

    if (start === -1 || end === -1) {
        throw new ProviderError('fixture_prompt_unreadable', `Fixture could not find ${open} in the prompt.`, false);
    }

    return text.slice(start + open.length, end);
};

const firstSentence = (text: string): string => {
    const match = /^[\s\S]*?[.!?](?=\s|$)/.exec(text.trim());

    return (match?.[0] ?? text.trim()).trim();
};

const sentenceCase = (text: string): string => `${text.charAt(0).toUpperCase()}${text.slice(1)}`;

const OPENERS: Record<string, string> = {
    educate: 'Here is what I have learned about',
    share_story: 'A moment that shaped how I think about',
    opinion: 'My honest take on',
    announce: 'Some news about',
    engage: 'I keep coming back to',
};

const CALLS_TO_ACTION: Record<string, string> = {
    educate: 'What would you add?',
    share_story: 'Has something similar happened to you?',
    opinion: 'Agree or disagree? Tell me why.',
    announce: 'Follow along for what comes next.',
    engage: 'How do you see it?',
};

const hashtag = (text: string): string | null => {
    const words = text.match(/[\p{L}\p{N}]+/gu) ?? [];
    const tag = words.map(sentenceCase).join('').slice(0, 40);

    return tag === '' ? null : `#${tag}`;
};

const mentionsAny = (text: string, terms: string[]): boolean => {
    const lower = text.toLowerCase();

    return terms.some((term) => lower.includes(term.toLowerCase()));
};

const buildDraft = (context: BrandContext, request: RequestData, maxChars: number): Record<string, unknown> => {
    const avoid = context.avoid_terms;
    const used = new Set<string>();
    const topic = request.topic.trim().replace(/\s+/g, ' ').slice(0, 200);
    const hook = `${OPENERS[request.objective] ?? 'Thinking about'} ${topic.replace(/[.!?]+$/, '')}.`;

    const paragraphs: string[] = [];

    for (const item of [...context.identity.slice(0, 1), ...context.knowledge.slice(0, 3)]) {
        const sentence = firstSentence(item.body === '' ? item.title : item.body);

        if (sentence !== '' && !mentionsAny(sentence, avoid)) {
            paragraphs.push(sentence);
            used.add(item.ref);
        }
    }

    if (context.pillar !== null) {
        used.add(context.pillar.ref);
    }

    for (const voice of context.voice) {
        used.add(voice.ref);
    }

    const callToAction = CALLS_TO_ACTION[request.objective] ?? null;
    let content = [hook, ...paragraphs, callToAction ?? ''].filter((part) => part !== '').join('\n\n');

    if (content.length > maxChars) {
        content = `${content.slice(0, maxChars - 1).trimEnd()}…`;
    }

    const tags = [context.pillar?.title, ...context.use_terms]
        .filter((value): value is string => typeof value === 'string' && !mentionsAny(value, avoid))
        .map(hashtag)
        .filter((tag): tag is string => tag !== null)
        .slice(0, 3);

    const missing = context.notes.filter((note) => note.startsWith('No saved story') || note.startsWith('Nothing in the Brand Brain'));

    return {
        content,
        hook,
        call_to_action: callToAction,
        hashtags: [...new Set(tags)],
        used_entry_ids: [...used],
        rationale: `Fixture draft for ${context.brand.name}, built from ${used.size} Brand Brain entr${used.size === 1 ? 'y' : 'ies'}.`,
        needs_more_context: missing.length > 0,
        missing_context: missing.map((note) => note.slice(0, 200)).slice(0, 5),
    };
};

/** The angles.suggest answer: three plain angles named after the brand, always valid. */
const buildAngles = (context: BrandContext): Record<string, unknown> => ({
    why_it_works: 'Fixture analysis: a clear hook, a simple list structure and one practical takeaway.',
    angles: [
        { title: 'What I learned doing it', angle: `${context.brand.name} shares a first-hand lesson on the same idea.`, hook: 'Here is what changed when I tried it.', framework: 'star' },
        { title: 'Where I disagree', angle: `${context.brand.name} pushes back on one part of the idea.`, hook: 'Most advice on this misses one thing.', framework: 'prep' },
        { title: 'A checklist for my audience', angle: `${context.brand.name} turns the idea into steps for its audience.`, hook: 'Three steps you can take this week.', framework: 'pas' },
    ],
});

const waitForAbort = (signal: AbortSignal): Promise<never> =>
    new Promise((_resolve, reject) => {
        const fail = (): void => reject(new ProviderError('timeout', 'The fixture provider timed out.', true));

        if (signal.aborted) {
            fail();

            return;
        }

        signal.addEventListener('abort', fail, { once: true });
    });

/** `name` lets tests stand a fixture in for a real provider, to exercise failover offline. */
export const createFixtureProvider = (script: FixtureBehaviour[] = [], name = 'fixture'): FixtureProvider => {
    const queue = [...script];
    const calls: ProviderRequest[] = [];

    const generate = async (request: ProviderRequest): Promise<ProviderResponse> => {
        calls.push(request);
        const behaviour = queue.shift() ?? 'ok';
        const prompt = request.messages.map((message) => message.content).join('\n');
        const promptTokens = estimateTokens(`${request.system}\n${prompt}`);
        const providerRequestId = `fixture-${createHash('sha256').update(prompt).digest('hex').slice(0, 16)}`;

        if (behaviour === 'timeout') {
            return waitForAbort(request.signal);
        }

        if (behaviour === 'transient_error') {
            throw new ProviderError('overloaded', 'The fixture provider is temporarily overloaded.', true);
        }

        if (behaviour === 'quota_exhausted') {
            throw new ProviderError('free_limit_reached', 'The fixture provider\'s free allowance is spent.', false, true);
        }

        if (behaviour === 'fatal_error') {
            throw new ProviderError('invalid_request', 'The fixture provider rejected the request.', false);
        }

        const respond = (text: string): ProviderResponse => ({
            text,
            usage: { inputTokens: promptTokens, outputTokens: estimateTokens(text) },
            providerRequestId,
            reportedCostMicros: null,
            finishReason: 'stop',
        });

        if (behaviour === 'invalid_json') {
            return respond('Sure! Here is your draft: {"content": "unterminated');
        }

        const context = JSON.parse(between(prompt, '<brand_context>', '</brand_context>')) as BrandContext;

        if (!prompt.includes('<request>')) {
            return respond(JSON.stringify(buildAngles(context)));
        }

        const data = JSON.parse(between(prompt, '<request>', '</request>')) as RequestData;
        const maxChars = Number(/at most (\d+) characters/.exec(prompt)?.[1] ?? 3000);
        const draft = buildDraft(context, data, maxChars);

        if (behaviour === 'schema_violation') {
            return respond(JSON.stringify({ ...draft, hashtags: 'not-a-list', extra: true }));
        }

        if (behaviour === 'unknown_ref') {
            return respond(JSON.stringify({ ...draft, used_entry_ids: ['00000000-0000-4000-8000-000000000000'] }));
        }

        if (behaviour === 'forbidden_term') {
            const term = context.avoid_terms[0] ?? 'forbidden';

            return respond(JSON.stringify({ ...draft, content: `${String(draft.content)} ${term}` }));
        }

        return respond(JSON.stringify(draft));
    };

    return { name, capabilities: new Set(['text', 'structured_output']), generate, calls };
};
