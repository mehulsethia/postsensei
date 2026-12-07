import { randomUUID } from 'node:crypto';

import Fastify, { type FastifyError, type FastifyInstance, type FastifyRequest } from 'fastify';
import { ZodError } from 'zod';

import { AssertionError, toActor, verify, type Actor } from '../auth/assertion.ts';
import { registerBrandRoutes } from '../brand/routes.ts';
import { registerContextRoutes } from '../context/export.ts';
import type { Config } from '../config.ts';
import type { Ability, ErrorCode } from '../contracts/v1.ts';
import type { Pool } from '../db/pool.ts';
import { createFixtureProvider } from '../gateway/providers/fixture.ts';
import { LOG_REDACT_PATHS } from '../gateway/redact.ts';
import type { Provider } from '../gateway/types.ts';
import { registerGenerationRoutes } from '../generation/routes.ts';
import { registerUsageRoutes } from '../usage/routes.ts';
import { registerWorkspaceRoutes } from '../workspace/routes.ts';
import { ServiceError } from './errors.ts';

declare module 'fastify' {
    interface FastifyRequest {
        actor: Actor | null;
    }
}

export type AppDependencies = {
    config: Config;
    pool: Pool;
    /** Providers in failover order. Defaults to the offline fixture; tests inject scripted ones. */
    providers?: [Provider, ...Provider[]];
    now?: () => Date;
    logger?: boolean;
};

export type AppContext = Required<Omit<AppDependencies, 'logger'>>;

const REQUEST_ID = /^[A-Za-z0-9_.:-]{8,100}$/;

/** The actor of an authenticated request, which must hold the ability. */
export const actorWith = (request: FastifyRequest, ability: Ability): Actor => {
    const { actor } = request;

    if (actor === null) {
        throw new ServiceError('unauthenticated', 'A service assertion is required.');
    }

    if (!actor.abilities.has(ability)) {
        throw new ServiceError('forbidden', 'This action is not allowed for this user.');
    }

    return actor;
};

const errorBody = (code: ErrorCode, message: string, requestId: string, details?: unknown) => ({
    error: { code, message, request_id: requestId, ...(details === undefined ? {} : { details }) },
});

export const buildApp = (dependencies: AppDependencies): FastifyInstance => {
    const context: AppContext = {
        config: dependencies.config,
        pool: dependencies.pool,
        providers: dependencies.providers ?? [createFixtureProvider()],
        now: dependencies.now ?? (() => new Date()),
    };

    const app = Fastify({
        logger:
            dependencies.logger === false
                ? false
                : { level: dependencies.config.server.logLevel, redact: { paths: LOG_REDACT_PATHS, censor: '[REDACTED]' } },
        bodyLimit: 256 * 1024,
        trustProxy: false,
        requestIdHeader: false,
        genReqId: (request) => {
            const supplied = request.headers['x-request-id'];

            return typeof supplied === 'string' && REQUEST_ID.test(supplied) ? supplied : randomUUID();
        },
    });

    app.decorateRequest('actor', null);

    app.addHook('onSend', async (request, reply) => {
        reply.header('x-request-id', request.id);
        reply.header('cache-control', 'no-store');
    });

    app.setErrorHandler((error: FastifyError | Error, request, reply) => {
        if (error instanceof ServiceError) {
            return reply.status(error.status).send(errorBody(error.code, error.message, request.id, error.details));
        }

        if (error instanceof AssertionError) {
            request.log.warn({ reason: error.code }, 'service assertion refused');

            return reply.status(401).send(errorBody('unauthenticated', 'The service assertion was refused.', request.id, { reason: error.code }));
        }

        if (error instanceof ZodError) {
            const issues = error.issues.map((issue) => ({ path: issue.path.join('.'), message: issue.message }));

            return reply.status(422).send(errorBody('validation_failed', 'The request is invalid.', request.id, { issues }));
        }

        const status = 'statusCode' in error && typeof error.statusCode === 'number' ? error.statusCode : 500;

        if (status >= 400 && status < 500) {
            return reply.status(status === 413 ? 413 : 400).send(errorBody('validation_failed', error.message, request.id));
        }

        request.log.error({ err: error }, 'unhandled error');

        return reply.status(500).send(errorBody('internal_error', 'Something went wrong in the Intelligence service.', request.id));
    });

    app.setNotFoundHandler((request, reply) => reply.status(404).send(errorBody('not_found', 'Route not found.', request.id)));

    // Liveness says the process runs; readiness says it can reach its database.
    app.get('/health', async () => ({ status: 'ok' }));
    app.get('/ready', async (_request, reply) => {
        try {
            await context.pool.query('SELECT 1');

            return { status: 'ready' };
        } catch {
            return reply.status(503).send({ status: 'unavailable' });
        }
    });

    app.register(
        async (v1) => {
            v1.addHook('onRequest', async (request) => {
                const header = request.headers.authorization;
                const token = typeof header === 'string' && header.startsWith('Bearer ') ? header.slice(7) : undefined;
                const claims = verify(token, context.config.assertion, context.now());

                const { rowCount } = await context.pool.query(
                    'INSERT INTO used_assertions (jti, expires_at) VALUES ($1, to_timestamp($2)) ON CONFLICT (jti) DO NOTHING',
                    [claims.jti, claims.exp],
                );

                if (rowCount !== 1) {
                    throw new AssertionError('replayed', 'This assertion was already used.');
                }

                if (Math.random() < 0.05) {
                    await context.pool.query("DELETE FROM used_assertions WHERE expires_at < now() - interval '5 minutes'");
                }

                request.actor = toActor(claims);
                request.log.info({ workspace_id: claims.wid, user_id: claims.sub }, 'authenticated');
            });

            registerBrandRoutes(v1, context);
            registerContextRoutes(v1, context);
            registerGenerationRoutes(v1, context);
            registerUsageRoutes(v1, context);
            registerWorkspaceRoutes(v1, context);
        },
        { prefix: '/v1' },
    );

    return app;
};
