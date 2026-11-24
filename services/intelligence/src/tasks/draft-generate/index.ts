import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';

import { z } from 'zod';

import type { ContextItem, AssembledContext } from '../../context/assemble.ts';
import { draftOutputSchema, type DraftOutput, type GenerateDraftRequest } from '../../contracts/v1.ts';
import type { ProviderMessage } from '../../gateway/types.ts';

/**
 * Task `draft.generate`: one brand-grounded social post draft, text only.
 *
 * A task version pins its prompt files, output schema and routing. Changing any of them means
 * a new version directory (v2) and a new version string, so stored runs stay reproducible.
 */
const VERSION_DIR = new URL('./v1/', import.meta.url);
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

export type DraftTaskInput = Pick<GenerateDraftRequest, 'topic' | 'instructions' | 'objective' | 'platform' | 'length'>;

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
    version: '1.0.0',
    outputSchemaVersion: 'draft-output.v1',
    outputSchema: draftOutputSchema,
    responseSchema: { name: 'draft_output_v1', schema: z.toJSONSchema(draftOutputSchema) as Record<string, unknown> },
    routes: { fixture: 'fixture-draft-1' } as Record<string, string>,
    maxOutputTokens: 1200,
    temperature: 0.7,
    maxAttempts: 3,
    promptHash: createHash('sha256').update(`draft.generate@1.0.0\n${SYSTEM_TEMPLATE}\n${TASK_TEMPLATE}`).digest('hex'),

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
            brand_context_json: promptJson(brandContext),
            request_json: promptJson({ topic: input.topic, instructions: input.instructions, objective: input.objective, platform: input.platform }),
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

        return problems;
    },
};

const escapeRegExp = (value: string): string => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/** Whole-word, case-insensitive match that respects letters in any script. */
export const containsTerm = (text: string, term: string): boolean =>
    new RegExp(`(?<![\\p{L}\\p{N}])${escapeRegExp(term.trim())}(?![\\p{L}\\p{N}])`, 'iu').test(text);
