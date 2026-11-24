import { createHash, randomUUID } from 'node:crypto';

import type { z } from 'zod';

import type { Actor } from '../auth/assertion.ts';
import { findBrand } from '../brand/service.ts';
import { assembleContext } from '../context/assemble.ts';
import { generateDraftRequest, type DraftOutput, type generationSchema } from '../contracts/v1.ts';
import { transaction, type Pool, type Queryable } from '../db/pool.ts';
import { assertWithinBudget, budgetFor, lockWorkspaceBudget, reclaimAbandonedRuns } from '../gateway/budget.ts';
import { estimateCostMicros, estimateTokens, priceFor } from '../gateway/pricing.ts';
import { redactSecrets } from '../gateway/redact.ts';
import { runWithRetries } from '../gateway/run.ts';
import type { AppContext } from '../http/app.ts';
import { notFound, ServiceError } from '../http/errors.ts';
import { draftGenerateTask } from '../tasks/draft-generate/index.ts';

export type Generation = z.infer<typeof generationSchema>;

type Row = Record<string, unknown>;

const RUN_COLUMNS = `id, brand_id, user_id, status, task, task_version, prompt_hash, output_schema_version, provider, model, output, context,
    context_warnings, input_tokens, output_tokens, estimated_cost_micros, actual_cost_micros, price_version, attempts, latency_ms,
    error_code, error_message, request_hash, created_at`;

const toGeneration = (row: Row, replayed: boolean): Generation => ({
    id: row.id as string,
    brand_id: row.brand_id as string,
    status: row.status as Generation['status'],
    task: row.task as string,
    task_version: row.task_version as string,
    prompt_hash: row.prompt_hash as string,
    output_schema_version: row.output_schema_version as string,
    provider: row.provider as string,
    model: row.model as string,
    output: row.output as DraftOutput | null,
    context: row.context as Generation['context'],
    context_warnings: row.context_warnings as string[],
    usage: {
        input_tokens: row.input_tokens as number | null,
        output_tokens: row.output_tokens as number | null,
        estimated_cost_micros: row.estimated_cost_micros as number | null,
        actual_cost_micros: row.actual_cost_micros as number | null,
        price_version: row.price_version as string,
    },
    attempts: row.attempts as number,
    latency_ms: row.latency_ms as number | null,
    error_code: row.error_code as string | null,
    created_at: (row.created_at as Date).toISOString(),
    replayed,
});

const findRunByKey = async (db: Queryable, actor: Actor, key: string): Promise<Row | undefined> => {
    const { rows } = await db.query(`SELECT ${RUN_COLUMNS} FROM generation_runs WHERE workspace_id = $1 AND idempotency_key = $2`, [actor.workspaceId, key]);

    return rows[0] as Row | undefined;
};

const failure = (row: Row): ServiceError =>
    new ServiceError('generation_failed', 'The draft could not be generated. Try again, or adjust the topic.', {
        generation_id: row.id,
        reason: row.error_code,
    });

/** What a repeated request with the same idempotency key gets back. */
const replay = (row: Row, requestHash: string): Generation => {
    if (row.request_hash !== requestHash) {
        throw new ServiceError('idempotency_conflict', 'This request key was already used for a different request.');
    }

    if (row.status === 'reserved') {
        throw new ServiceError('generation_in_progress', 'This draft is still being generated.', { generation_id: row.id });
    }

    if (row.status === 'failed') {
        throw failure(row);
    }

    return toGeneration(row, true);
};

const isUniqueViolation = (error: unknown): boolean =>
    typeof error === 'object' && error !== null && 'code' in error && (error as { code: unknown }).code === '23505';

/**
 * Generates one brand-grounded draft. The run is recorded before the provider is called, with
 * its budget reservation, prompt version and the exact entry versions used, and finalised with
 * the output, usage and outcome. A repeated request with the same key returns the stored run.
 */
