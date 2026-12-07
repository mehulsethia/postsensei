import { createHash } from 'node:crypto';

import type { z } from 'zod';

import type { Actor } from '../auth/assertion.ts';
import { findBrand } from '../brand/service.ts';
import { assembleContext } from '../context/assemble.ts';
import { suggestAnglesRequest, type AnglesOutput, type angleSuggestionSchema } from '../contracts/v1.ts';
import { redactSecrets } from '../gateway/redact.ts';
import type { WorkspaceKey } from '../gateway/workspace-key.ts';
import type { AppContext } from '../http/app.ts';
import { ServiceError } from '../http/errors.ts';
import { anglesSuggestTask } from '../tasks/angles-suggest/index.ts';
import { findRunByKey, recordAndRun, type Row } from './service.ts';

export type AngleSuggestion = z.infer<typeof angleSuggestionSchema>;

const toSuggestion = (row: Row, replayed: boolean): AngleSuggestion => ({
    id: row.id as string,
    brand_id: row.brand_id as string,
    task: row.task as string,
    task_version: row.task_version as string,
    provider: row.provider as string,
    model: row.model as string,
    output: row.output as AnglesOutput,
    usage: {
        input_tokens: row.input_tokens as number | null,
        output_tokens: row.output_tokens as number | null,
        estimated_cost_micros: row.estimated_cost_micros as number | null,
        actual_cost_micros: row.actual_cost_micros as number | null,
        price_version: row.price_version as string,
    },
    replayed,
});

const failure = (row: Row): ServiceError =>
    new ServiceError('generation_failed', 'Angles could not be suggested. Try again.', { generation_id: row.id, reason: row.error_code });

const settle = (row: Row, requestHash: string, replayed: boolean): AngleSuggestion => {
    if (row.request_hash !== requestHash) {
        throw new ServiceError('idempotency_conflict', 'This request key was already used for a different request.');
    }

    if (row.status === 'reserved') {
        throw new ServiceError('generation_in_progress', 'These angles are still being suggested.', { generation_id: row.id });
    }

    if (row.status === 'failed') {
        throw failure(row);
    }

    return toSuggestion(row, replayed);
};

/**
 * Suggests angles on a source post for one brand. Recorded in the same ledger as drafts, under
 * the same budgets, so it counts towards the workspace's usage.
 */
export const suggestAngles = async (
    app: AppContext,
    actor: Actor,
    requestId: string,
    body: unknown,
    workspaceKey: WorkspaceKey | null = null,
): Promise<AngleSuggestion> => {
    const input = suggestAnglesRequest.parse(body);
    const sourceText = redactSecrets(input.source.text);
    const taskInput = { source: { ...input.source, text: sourceText.text }, platform: input.platform };
    const requestHash = createHash('sha256').update(JSON.stringify(['angles', input.brand_id, taskInput])).digest('hex');
    const existing = await findRunByKey(app.pool, actor, input.idempotency_key);

    if (existing !== undefined) {
        return settle(existing, requestHash, true);
    }

    const brand = await findBrand(app.pool, actor, input.brand_id);

    if (brand.status === 'archived') {
        throw new ServiceError('brand_archived', 'Restore this brand before using it.');
    }

    const context = await assembleContext(app.pool, actor, brand, {
        topic: taskInput.source.text.slice(0, 500),
        instructions: '',
        pillar_entry_id: null,
        platform: input.platform,
        objective: null,
    });

    if (sourceText.count > 0) {
        context.warnings.push(`${sourceText.count} secret-looking value(s) were removed from the source post.`);
    }

    const task = anglesSuggestTask;
    const recorded = await recordAndRun(app, actor, requestId, {
        task,
        brandId: brand.id,
        idempotencyKey: input.idempotency_key,
        requestHash,
        input: { ...taskInput, secrets_redacted: sourceText.count },
        references: context.references,
        warnings: context.warnings,
        prompt: task.render(taskInput, context),
        validate: (output) => task.validate(output, taskInput, context),
        workspaceKey,
    });

    return settle(recorded.row, requestHash, recorded.raced);
};
