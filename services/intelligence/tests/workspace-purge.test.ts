import { describe, expect, it } from 'vitest';

import { admin, call, draftRequest, makeBrand, makeEntry, member, useHarness } from './helpers.ts';

const h = useHarness();

const fact = { kind: 'fact', title: 'Founded Kaizen Ventures', body: 'I founded Kaizen Ventures in 2021.' };

const rowsOf = async (workspaceId: string): Promise<Record<string, number>> => {
    const counts: Record<string, number> = {};

    for (const table of ['brands', 'brand_entries', 'brand_events', 'generation_runs', 'generation_attempts', 'workspace_budgets']) {
        const { rows } = await h.pool.query(`SELECT count(*)::int AS n FROM ${table} WHERE workspace_id = $1`, [workspaceId]);
        counts[table] = (rows[0] as { n: number }).n;
    }

    return counts;
};

describe('workspace purge', () => {
    it('deletes everything the workspace kept, history included, and nothing of another workspace', async () => {
        const owner = admin();
        const other = admin();
        const brandId = await makeBrand(h, owner);
        const entry = await makeEntry(h, owner, brandId, fact);
        await call(h, owner, 'PATCH', `/v1/brands/${brandId}/entries/${entry.entry_id}`, { title: 'Founded Kaizen', body: 'Founded in 2021.' });
        await call(h, owner, 'POST', '/v1/generations', draftRequest(brandId));
        await call(h, owner, 'PUT', '/v1/usage/budget', { monthly_cost_limit_micros: 1000000, monthly_request_limit: 50, per_minute_request_limit: 5 });
        const otherBrand = await makeBrand(h, other);
        await makeEntry(h, other, otherBrand, fact);

        expect((await rowsOf(owner.workspaceId)).brand_entries).toBeGreaterThan(0);

        const response = await call(h, owner, 'DELETE', '/v1/workspace');

        expect(response.statusCode).toBe(204);
        expect(Object.values(await rowsOf(owner.workspaceId)).every((count) => count === 0)).toBe(true);
        expect((await rowsOf(other.workspaceId)).brand_entries).toBe(1);
    });

    it('succeeds again on a workspace that has nothing left', async () => {
        const owner = admin();

        expect((await call(h, owner, 'DELETE', '/v1/workspace')).statusCode).toBe(204);
    });

    it('needs the purge ability', async () => {
        const reader = member(admin().workspaceId);

        expect((await call(h, reader, 'DELETE', '/v1/workspace')).statusCode).toBe(403);
    });

    it('keeps history append-only outside a purge of its own workspace', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const entry = await makeEntry(h, owner, brandId, fact);

        await expect(
            h.pool.query(
                `WITH flag AS (SELECT set_config('intelligence.purge_workspace', $2, false)) DELETE FROM brand_entries WHERE id = $1 AND EXISTS (SELECT 1 FROM flag)`,
                [entry.id, admin().workspaceId],
            ),
        ).rejects.toThrow(/append-only/);
    });
});
