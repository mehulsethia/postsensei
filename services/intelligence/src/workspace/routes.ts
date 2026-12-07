import type { FastifyInstance } from 'fastify';

import { transaction, type Pool } from '../db/pool.ts';
import { actorWith, type AppContext } from '../http/app.ts';

/**
 * Deletes everything the service keeps for a workspace: brands, every entry version and event,
 * drafts, attempts and the budget. Laravel calls it when a workspace is deleted, so the privacy
 * policy's deletion promise holds here too. Entry history is append-only (migration 0001); the
 * guard lets these rows go only inside this transaction, for this workspace (migration 0004).
 * Deleting a workspace that has nothing left is not an error, so a retried purge succeeds.
 */
export const purgeWorkspace = async (pool: Pool, workspaceId: string): Promise<void> => {
    await transaction(pool, async (client) => {
        await client.query(`SELECT set_config('intelligence.purge_workspace', $1, true)`, [workspaceId]);
        await client.query('DELETE FROM generation_attempts WHERE workspace_id = $1', [workspaceId]);
        await client.query('DELETE FROM generation_runs WHERE workspace_id = $1', [workspaceId]);
        await client.query('DELETE FROM brand_events WHERE workspace_id = $1', [workspaceId]);
        await client.query('DELETE FROM brand_entries WHERE workspace_id = $1', [workspaceId]);
        await client.query('DELETE FROM brands WHERE workspace_id = $1', [workspaceId]);
        await client.query('DELETE FROM workspace_budgets WHERE workspace_id = $1', [workspaceId]);
    });
};

export const registerWorkspaceRoutes = (app: FastifyInstance, context: AppContext): void => {
    app.delete('/workspace', async (request, reply) => {
        const actor = actorWith(request, 'workspace.purge');
        await purgeWorkspace(context.pool, actor.workspaceId);

        return reply.status(204).send();
    });
};
