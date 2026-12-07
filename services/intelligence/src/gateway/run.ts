import { randomUUID } from 'node:crypto';
import { setTimeout as sleep } from 'node:timers/promises';

import type { z } from 'zod';

import type { Pool } from '../db/pool.ts';
import { estimateCostMicros, estimateTokens, type Price } from './pricing.ts';
import { ProviderError, type Provider, type ProviderMessage } from './types.ts';

export type AttemptOutcome = 'succeeded' | 'invalid_output' | 'provider_error' | 'timeout';

export type RunUsage = {
    inputTokens: number;
    outputTokens: number;
    estimatedCostMicros: number;
    /** Sum of provider-reported costs, or null when any attempt reported none. */
    actualCostMicros: number | null;
};

/** One provider the run may use, with the model and price it runs at. */
export type Route = { provider: Provider; model: string; price: Price };

export type RunResult<T> =
    | { ok: true; output: T; attempts: number; usage: RunUsage; route: Route }
    | { ok: false; errorCode: string; errorMessage: string; attempts: number; usage: RunUsage; route: Route };

export type RunSpec<T> = {
    runId: string;
    workspaceId: string;
    requestId: string;
    /** Providers in order: the first is tried, and each failover error moves to the next. */
    routes: [Route, ...Route[]];
    system: string;
    messages: ProviderMessage[];
    responseSchema: { name: string; schema: Record<string, unknown> };
    outputSchema: z.ZodType<T>;
    /** Rules a schema cannot express. Returns problems, empty when the output is acceptable. */
    validate: (output: T) => string[];
    maxOutputTokens: number;
    temperature: number;
    maxAttempts: number;
    deadline: number;
    now: () => number;
};

const BASE_BACKOFF_MS = 200;
const MAX_BACKOFF_MS = 2000;

const backoff = (attempt: number): number => {
    const ceiling = Math.min(MAX_BACKOFF_MS, BASE_BACKOFF_MS * 2 ** (attempt - 1));

    return Math.floor(ceiling / 2 + Math.random() * (ceiling / 2));
};

type Parsed<T> = { ok: true; output: T } | { ok: false; problems: string[] };

/**
 * The JSON object in a model's answer. Providers without native structured output (Claude
 * through its OpenAI-compatible endpoint) may wrap it in a code fence or a sentence, so the
 * outermost braces are tried when the whole text is not JSON.
 */
const jsonIn = (text: string): unknown => {
    try {
        return JSON.parse(text);
    } catch {
        const start = text.indexOf('{');
        const end = text.lastIndexOf('}');

        if (start === -1 || end <= start) {
            throw new SyntaxError('No JSON object in the response.');
        }

        return JSON.parse(text.slice(start, end + 1));
    }
};

const parseOutput = <T>(text: string, spec: RunSpec<T>): Parsed<T> => {
    let json: unknown;

    try {
        json = jsonIn(text);
    } catch {
        return { ok: false, problems: ['the response was not valid JSON.'] };
    }

    const parsed = spec.outputSchema.safeParse(json);

    if (!parsed.success) {
        return { ok: false, problems: parsed.error.issues.slice(0, 5).map((issue) => `${issue.path.join('.') || 'output'}: ${issue.message}`) };
    }

    const problems = spec.validate(parsed.data);

    if (problems.length > 0) {
        return { ok: false, problems };
    }

    return { ok: true, output: parsed.data };
};

/**
 * Calls the provider until it returns a valid output, the attempts run out or the deadline
 * passes. Transient provider errors and invalid outputs are retried with jittered backoff;
 * an invalid output is retried once more with the problems spelled out. Non-retriable
 * errors stop at once. A failover error (free allowance spent, rate limited, no credits)
 * moves to the next route at once without using up a retry. Every attempt is written to
 * generation_attempts with the provider and model that ran it.
 */
