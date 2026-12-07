import type { FastifyRequest } from 'fastify';
import { z } from 'zod';

import { ServiceError } from '../http/errors.ts';
import type { Price } from './pricing.ts';
import { createOpenAiCompatibleProvider } from './providers/openai-compatible.ts';
import type { Route } from './run.ts';

/**
 * A workspace's own AI key (Settings > AI in the app), sent by Laravel with each generation
 * request in the `X-AI-Credential` header: base64 of a JSON object with the provider, the
 * provider's OpenAI-compatible base URL, the key and the model. The request is only accepted
 * with a valid single-use assertion, so only the app can send one. The key is used for this
 * request and never stored or logged (see LOG_REDACT_PATHS).
 *
 * A run on a workspace key costs PostSensei nothing, so it is priced at zero: the workspace's
 * cost budget never blocks it, while its request limits still apply.
 */
export const WORKSPACE_KEY_HEADER = 'x-ai-credential';

export const WORKSPACE_KEY_PROVIDERS = ['openai', 'anthropic', 'gemini', 'openrouter'] as const;

const credentialSchema = z.object({
    provider: z.enum(WORKSPACE_KEY_PROVIDERS),
    base_url: z.url({ protocol: /^https$/ }),
    api_key: z.string().min(10).max(500),
    model: z.string().min(1).max(200),
});

export type WorkspaceKey = z.infer<typeof credentialSchema>;

export const WORKSPACE_KEY_PRICE: Price = {
    version: 'workspace-key',
    inputMicrosPerMillion: 0,
    outputMicrosPerMillion: 0,
    synthetic: false,
};

/** The workspace key a request carries, or null when the app's own providers serve it. */
export const workspaceKeyFrom = (request: FastifyRequest): WorkspaceKey | null => {
    const header = request.headers[WORKSPACE_KEY_HEADER];

    if (header === undefined) {
        return null;
    }

    if (typeof header !== 'string') {
        throw new ServiceError('validation_failed', 'The AI credential header is malformed.');
    }

    let decoded: unknown;

    try {
        decoded = JSON.parse(Buffer.from(header, 'base64').toString('utf8'));
    } catch {
        throw new ServiceError('validation_failed', 'The AI credential header is malformed.');
    }

    const parsed = credentialSchema.safeParse(decoded);

    if (!parsed.success) {
        throw new ServiceError('validation_failed', 'The AI credential header is malformed.');
    }

    return parsed.data;
};

/** Gemini's OpenAI-compatible endpoint takes `max_tokens`; the others take the newer name. */
const tokenLimitField = (provider: WorkspaceKey['provider']): 'max_tokens' | 'max_completion_tokens' => {
    if (provider === 'gemini') {
        return 'max_tokens';
    }

    return 'max_completion_tokens';
};

/** The one route a run on a workspace key takes: that key, its model, no failover. */
export const workspaceKeyRoutes = (key: WorkspaceKey, fetcher?: typeof fetch): [Route] => [
    {
        provider: createOpenAiCompatibleProvider({
            name: `workspace:${key.provider}`,
            baseUrl: key.base_url.replace(/\/+$/, ''),
            apiKey: key.api_key,
            tokenLimitField: tokenLimitField(key.provider),
            ...(fetcher === undefined ? {} : { fetch: fetcher }),
        }),
        model: key.model,
        price: WORKSPACE_KEY_PRICE,
    },
];
