import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';

import { z } from 'zod';

import type { ContextItem, AssembledContext } from '../../context/assemble.ts';
import { draftOutputSchema, FRAMEWORK_DEFINITIONS, type DraftOutput, type GenerateDraftRequest } from '../../contracts/v1.ts';
import type { ProviderMessage } from '../../gateway/types.ts';

/**
 * Task `draft.generate`: one brand-grounded social post draft, text only.
 *
 * A task version pins its prompt files, output schema and routing. Changing any of them means
 * a new version directory and a new version string, so stored runs stay reproducible. v2 adds
 * content frameworks and a source post to take inspiration from (v1's files stay for the runs
 * that used them).
 */
const VERSION_DIR = new URL('./v2/', import.meta.url);
const SYSTEM_TEMPLATE = readFileSync(new URL('system.md', VERSION_DIR), 'utf8');
const TASK_TEMPLATE = readFileSync(new URL('task.md', VERSION_DIR), 'utf8');

const PLATFORM_LABELS: Record<GenerateDraftRequest['platform'], string> = { generic: 'social media', linkedin: 'LinkedIn', threads: 'Threads' };
const PLATFORM_MAX_CHARS: Record<GenerateDraftRequest['platform'], number> = { generic: 3000, linkedin: 3000, threads: 500 };
const LENGTH_MAX_CHARS: Record<GenerateDraftRequest['length'], number> = { short: 600, medium: 1300, long: 2500 };
const LENGTH_LABELS: Record<GenerateDraftRequest['length'], string> = { short: 'short', medium: 'medium', long: 'long' };
const OBJECTIVE_LABELS: Record<GenerateDraftRequest['objective'], string> = {
    educate: 'teach the audience something useful',
    share_story: 'tell a personal story with a takeaway',
    opinion: 'share a clear point of view',
    announce: 'announce news or a milestone',
    engage: 'start a conversation with the audience',
};

export type DraftTaskInput = Pick<
    GenerateDraftRequest,
    'topic' | 'instructions' | 'objective' | 'platform' | 'length' | 'framework' | 'source' | 'mode' | 'take' | 'angle'
>;

const MODE_LINES: Record<NonNullable<GenerateDraftRequest['mode']>, string> = {
    replicate: 'Source post: write the same core idea in the brand\'s own voice and words, adapted to its audience.',
    own_take: 'Source post: use it as a starting point for the brand\'s own take, given in the request as `take`, which leads the draft.',
    angle: 'Source post: write from the angle given in the request as `angle`, using the source only as a prompt.',
};

/** Longest run of words a draft may share with its source post before it reads as a copy. */
export const MAX_SHARED_WORDS = 8;

