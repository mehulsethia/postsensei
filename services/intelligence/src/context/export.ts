import type { FastifyInstance } from 'fastify';
import { z } from 'zod';

import type { Actor } from '../auth/assertion.ts';
import { parseParams } from '../brand/routes.ts';
import { findBrand } from '../brand/service.ts';
import { brandContextRequest } from '../contracts/v1.ts';
import type { Queryable } from '../db/pool.ts';
import { actorWith, type AppContext } from '../http/app.ts';
import { ServiceError } from '../http/errors.ts';
import { assembleContext, type ContextItem, type ContextReference } from './assemble.ts';

/** A pillar a caller may pass back as `pillar_entry_id`. Private pillars are left out. */
export type ExportedPillar = { entry_id: string; title: string };

/**
 * The Brand Brain as a model outside this service may see it. Built by the same assembly as
 * generation, so private entries and unconfirmed facts never leave. The output-only rule
 * terms (`forbiddenTerms`) are not exported: they include the terms of private exclusions.
 */
export type ExportedContext = {
    brand: { id: string; name: string; description: string };
    identity: ContextItem[];
    voice: ContextItem[];
    use_terms: string[];
    avoid_terms: string[];
    exclusions: ContextItem[];
    corrections: ContextItem[];
    pillar: ContextItem | null;
    pillars: ExportedPillar[];
    knowledge: ContextItem[];
    samples: ContextItem[];
    references: ContextReference[];
    warnings: string[];
};

const loadPillars = async (db: Queryable, actor: Actor, brandId: string): Promise<ExportedPillar[]> => {
    const { rows } = await db.query(
        `SELECT entry_id, title FROM brand_entries
          WHERE workspace_id = $1 AND brand_id = $2 AND status = 'active' AND kind = 'pillar' AND sensitivity = 'normal'
          ORDER BY created_at`,
        [actor.workspaceId, brandId],
    );

    return rows as ExportedPillar[];
};

export const exportContext = async (db: Queryable, actor: Actor, brandId: string, body: unknown): Promise<ExportedContext> => {
    const request = brandContextRequest.parse(body);
    const brand = await findBrand(db, actor, brandId);

    if (brand.status === 'archived') {
        throw new ServiceError('brand_archived', 'Restore this brand before using it.');
    }

    const context = await assembleContext(db, actor, brand, request);

    return {
        brand: { id: brand.id, name: context.brand.name, description: context.brand.description },
        identity: context.identity,
        voice: context.voice,
        use_terms: context.useTerms,
        avoid_terms: context.avoidTerms,
        exclusions: context.exclusions,
        corrections: context.corrections,
        pillar: context.pillar,
        pillars: await loadPillars(db, actor, brandId),
        knowledge: context.knowledge,
        samples: context.samples,
        references: context.references,
        warnings: context.warnings,
    };
};

export const registerContextRoutes = (app: FastifyInstance, { pool }: AppContext): void => {
    app.post('/brands/:brandId/context', async (request) => {
        const actor = actorWith(request, 'context.export');
        const { brandId } = parseParams(z.object({ brandId: z.uuid() }), request.params);

        return { data: await exportContext(pool, actor, brandId, request.body) };
    });
};
