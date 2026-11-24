import type { FastifyInstance } from 'fastify';
import type { z } from 'zod';

import type { Actor } from '../auth/assertion.ts';
import { updateBudgetRequest, type usageSummarySchema } from '../contracts/v1.ts';
import type { Pool } from '../db/pool.ts';
import { budgetFor, monthWindow } from '../gateway/budget.ts';
import { actorWith, type AppContext } from '../http/app.ts';

type UsageSummary = z.infer<typeof usageSummarySchema>;
type Totals = { requests: number; input_tokens: number; output_tokens: number; estimated_cost_micros: number; actual_cost_micros: number | null };

/**
 * Actual cost is summed only when every completed run in the group reported one; otherwise it
 * is null (unknown), never an estimate in disguise.
 */
const TOTALS = `count(*)::int AS requests,
    COALESCE(sum(input_tokens), 0)::int AS input_tokens,
    COALESCE(sum(output_tokens), 0)::int AS output_tokens,
    COALESCE(sum(COALESCE(estimated_cost_micros, reserved_cost_micros)), 0)::bigint AS estimated_cost_micros,
    CASE WHEN count(*) FILTER (WHERE actual_cost_micros IS NULL) = 0 AND count(*) > 0
         THEN sum(actual_cost_micros)::bigint END AS actual_cost_micros`;

export const usageSummary = async (pool: Pool, actor: Actor, app: AppContext): Promise<UsageSummary> => {
    const window = monthWindow(app.now());
    const params = [actor.workspaceId, window.startsAt, window.endsAt];
    const where = 'WHERE workspace_id = $1 AND created_at >= $2 AND created_at < $3';

    const [budget, totals, byModel] = await Promise.all([
        budgetFor(pool, actor.workspaceId, app.config.gateway.defaultBudget),
        pool.query(
            `SELECT ${TOTALS},
                    count(*) FILTER (WHERE status = 'succeeded')::int AS succeeded,
                    count(*) FILTER (WHERE status = 'failed')::int AS failed
               FROM generation_runs ${where}`,
            params,
        ),
        pool.query(`SELECT provider, model, ${TOTALS} FROM generation_runs ${where} GROUP BY provider, model ORDER BY provider, model`, params),
    ]);

    const total = totals.rows[0] as Totals & { succeeded: number; failed: number };

    return {
        period: { starts_at: window.startsAt.toISOString(), ends_at: window.endsAt.toISOString() },
        budget: {
            monthly_cost_limit_micros: budget.monthlyCostLimitMicros,
            monthly_request_limit: budget.monthlyRequestLimit,
            per_minute_request_limit: budget.perMinuteRequestLimit,
            is_default: budget.isDefault,
        },
        used: {
            requests: total.requests,
            succeeded: total.succeeded,
            failed: total.failed,
            input_tokens: total.input_tokens,
            output_tokens: total.output_tokens,
            estimated_cost_micros: total.estimated_cost_micros,
            actual_cost_micros: total.actual_cost_micros,
        },
        by_model: (byModel.rows as Array<Totals & { provider: string; model: string }>).map((row) => ({
            provider: row.provider,
            model: row.model,
            requests: row.requests,
            input_tokens: row.input_tokens,
            output_tokens: row.output_tokens,
            estimated_cost_micros: row.estimated_cost_micros,
            actual_cost_micros: row.actual_cost_micros,
        })),
    };
};

export const registerUsageRoutes = (app: FastifyInstance, context: AppContext): void => {
    app.get('/usage', async (request) => ({ data: await usageSummary(context.pool, actorWith(request, 'brand.read'), context) }));

    app.put('/usage/budget', async (request) => {
        const actor = actorWith(request, 'budget.manage');
        const input = updateBudgetRequest.parse(request.body);

        await context.pool.query(
            `INSERT INTO workspace_budgets (workspace_id, monthly_cost_limit_micros, monthly_request_limit, per_minute_request_limit, updated_by, updated_at)
             VALUES ($1, $2, $3, $4, $5, now())
             ON CONFLICT (workspace_id) DO UPDATE SET monthly_cost_limit_micros = EXCLUDED.monthly_cost_limit_micros,
                 monthly_request_limit = EXCLUDED.monthly_request_limit, per_minute_request_limit = EXCLUDED.per_minute_request_limit,
                 updated_by = EXCLUDED.updated_by, updated_at = now()`,
            [actor.workspaceId, input.monthly_cost_limit_micros, input.monthly_request_limit, input.per_minute_request_limit, actor.userId],
        );

        return { data: await usageSummary(context.pool, actor, context) };
    });
};
