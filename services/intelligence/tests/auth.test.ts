import { randomUUID } from 'node:crypto';

import { describe, expect, it } from 'vitest';

import { admin, call, json, member, token, useHarness } from './helpers.ts';

const h = useHarness();

const getBrands = (authorization: string | undefined) =>
    h.app.inject({ method: 'GET', url: '/v1/brands', ...(authorization === undefined ? {} : { headers: { authorization } }) });

const reasonOf = (response: { json: () => unknown }): string => (response.json() as { error: { details: { reason: string } } }).error.details.reason;

describe('service assertions', () => {
    it('accepts a valid assertion', async () => {
        const response = await getBrands(`Bearer ${token(h.config, admin())}`);

        expect(response.statusCode).toBe(200);
        expect(response.headers['x-request-id']).toBeTypeOf('string');
    });

    it('refuses a request without an assertion', async () => {
        const response = await getBrands(undefined);

        expect(response.statusCode).toBe(401);
        expect(reasonOf(response)).toBe('missing');
    });

    it.each([
        ['malformed', 'not-a-token'],
        ['malformed', 'a.b'],
    ])('refuses a %s assertion', async (reason, value) => {
        const response = await getBrands(`Bearer ${value}`);

        expect(response.statusCode).toBe(401);
        expect(reasonOf(response)).toBe(reason);
    });

    it('refuses an assertion signed with another secret', async () => {
        const response = await getBrands(`Bearer ${token(h.config, admin(), {}, 'x'.repeat(64))}`);

        expect(reasonOf(response)).toBe('bad_signature');
    });

    it('refuses an unsigned "none" assertion even with a valid payload', async () => {
        const [, payload] = token(h.config, admin()).split('.');
        const header = Buffer.from(JSON.stringify({ alg: 'none', typ: 'JWT' })).toString('base64url');
        const response = await getBrands(`Bearer ${header}.${payload}.`);

        expect(response.statusCode).toBe(401);
    });

    it('refuses a tampered workspace claim', async () => {
        const [header, payload, signature] = token(h.config, admin()).split('.') as [string, string, string];
        const claims = JSON.parse(Buffer.from(payload, 'base64url').toString()) as Record<string, unknown>;
        const forged = Buffer.from(JSON.stringify({ ...claims, wid: randomUUID() })).toString('base64url');
        const response = await getBrands(`Bearer ${header}.${forged}.${signature}`);

        expect(reasonOf(response)).toBe('bad_signature');
    });

    it.each([
        ['wrong_issuer', { iss: 'someone-else' }],
        ['wrong_audience', { aud: 'another-service' }],
    ])('refuses an assertion with the %s', async (reason, overrides) => {
        const response = await getBrands(`Bearer ${token(h.config, admin(), overrides)}`);

        expect(reasonOf(response)).toBe(reason);
    });

    it('refuses an expired assertion', async () => {
        const now = Math.floor(Date.now() / 1000);
        const response = await getBrands(`Bearer ${token(h.config, admin(), { iat: now - 120, exp: now - 60 })}`);

        expect(reasonOf(response)).toBe('expired');
    });

    it('refuses an assertion issued in the future', async () => {
        const now = Math.floor(Date.now() / 1000);
        const response = await getBrands(`Bearer ${token(h.config, admin(), { iat: now + 300, exp: now + 330 })}`);

        expect(reasonOf(response)).toBe('not_yet_valid');
    });

    it('refuses an assertion that lives longer than allowed', async () => {
        const now = Math.floor(Date.now() / 1000);
        const response = await getBrands(`Bearer ${token(h.config, admin(), { iat: now, exp: now + 3600 })}`);

        expect(reasonOf(response)).toBe('lifetime_too_long');
    });

    it('refuses an assertion granting an unknown ability', async () => {
        const response = await getBrands(`Bearer ${token(h.config, admin(), { abl: ['publish.now' as never] })}`);

        expect(reasonOf(response)).toBe('malformed');
    });

    it('refuses a replayed assertion', async () => {
        const once = `Bearer ${token(h.config, admin())}`;

        expect((await getBrands(once)).statusCode).toBe(200);

        const replayed = await getBrands(once);

        expect(replayed.statusCode).toBe(401);
        expect(reasonOf(replayed)).toBe('replayed');
    });

    it('keeps liveness open and readiness honest', async () => {
        expect((await h.app.inject({ method: 'GET', url: '/health' })).statusCode).toBe(200);
        expect(json(await h.app.inject({ method: 'GET', url: '/ready' }))).toEqual({ status: 'ready' });
    });
});

describe('abilities', () => {
    it('lets a member read but not write the Brand Brain', async () => {
        const owner = admin();
        const reader = member(owner.workspaceId);

        expect((await call(h, reader, 'GET', '/v1/brands')).statusCode).toBe(200);

        const refused = await call(h, reader, 'POST', '/v1/brands', { name: 'Mine now' });

        expect(refused.statusCode).toBe(403);
        expect(json<{ error: { code: string } }>(refused).error.code).toBe('forbidden');
    });

    it('refuses generation without the draft ability', async () => {
        const reader = { ...admin(), abilities: ['brand.read'] as const };
        const response = await call(h, reader, 'POST', '/v1/generations', {});

        expect(response.statusCode).toBe(403);
    });

    it('refuses budget changes without the budget ability', async () => {
        const owner = admin();
        const response = await call(h, member(owner.workspaceId), 'PUT', '/v1/usage/budget', {
            monthly_cost_limit_micros: 1,
            monthly_request_limit: 1,
            per_minute_request_limit: 1,
        });

        expect(response.statusCode).toBe(403);
    });
});