export const generateDraft = async (app: AppContext, actor: Actor, requestId: string, body: unknown): Promise<Generation> => {
    const { pool, provider, config } = app;
    const input = generateDraftRequest.parse(body);
    const topic = redactSecrets(input.topic);
    const instructions = redactSecrets(input.instructions);
    const taskInput = { ...input, topic: topic.text, instructions: instructions.text };

    const requestHash = createHash('sha256')
        .update(
            JSON.stringify([input.brand_id, input.objective, input.pillar_entry_id, taskInput.topic, taskInput.instructions, input.platform, input.length]),
        )
        .digest('hex');

    const existing = await findRunByKey(pool, actor, input.idempotency_key);

    if (existing !== undefined) {
        return replay(existing, requestHash);
    }

    const brand = await findBrand(pool, actor, input.brand_id);

    if (brand.status === 'archived') {
        throw new ServiceError('brand_archived', 'Restore this brand before generating drafts with it.');
    }

    const task = draftGenerateTask;
    const model = task.routes[provider.name];

    if (model === undefined) {
        throw new Error(`Task ${task.id}@${task.version} has no route for provider ${provider.name}.`);
    }

    const price = priceFor(provider.name, model);
    const context = await assembleContext(pool, actor, brand, taskInput);
    const redactedFromRequest = topic.count + instructions.count;

    if (redactedFromRequest > 0) {
        context.warnings.push(`${redactedFromRequest} secret-looking value(s) were removed from your topic or instructions.`);
    }

    const prompt = task.render(taskInput, context);
    const promptTokens = estimateTokens(`${prompt.system}\n${prompt.messages.map((m) => m.content).join('\n')}`);
    const reservation = estimateCostMicros(price, promptTokens * task.maxAttempts, task.maxOutputTokens * task.maxAttempts);
    const runId = randomUUID();
    const now = app.now();

    try {
        await transaction(pool, async (client) => {
            await lockWorkspaceBudget(client, actor.workspaceId);
            await reclaimAbandonedRuns(client, actor.workspaceId, config.gateway.deadlineMs, now);
            await assertWithinBudget(client, actor.workspaceId, await budgetFor(client, actor.workspaceId, config.gateway.defaultBudget), reservation, now);

            await client.query(
                `INSERT INTO generation_runs (id, workspace_id, brand_id, user_id, request_id, idempotency_key, request_hash, task, task_version,
                        prompt_hash, output_schema_version, status, provider, model, input, context, context_warnings, reserved_cost_micros,
                        price_version, created_at)
                 VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, 'reserved', $12, $13, $14, $15, $16, $17, $18, $19)`,
                [
                    runId,
                    actor.workspaceId,
                    brand.id,
                    actor.userId,
                    requestId,
                    input.idempotency_key,
                    requestHash,
                    task.id,
                    task.version,
                    task.promptHash,
                    task.outputSchemaVersion,
                    provider.name,
                    model,
                    { ...taskInput, pillar_entry_id: input.pillar_entry_id, secrets_redacted: redactedFromRequest },
                    JSON.stringify(context.references),
                    JSON.stringify(context.warnings),
                    reservation,
                    price.version,
                    now,
                ],
            );
        });
    } catch (error) {
        if (isUniqueViolation(error)) {
            const raced = await findRunByKey(pool, actor, input.idempotency_key);

            if (raced !== undefined) {
                return replay(raced, requestHash);
            }
        }

        throw error;
    }

    const startedAt = Date.now();
    const result = await runWithRetries(pool, {
        runId,
        workspaceId: actor.workspaceId,
        requestId,
        provider,
        model,
        price,
        system: prompt.system,
        messages: prompt.messages,
        responseSchema: task.responseSchema,
        outputSchema: task.outputSchema,
        validate: (output) => task.validate(output, taskInput, context),
        maxOutputTokens: task.maxOutputTokens,
        temperature: task.temperature,
        maxAttempts: task.maxAttempts,
        deadline: startedAt + config.gateway.deadlineMs,
        now: () => Date.now(),
    });

    const { rows } = await pool.query(
        `UPDATE generation_runs
            SET status = $3, output = $4, input_tokens = $5, output_tokens = $6, estimated_cost_micros = $7, actual_cost_micros = $8,
                attempts = $9, latency_ms = $10, error_code = $11, error_message = $12, completed_at = now()
          WHERE workspace_id = $1 AND id = $2
          RETURNING ${RUN_COLUMNS}`,
        [
            actor.workspaceId,
            runId,
            result.ok ? 'succeeded' : 'failed',
            result.ok ? result.output : null,
            result.usage.inputTokens,
            result.usage.outputTokens,
            result.usage.estimatedCostMicros,
            result.usage.actualCostMicros,
            result.attempts,
            Date.now() - startedAt,
            result.ok ? null : result.errorCode,
            result.ok ? null : result.errorMessage,
        ],
    );
    const row = rows[0] as Row;

    if (!result.ok) {
        throw failure(row);
    }

    return toGeneration(row, false);
};

export const getGeneration = async (pool: Pool, actor: Actor, generationId: string): Promise<Generation> => {
    const { rows } = await pool.query(`SELECT ${RUN_COLUMNS} FROM generation_runs WHERE workspace_id = $1 AND id = $2`, [actor.workspaceId, generationId]);
    const row = rows[0] as Row | undefined;

    if (row === undefined) {
        throw notFound('Generation');
    }

    return toGeneration(row, false);
};

export const listGenerations = async (pool: Pool, actor: Actor, brandId: string, limit = 20): Promise<Generation[]> => {
    await findBrand(pool, actor, brandId);

    const { rows } = await pool.query(
        `SELECT ${RUN_COLUMNS} FROM generation_runs WHERE workspace_id = $1 AND brand_id = $2 ORDER BY created_at DESC LIMIT $3`,
        [actor.workspaceId, brandId, limit],
    );

    return rows.map((row: Row) => toGeneration(row, false));
};
