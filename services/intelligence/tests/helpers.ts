import { randomUUID } from 'node:crypto';

import type { FastifyInstance, LightMyRequestResponse } from 'fastify';
import { afterAll, beforeAll, beforeEach } from 'vitest';

import { sign, type AssertionClaims } from '../src/auth/assertion.ts';
import { loadConfig, type Config } from '../src/config.ts';
import { ABILITIES, type Ability } from '../src/contracts/v1.ts';
import { migrate } from '../src/db/migrator.ts';
import { createPool, type Pool } from '../src/db/pool.ts';
import { createFixtureProvider, type FixtureBehaviour, type FixtureProvider } from '../src/gateway/providers/fixture.ts';
import { buildApp } from '../src/http/app.ts';

export const baseConfig = (): Config => {
    const config = loadConfig();

    if (!config.database.database.endsWith('_test')) {
        throw new Error(`Refusing to run tests against ${config.database.database}: the database name must end in _test.`);
    }

    return config;
};

export type Harness = {
    config: Config;
    pool: Pool;
    provider: FixtureProvider;
    app: FastifyInstance;
    /** Rebuilds the app with a scripted provider (or a scripted failover chain) and/or config changes. */
    rebuild: (options?: { script?: FixtureBehaviour[]; chain?: FixtureProvider[]; config?: Partial<Config['gateway']> }) => Promise<void>;
};

/** Registers per-file setup: one pool, migrations, a clean schema before every test. */
export const useHarness = (): Harness => {
    const harness = {} as Harness;

    beforeAll(async () => {
        harness.config = baseConfig();
        harness.pool = createPool(harness.config.database);
        await migrate(harness.pool);
    });

    beforeEach(async () => {
        await harness.pool.query(
            'TRUNCATE generation_attempts, generation_runs, brand_events, brand_entries, brands, workspace_budgets, used_assertions',
        );
        harness.rebuild = async (options = {}) => {
            await harness.app?.close();
            harness.provider = createFixtureProvider(options.script ?? []);
            const [first = harness.provider, ...rest] = options.chain ?? [];
            harness.app = buildApp({
                config: { ...harness.config, gateway: { ...harness.config.gateway, ...options.config } },
                pool: harness.pool,
                providers: [first, ...rest],
                logger: false,
            });
            await harness.app.ready();
        };
        await harness.rebuild();
    });

    afterAll(async () => {
        await harness.app?.close();
        await harness.pool?.end();
    });

    return harness;
};

export type Identity = { userId: string; workspaceId: string; abilities: readonly Ability[] };

export const admin = (workspaceId: string = randomUUID()): Identity => ({ userId: randomUUID(), workspaceId, abilities: ABILITIES });
export const member = (workspaceId: string): Identity => ({ userId: randomUUID(), workspaceId, abilities: ['brand.read', 'draft.generate'] });

export const token = (config: Config, identity: Identity, overrides: Partial<AssertionClaims> = {}, secret = config.assertion.secret): string => {
    const now = Math.floor(Date.now() / 1000);

    return sign(secret, {
        iss: config.assertion.issuer,
        aud: config.assertion.audience,
        sub: identity.userId,
        wid: identity.workspaceId,
        abl: [...identity.abilities],
        iat: now,
        exp: now + 60,
        jti: randomUUID(),
        ...overrides,
    });
};

type Method = 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE';

export const call = async (harness: Harness, identity: Identity, method: Method, url: string, payload?: unknown): Promise<LightMyRequestResponse> =>
    harness.app.inject({
        method,
        url,
        headers: { authorization: `Bearer ${token(harness.config, identity)}` },
        ...(payload === undefined ? {} : { payload: payload as Record<string, unknown> }),
    });

export const json = <T = Record<string, unknown>>(response: LightMyRequestResponse): T => response.json() as T;

/** Creates a brand and returns its id. */
export const makeBrand = async (harness: Harness, identity: Identity, name = 'Personal brand'): Promise<string> => {
    const response = await call(harness, identity, 'POST', '/v1/brands', { name });

    if (response.statusCode !== 201) {
        throw new Error(`Brand creation failed: ${response.body}`);
    }

    return json<{ data: { id: string } }>(response).data.id;
};

export type EntryResponse = { data: { id: string; entry_id: string; version: number; status: string } };

export const makeEntry = async (harness: Harness, identity: Identity, brandId: string, entry: Record<string, unknown>): Promise<EntryResponse['data']> => {
    const response = await call(harness, identity, 'POST', `/v1/brands/${brandId}/entries`, entry);

    if (response.statusCode !== 201) {
        throw new Error(`Entry creation failed: ${response.body}`);
    }

    return json<EntryResponse>(response).data;
};

export const draftRequest = (brandId: string, overrides: Record<string, unknown> = {}): Record<string, unknown> => ({
    brand_id: brandId,
    idempotency_key: `key-${randomUUID()}`,
    objective: 'educate',
    topic: 'How founders can write consistently on LinkedIn',
    ...overrides,
});
