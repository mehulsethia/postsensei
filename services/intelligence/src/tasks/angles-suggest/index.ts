import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';

import { z } from 'zod';

import type { AssembledContext, ContextItem } from '../../context/assemble.ts';
import { anglesOutputSchema, FRAMEWORK_DEFINITIONS, type AnglesOutput, type SuggestAnglesRequest } from '../../contracts/v1.ts';
import type { ProviderMessage } from '../../gateway/types.ts';
import { containsTerm, promptJson } from '../draft-generate/index.ts';

/**
 * Task `angles.suggest`: why a source post works, and 3 to 5 angles the brand could take on
 * it, each with an opening line and a fitting framework. The user picks one before drafting.
 */
const VERSION_DIR = new URL('./v1/', import.meta.url);
const SYSTEM_TEMPLATE = readFileSync(new URL('system.md', VERSION_DIR), 'utf8');
const TASK_TEMPLATE = readFileSync(new URL('task.md', VERSION_DIR), 'utf8');

const PLATFORM_LABELS: Record<SuggestAnglesRequest['platform'], string> = { generic: 'social media', linkedin: 'LinkedIn', threads: 'Threads' };

export type AnglesTaskInput = Pick<SuggestAnglesRequest, 'source' | 'platform'>;

const item = ({ ref, kind, title, body }: ContextItem) => ({ ref, kind, title, body });

const frameworkList = (): string => FRAMEWORK_DEFINITIONS.map((framework) => `- ${framework.key}: ${framework.name} (${framework.steps.join(', ')}). ${framework.best_for}`).join('\n');

export const anglesSuggestTask = {
    id: 'angles.suggest',
    version: '1.0.0',
    outputSchemaVersion: 'angles-output.v1',
    outputSchema: anglesOutputSchema,
    responseSchema: { name: 'angles_output_v1', schema: z.toJSONSchema(anglesOutputSchema) as Record<string, unknown> },
    routes: { fixture: 'fixture-draft-1', explabs: 'gpt-6-luna', openai: 'gpt-6-luna' } as Record<string, string>,
    maxOutputTokens: 1200,
    temperature: 0.8,
    maxAttempts: 3,
    promptHash: createHash('sha256').update(`angles.suggest@1.0.0\n${SYSTEM_TEMPLATE}\n${TASK_TEMPLATE}`).digest('hex'),

    render: (input: AnglesTaskInput, context: AssembledContext): { system: string; messages: ProviderMessage[] } => {
        const brandContext = {
            brand: context.brand,
            identity: context.identity.map(item),
            voice: context.voice.map(item),
            corrections: context.corrections.map(item),
            exclusions: context.exclusions.map(item),
            use_terms: context.useTerms,
            avoid_terms: context.avoidTerms,
            knowledge: context.knowledge.map(item),
            notes: context.warnings,
        };

        const content = TASK_TEMPLATE.replace('{{platform_label}}', PLATFORM_LABELS[input.platform])
            .replace('{{frameworks}}', frameworkList())
            .replace('{{brand_context_json}}', promptJson(brandContext))
            .replace('{{source_json}}', promptJson(input.source));

        return { system: SYSTEM_TEMPLATE, messages: [{ role: 'user', content }] };
    },

    /** Angles must be distinct and free of forbidden words. */
    validate: (output: AnglesOutput, _input: AnglesTaskInput, context: AssembledContext): string[] => {
        const problems: string[] = [];
        const titles = new Set(output.angles.map((angle) => angle.title.toLowerCase()));

        if (titles.size !== output.angles.length) {
            problems.push('two angles share a title; make each angle distinct.');
        }

        const text = [output.why_it_works, ...output.angles.flatMap((angle) => [angle.title, angle.angle, angle.hook])].join('\n');

        if (context.forbiddenTerms.some((term) => containsTerm(text, term))) {
            problems.push('the angles use a forbidden word or excluded topic.');
        }

        return problems;
    },
};
