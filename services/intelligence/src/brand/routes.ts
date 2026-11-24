import type { FastifyInstance } from 'fastify';
import { z } from 'zod';

import { changeEntryStatusRequest, createBrandRequest, createEntryRequest, reviseEntryRequest, updateBrandRequest } from '../contracts/v1.ts';
import { actorWith, type AppContext } from '../http/app.ts';
import { notFound } from '../http/errors.ts';
import { listGenerations } from '../generation/service.ts';
import {
    brandChanges,
    changeEntryStatus,
    createBrand,
    createEntry,
    entryHistory,
    findBrand,
    listBrands,
    listCurrentEntries,
    reviseEntry,
    updateBrand,
} from './service.ts';

const brandParams = z.object({ brandId: z.uuid() });
const entryParams = z.object({ brandId: z.uuid(), entryId: z.uuid() });

/** Path ids that are not UUIDs read as missing, not as a validation error. */
export const parseParams = <T extends z.ZodType>(schema: T, params: unknown): z.infer<T> => {
    const parsed = schema.safeParse(params);

    if (!parsed.success) {
        throw notFound('Resource');
    }

    return parsed.data;
};

export const registerBrandRoutes = (app: FastifyInstance, { pool }: AppContext): void => {
    app.get('/brands', async (request) => ({ data: await listBrands(pool, actorWith(request, 'brand.read')) }));

    app.post('/brands', async (request, reply) => {
        const actor = actorWith(request, 'brand.write');
        const brand = await createBrand(pool, actor, createBrandRequest.parse(request.body));

        return reply.status(201).send({ data: brand });
    });

    app.get('/brands/:brandId', async (request) => {
        const actor = actorWith(request, 'brand.read');
        const { brandId } = parseParams(brandParams, request.params);
        const brand = await findBrand(pool, actor, brandId);

        return { data: { ...brand, entries: await listCurrentEntries(pool, actor, brandId) } };
    });

    app.patch('/brands/:brandId', async (request) => {
        const actor = actorWith(request, 'brand.write');
        const { brandId } = parseParams(brandParams, request.params);

        return { data: await updateBrand(pool, actor, brandId, updateBrandRequest.parse(request.body)) };
    });

    app.get('/brands/:brandId/changes', async (request) => {
        const actor = actorWith(request, 'brand.read');
        const { brandId } = parseParams(brandParams, request.params);

        return { data: await brandChanges(pool, actor, brandId) };
    });

    app.get('/brands/:brandId/generations', async (request) => {
        const actor = actorWith(request, 'brand.read');
        const { brandId } = parseParams(brandParams, request.params);

        return { data: await listGenerations(pool, actor, brandId) };
    });

    app.post('/brands/:brandId/entries', async (request, reply) => {
        const actor = actorWith(request, 'brand.write');
        const { brandId } = parseParams(brandParams, request.params);
        const entry = await createEntry(pool, actor, brandId, createEntryRequest.parse(request.body));

        return reply.status(201).send({ data: entry });
    });

    app.post('/brands/:brandId/entries/:entryId/versions', async (request, reply) => {
        const actor = actorWith(request, 'brand.write');
        const { brandId, entryId } = parseParams(entryParams, request.params);
        const entry = await reviseEntry(pool, actor, brandId, entryId, reviseEntryRequest.parse(request.body));

        return reply.status(201).send({ data: entry });
    });

    app.post('/brands/:brandId/entries/:entryId/status', async (request) => {
        const actor = actorWith(request, 'brand.write');
        const { brandId, entryId } = parseParams(entryParams, request.params);

        return { data: await changeEntryStatus(pool, actor, brandId, entryId, changeEntryStatusRequest.parse(request.body)) };
    });

    app.get('/brands/:brandId/entries/:entryId/history', async (request) => {
        const actor = actorWith(request, 'brand.read');
        const { brandId, entryId } = parseParams(entryParams, request.params);

        return { data: await entryHistory(pool, actor, brandId, entryId) };
    });
};