const words = (text: string): string[] => text.toLowerCase().match(/[\p{L}\p{N}']+/gu) ?? [];

/** The length of the longest run of consecutive words the two texts share. */
export const longestSharedRun = (draft: string, source: string): number => {
    const sourceWords = words(source);
    const draftWords = words(draft);
    let longest = 0;
    let previous = new Array<number>(sourceWords.length + 1).fill(0);

    for (const draftWord of draftWords) {
        const current = new Array<number>(sourceWords.length + 1).fill(0);

        sourceWords.forEach((sourceWord, index) => {
            if (sourceWord === draftWord) {
                const run = (previous[index] ?? 0) + 1;
                current[index + 1] = run;
                longest = Math.max(longest, run);
            }
        });

        previous = current;
    }

    return longest;
};

const frameworkLine = (input: DraftTaskInput): string => {
    const framework = FRAMEWORK_DEFINITIONS.find((definition) => definition.key === input.framework);

    if (framework === undefined) {
        return 'Framework: none, structure the post as fits the objective.';
    }

    return `Framework: ${framework.name}. Follow these steps in order: ${framework.steps.join(' → ')}.`;
};

const sourceLine = (input: DraftTaskInput): string => {
    if (input.mode === null) {
        return 'Source post: none.';
    }

    return MODE_LINES[input.mode];
};

const sourceBlock = (input: DraftTaskInput): string => {
    if (input.source === null) {
        return '';
    }

    return `\n<source_post>\n${promptJson(input.source)}\n</source_post>`;
};

export const maxContentChars = (input: Pick<DraftTaskInput, 'platform' | 'length'>): number =>
    Math.min(PLATFORM_MAX_CHARS[input.platform], LENGTH_MAX_CHARS[input.length]);

/**
 * JSON for the prompt. Angle brackets and line separators are escaped so no value can close
 * the <brand_context> or <request> block it sits in, whatever a user typed.
 */
export const promptJson = (value: unknown): string =>
    JSON.stringify(value, null, 2).replace(/[<>&\u2028\u2029]/g, (char) => `\\u${char.charCodeAt(0).toString(16).padStart(4, '0')}`);

const item = ({ ref, kind, title, body }: ContextItem) => ({ ref, kind, title, body });

const fill = (template: string, values: Record<string, string>): string =>
    template.replace(/\{\{(\w+)\}\}/g, (_match, key: string) => {
        const value = values[key];

        if (value === undefined) {
            throw new Error(`Prompt template variable ${key} has no value.`);
        }

        return value;
    });

export const draftGenerateTask = {
    id: 'draft.generate',
    version: '2.0.0',
    outputSchemaVersion: 'draft-output.v1',
    outputSchema: draftOutputSchema,
    responseSchema: { name: 'draft_output_v1', schema: z.toJSONSchema(draftOutputSchema) as Record<string, unknown> },
    routes: { fixture: 'fixture-draft-1', explabs: 'gpt-6-luna', openai: 'gpt-6-luna' } as Record<string, string>,
    maxOutputTokens: 1200,
    temperature: 0.7,
    maxAttempts: 3,
    promptHash: createHash('sha256').update(`draft.generate@2.0.0\n${SYSTEM_TEMPLATE}\n${TASK_TEMPLATE}`).digest('hex'),

    render: (input: DraftTaskInput, context: AssembledContext): { system: string; messages: ProviderMessage[] } => {
        const brandContext = {
            brand: context.brand,
            identity: context.identity.map(item),
            voice: context.voice.map(item),
            corrections: context.corrections.map(item),
            exclusions: context.exclusions.map(item),
            use_terms: context.useTerms,
            avoid_terms: context.avoidTerms,
            pillar: context.pillar === null ? null : item(context.pillar),
            knowledge: context.knowledge.map(item),
            samples: context.samples.map(item),
            notes: context.warnings,
        };

        const content = fill(TASK_TEMPLATE, {
            platform_label: PLATFORM_LABELS[input.platform],
            objective_label: OBJECTIVE_LABELS[input.objective],
            length_label: LENGTH_LABELS[input.length],
            max_chars: String(maxContentChars(input)),
            pillar_line: context.pillar === null ? 'Content pillar: none selected.' : `Content pillar: ${context.pillar.title} (ref ${context.pillar.ref}).`,
            framework_line: frameworkLine(input),
            source_line: sourceLine(input),
            brand_context_json: promptJson(brandContext),
            request_json: promptJson({
                topic: input.topic,
                instructions: input.instructions,
                objective: input.objective,
                platform: input.platform,
                take: input.take,
                angle: input.angle,
            }),
            source_block: sourceBlock(input),
        });

        return { system: SYSTEM_TEMPLATE, messages: [{ role: 'user', content }] };
    },

    /** Checks a schema-valid output against the rules a schema cannot express. */
    validate: (output: DraftOutput, input: DraftTaskInput, context: AssembledContext): string[] => {
        const problems: string[] = [];
        const max = maxContentChars(input);

        if (output.content.length > max) {
            problems.push(`content is ${output.content.length} characters; the limit is ${max}.`);
        }

        const allowedRefs = new Set(
            [...context.identity, ...context.voice, ...context.corrections, ...context.exclusions, ...context.knowledge, ...context.samples]
                .concat(context.pillar === null ? [] : [context.pillar])
                .map((contextItem) => contextItem.ref),
        );
        const unknown = output.used_entry_ids.filter((ref) => !allowedRefs.has(ref));

        if (unknown.length > 0) {
            problems.push(`used_entry_ids contains ${unknown.length} ref(s) that are not in the context.`);
        }

        const text = [output.content, output.hook, output.call_to_action ?? '', ...output.hashtags].join('\n');
        const used = context.forbiddenTerms.filter((term) => containsTerm(text, term));

        if (used.length > 0) {
            problems.push(`the draft uses ${used.length} forbidden word(s) or excluded topic(s).`);
        }

        if (input.source !== null && longestSharedRun(output.content, input.source.text) > MAX_SHARED_WORDS) {
            problems.push(`the draft copies more than ${MAX_SHARED_WORDS} words in a row from the source post; rewrite it in the brand's own words.`);
        }

        return problems;
    },
};

const escapeRegExp = (value: string): string => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/** Whole-word, case-insensitive match that respects letters in any script. */
export const containsTerm = (text: string, term: string): boolean =>
    new RegExp(`(?<![\\p{L}\\p{N}])${escapeRegExp(term.trim())}(?![\\p{L}\\p{N}])`, 'iu').test(text);
