import type { Config } from '../config.ts';
import type { Queryable } from '../db/pool.ts';
import { ServiceError } from '../http/errors.ts';

export type Budget = {
    monthlyCostLimitMicros: number;
    monthlyRequestLimit: number;
    perMinuteRequestLimit: number;
    isDefault: boolean;
};

/** Budgets run per calendar month in UTC. */
export const monthWindow = (now: Date): { startsAt: Date; endsAt: Date } => ({
    startsAt: new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), 1)),
    endsAt: new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth() + 1, 1)),
});

export const budgetFor = async (db: Queryable, workspaceId: string, defaults: Config['gateway']['defaultBudget']): Promise<Budget> => {
    const { rows } = await db.query(
        'SELECT monthly_cost_limit_micros, monthly_request_limit, per_minute_request_limit FROM workspace_budgets WHERE workspace_id = $1',
        [workspaceId],
    );
    const row = rows[0] as { monthly_cost_limit_micros: number; monthly_request_limit: number; per_minute_request_limit: number } | undefined;

    if (row === undefined) {
        return { ...defaults, isDefault: true };
    }

    return {
        monthlyCostLimitMicros: row.monthly_cost_limit_micros,
        monthlyRequestLimit: row.monthly_request_limit,
        perMinuteRequestLimit: row.per_minute_request_limit,
        isDefault: false,
    };
};

/**
 * Serialises budget decisions for one workspace until the surrounding transaction ends, so two
 * concurrent requests cannot both pass a check that only one of them fits.
 */
export const lockWorkspaceBudget = async (db: Queryable, workspaceId: string): Promise<void> => {
    await db.query("SELECT pg_advisory_xact_lock(hashtext('intelligence-budget:' || $1))", [workspaceId]);
};

/**
 * A run still `reserved` long after its deadline belongs to a process that died. It is closed
 * as failed and keeps its reservation as its estimated cost: the provider may have been
 * called, and an unknown cost must not free budget.
 */
export const reclaimAbandonedRuns = async (db: Queryable, workspaceId: string, deadlineMs: number, now: Date): Promise<number> => {
    const { rowCount } = await db.query(
        `UPDATE generation_runs
            SET status = 'failed', error_code = 'abandoned', error_message = 'The service stopped before this draft finished.',
                estimated_cost_micros = COALESCE(estimated_cost_micros, reserved_cost_micros), completed_at = $3
          WHERE workspace_id = $1 AND status = 'reserved' AND created_at < $3::timestamptz - make_interval(secs => $2)`,
        [workspaceId, (deadlineMs * 2) / 1000, now],
    );

    return rowCount ?? 0;
};

type Spend = { requests: number; lastMinute: number; committedMicros: number };

const spendSince = async (db: Queryable, workspaceId: string, now: Date): Promise<Spend> => {
    const { startsAt } = monthWindow(now);
    const { rows } = await db.query(
        `SELECT count(*)::int AS requests,
                count(*) FILTER (WHERE created_at > $3::timestamptz - interval '60 seconds')::int AS last_minute,
                COALESCE(sum(CASE WHEN status = 'reserved' THEN reserved_cost_micros
                                  ELSE COALESCE(actual_cost_micros, estimated_cost_micros, 0) END), 0)::bigint AS committed
           FROM generation_runs
          WHERE workspace_id = $1 AND created_at >= $2`,
        [workspaceId, startsAt, now],
    );
    const row = rows[0] as { requests: number; last_minute: number; committed: number };

    return { requests: row.requests, lastMinute: row.last_minute, committedMicros: row.committed };
};

/**
 * Checks the per-minute rate, the monthly request count and the monthly spend before a run is
 * reserved. Spend uses the provider-reported cost where one exists and the estimate otherwise;
 * in-flight runs count at their reservation. Call inside the workspace budget lock.
 */
export const assertWithinBudget = async (db: Queryable, workspaceId: string, budget: Budget, reservationMicros: number, now: Date): Promise<void> => {
    const spend = await spendSince(db, workspaceId, now);

    if (spend.lastMinute >= budget.perMinuteRequestLimit) {
        throw new ServiceError('rate_limited', 'Too many drafts in the last minute. Wait a moment and try again.', {
            retry_after_seconds: 60,
        });
    }

    if (spend.requests >= budget.monthlyRequestLimit) {
        throw new ServiceError('budget_exceeded', 'This workspace reached its monthly draft limit.', { limit: 'requests' });
    }

    if (spend.committedMicros + reservationMicros > budget.monthlyCostLimitMicros) {
        throw new ServiceError('budget_exceeded', 'This workspace reached its monthly AI budget.', { limit: 'cost' });
    }
};
