import type { FastifyInstance } from 'fastify';
import { z } from 'zod';

import { parseParams } from '../brand/routes.ts';
import { workspaceKeyFrom } from '../gateway/workspace-key.ts';
import { actorWith, type AppContext } from '../http/app.ts';
import { suggestAngles } from './angles.ts';
import { generateDraft, getGeneration } from './service.ts';

export const registerGenerationRoutes = (app: FastifyInstance, context: AppContext): void => {
    app.post('/generations', async (request, reply) => {
        const actor = actorWith(request, 'draft.generate');
        const generation = await generateDraft(context, actor, request.id, request.body, workspaceKeyFrom(request));

        return reply.status(generation.replayed ? 200 : 201).send({ data: generation });
    });

    app.post('/angles', async (request, reply) => {
        const actor = actorWith(request, 'draft.generate');
        const suggestion = await suggestAngles(context, actor, request.id, request.body, workspaceKeyFrom(request));

        return reply.status(suggestion.replayed ? 200 : 201).send({ data: suggestion });
    });

    app.get('/generations/:generationId', async (request) => {
        const actor = actorWith(request, 'brand.read');
        const { generationId } = parseParams(z.object({ generationId: z.uuid() }), request.params);

        return { data: await getGeneration(context.pool, actor, generationId) };
    });
};