export const runWithRetries = async <T>(pool: Pool, spec: RunSpec<T>): Promise<RunResult<T>> => {
    const usage: RunUsage = { inputTokens: 0, outputTokens: 0, estimatedCostMicros: 0, actualCostMicros: 0 };
    let messages = spec.messages;
    let lastError = { code: 'generation_failed', message: 'The draft could not be generated.' };
    let attempt = 0;
    let failovers = 0;
    let routeIndex = 0;
    let route = spec.routes[0];

    while (attempt < spec.maxAttempts + failovers) {
        const remaining = spec.deadline - spec.now();

        if (remaining <= 0) {
            lastError = { code: 'deadline_exceeded', message: 'The draft took too long to generate.' };
            break;
        }

        attempt++;
        const startedAt = spec.now();
        let outcome: AttemptOutcome = 'provider_error';
        let errorCode: string | null = null;
        let inputTokens: number | null = null;
        let outputTokens: number | null = null;
        let reportedCost: number | null = null;
        let providerRequestId: string | null = null;
        let retriable = true;
        let failover = false;
        let result: Parsed<T> | null = null;

        try {
            const response = await route.provider.generate({
                model: route.model,
                system: spec.system,
                messages,
                responseSchema: spec.responseSchema,
                maxOutputTokens: spec.maxOutputTokens,
                temperature: spec.temperature,
                requestId: spec.requestId,
                signal: AbortSignal.timeout(remaining),
            });

            providerRequestId = response.providerRequestId;
            reportedCost = response.reportedCostMicros;
            inputTokens = response.usage.inputTokens ?? estimateTokens(`${spec.system}\n${messages.map((m) => m.content).join('\n')}`);
            outputTokens = response.usage.outputTokens ?? estimateTokens(response.text);
            result = parseOutput(response.text, spec);

            if (result.ok) {
                outcome = 'succeeded';
            } else {
                outcome = 'invalid_output';
                errorCode = 'invalid_output';
                lastError = { code: 'invalid_output', message: `The model returned a draft that failed validation: ${result.problems.join(' ')}` };
                messages = [
                    ...spec.messages,
                    { role: 'assistant', content: response.text.slice(0, 4000) },
                    { role: 'user', content: `That response was rejected: ${result.problems.join(' ')} Respond again with one JSON object that fixes this.` },
                ];
            }
        } catch (error) {
            if (error instanceof ProviderError) {
                outcome = error.code === 'timeout' ? 'timeout' : 'provider_error';
                errorCode = error.code;
                retriable = error.retriable;
                failover = error.failover;
                lastError = { code: `provider_${error.code}`, message: error.message };
            } else if (error instanceof Error && (error.name === 'TimeoutError' || error.name === 'AbortError')) {
                outcome = 'timeout';
                errorCode = 'timeout';
                lastError = { code: 'provider_timeout', message: 'The model provider did not answer in time.' };
            } else {
                throw error;
            }
        }

        const attemptCost = estimateCostMicros(route.price, inputTokens ?? 0, outputTokens ?? 0);
        usage.inputTokens += inputTokens ?? 0;
        usage.outputTokens += outputTokens ?? 0;
        usage.estimatedCostMicros += attemptCost;
        usage.actualCostMicros = reportedCost === null || usage.actualCostMicros === null ? null : usage.actualCostMicros + reportedCost;

        await pool.query(
            `INSERT INTO generation_attempts (id, workspace_id, run_id, attempt, provider, model, outcome, error_code, input_tokens,
                    output_tokens, estimated_cost_micros, actual_cost_micros, provider_request_id, latency_ms)
             VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, $13, $14)`,
            [
                randomUUID(),
                spec.workspaceId,
                spec.runId,
                attempt,
                route.provider.name,
                route.model,
                outcome,
                errorCode,
                inputTokens,
                outputTokens,
                inputTokens === null ? null : attemptCost,
                reportedCost,
                providerRequestId,
                Math.max(0, spec.now() - startedAt),
            ],
        );

        if (result?.ok === true) {
            return { ok: true, output: result.output, attempts: attempt, usage, route };
        }

        const next = spec.routes[routeIndex + 1];

        if (failover && next !== undefined) {
            routeIndex++;
            route = next;
            failovers++;
            continue;
        }

        if (!retriable) {
            break;
        }

        if (attempt < spec.maxAttempts) {
            const wait = backoff(attempt);

            if (spec.now() + wait >= spec.deadline) {
                break;
            }

            await sleep(wait);
        }
    }

    return { ok: false, errorCode: lastError.code, errorMessage: lastError.message.slice(0, 1000), attempts: attempt, usage, route };
};
