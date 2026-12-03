import { describe, expect, it } from 'vitest';

import { createOpenAiCompatibleProvider } from '../src/gateway/providers/openai-compatible.ts';
import { ProviderError, type ProviderRequest } from '../src/gateway/types.ts';

type Sent = { url: string; init: RequestInit };

const request = (): ProviderRequest => ({
    model: 'gpt-6-luna',
    system: 'You write drafts.',
    messages: [{ role: 'user', content: 'Write one.' }],
    responseSchema: {
        name: 'draft_output_v1',
        schema: { $schema: 'https://json-schema.org/draft/2020-12/schema', type: 'object', properties: { tag: { type: 'string', pattern: '^#[\\p{L}]+$' } } },
    },
    maxOutputTokens: 1200,
    temperature: 0.7,
    requestId: 'request-1',
    signal: new AbortController().signal,
});

const provider = (status: number, body: unknown, sent: Sent[] = []) =>
    createOpenAiCompatibleProvider({
        name: 'explabs',
        baseUrl: 'https://gateway.test/v1',
        apiKey: 'secret-key',
        fetch: async (url, init) => {
            sent.push({ url: String(url), init: init ?? {} });

            return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
        },
    });

const rejection = async (status: number, body: unknown): Promise<ProviderError> => {
    const error = await provider(status, body)
        .generate(request())
        .catch((caught: unknown) => caught);

    expect(error).toBeInstanceOf(ProviderError);

    return error as ProviderError;
};

describe('OpenAI-compatible provider', () => {
    it('sends the model, messages, schema and token cap, and no sampling parameters', async () => {
        const sent: Sent[] = [];
        await provider(200, { id: 'c1', choices: [{ message: { content: '{}' }, finish_reason: 'stop' }] }, sent).generate(request());

        const body = JSON.parse(String(sent[0]?.init.body)) as Record<string, unknown>;

        expect(sent[0]?.url).toBe('https://gateway.test/v1/chat/completions');
        expect(new Headers(sent[0]?.init.headers).get('Authorization')).toBe('Bearer secret-key');
        expect(body).not.toHaveProperty('temperature');
        expect(body).toMatchObject({
            model: 'gpt-6-luna',
            messages: [
                { role: 'system', content: 'You write drafts.' },
                { role: 'user', content: 'Write one.' },
            ],
            response_format: { type: 'json_schema', json_schema: { name: 'draft_output_v1', schema: { type: 'object', properties: { tag: { type: 'string' } } } } },
            max_completion_tokens: 2400,
        });
        expect(JSON.stringify(body)).not.toContain('pattern');
        expect(JSON.stringify(body)).not.toContain('$schema');
    });

    it('reads the text, token usage and the cost the gateway reports', async () => {
        const response = await provider(200, {
            id: 'c1',
            choices: [{ message: { content: '{"a":1}' }, finish_reason: 'stop' }],
            usage: { prompt_tokens: 150, completion_tokens: 200, cost: 0.000123 },
        }).generate(request());

        expect(response).toEqual({
            text: '{"a":1}',
            usage: { inputTokens: 150, outputTokens: 200 },
            providerRequestId: 'c1',
            reportedCostMicros: 123,
            finishReason: 'stop',
        });
    });

    it('reports no cost when the provider sends none', async () => {
        const response = await provider(200, { choices: [{ message: { content: '{}' }, finish_reason: 'length' }], usage: { prompt_tokens: 1 } }).generate(request());

        expect(response.reportedCostMicros).toBeNull();
        expect(response.usage.outputTokens).toBeNull();
        expect(response.finishReason).toBe('length');
    });

    it('hands over to the next provider when the free allowance is spent', async () => {
        const error = await rejection(429, { error: { type: 'rate_limit_error', code: 'free_limit_reached', message: 'Free allowance used up' } });

        expect(error).toMatchObject({ code: 'free_limit_reached', failover: true, retriable: false });
    });

    it('hands over on a rate limit and may retry it on the last provider', async () => {
        const error = await rejection(429, { error: { code: 'rate_limit_exceeded', message: 'Slow down' } });

        expect(error).toMatchObject({ code: 'rate_limit_exceeded', failover: true, retriable: true });
    });

    it('hands over when the provider is out of credits', async () => {
        expect(await rejection(402, { error: { code: 'promotion_ended' } })).toMatchObject({ failover: true, retriable: false });
    });

    it('retries a server error on the same provider', async () => {
        expect(await rejection(503, { error: { message: 'busy' } })).toMatchObject({ code: 'unavailable', failover: false, retriable: true });
    });

    it('stops at once on a rejected request', async () => {
        expect(await rejection(400, { error: { message: 'bad schema', type: 'invalid_request_error' } })).toMatchObject({
            code: 'invalid_request_error',
            failover: false,
            retriable: false,
        });
    });

    it('treats a response without text as a transient error', async () => {
        expect(await provider(200, { choices: [] }).generate(request()).catch((error: unknown) => error)).toMatchObject({ code: 'empty_response', retriable: true });
    });
});
