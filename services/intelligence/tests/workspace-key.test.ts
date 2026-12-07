import type { FastifyRequest } from 'fastify';
import { describe, expect, it } from 'vitest';

import { WORKSPACE_KEY_PRICE, workspaceKeyFrom, workspaceKeyRoutes, type WorkspaceKey } from '../src/gateway/workspace-key.ts';
import { ServiceError } from '../src/http/errors.ts';

const key: WorkspaceKey = { provider: 'openai', base_url: 'https://api.openai.test/v1/', api_key: 'sk-test-0123456789', model: 'gpt-6-luna' };

const requestWith = (header: unknown): FastifyRequest => ({ headers: header === undefined ? {} : { 'x-ai-credential': header } }) as unknown as FastifyRequest;

const encode = (value: unknown): string => Buffer.from(JSON.stringify(value)).toString('base64');

describe('workspace AI key', () => {
    it('is absent when the app sends none', () => {
        expect(workspaceKeyFrom(requestWith(undefined))).toBeNull();
    });

    it('reads the provider, URL, key and model the app sends', () => {
        expect(workspaceKeyFrom(requestWith(encode(key)))).toEqual(key);
    });

    it('refuses a header that is not a valid credential', () => {
        expect(() => workspaceKeyFrom(requestWith('not base64 json'))).toThrow(ServiceError);
        expect(() => workspaceKeyFrom(requestWith(encode({ ...key, provider: 'mistral' })))).toThrow(ServiceError);
        expect(() => workspaceKeyFrom(requestWith(encode({ ...key, base_url: 'http://169.254.169.254/latest' })))).toThrow(ServiceError);
    });

    it('serves the run on that key alone, at no cost to the budget', async () => {
        const calls: string[] = [];
        const [route, ...others] = workspaceKeyRoutes(key, async (url, init) => {
            calls.push(`${String(url)} ${String((init?.headers as Record<string, string>).Authorization)}`);

            return new Response(JSON.stringify({ choices: [{ message: { content: '{}' }, finish_reason: 'stop' }] }), { status: 200 });
        });

        expect(others).toHaveLength(0);
        expect(route.model).toBe('gpt-6-luna');
        expect(route.price).toBe(WORKSPACE_KEY_PRICE);
        expect(route.provider.name).toBe('workspace:openai');

        await route.provider.generate({
            model: route.model,
            system: 'system',
            messages: [{ role: 'user', content: 'hi' }],
            responseSchema: { name: 'x', schema: {} },
            maxOutputTokens: 10,
            temperature: 0,
            requestId: 'request-1',
            signal: new AbortController().signal,
        });

        expect(calls).toEqual(['https://api.openai.test/v1/chat/completions Bearer sk-test-0123456789']);
    });
});
