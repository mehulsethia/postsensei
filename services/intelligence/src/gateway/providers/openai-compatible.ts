import { ProviderError, type Provider, type ProviderRequest, type ProviderResponse } from '../types.ts';

/**
 * Adapter for any OpenAI-compatible chat completions endpoint: the Experiential Labs gateway
 * (free daily allowance on its core models) and OpenAI itself.
 *
 * The request carries the model, the messages, the output's JSON Schema and a token cap, and
 * nothing else: current OpenAI models refuse `temperature`, so `request.temperature` is not sent.
 * The schema loses its `pattern` keywords (OpenAI refuses Unicode classes such as `\p{L}`); the
 * gateway still checks every output against the full schema, so nothing is lost.
 *
 * A 429 or 402 is a failover error: the free allowance is spent, the provider is rate limited
 * or out of credits, and the next provider in the chain should take over.
 */
export type OpenAiCompatibleOptions = {
    name: string;
    baseUrl: string;
    apiKey: string;
    /** The request field of the token cap; Gemini's compatible endpoint takes `max_tokens`. */
    tokenLimitField?: 'max_completion_tokens' | 'max_tokens';
    fetch?: typeof fetch;
};

/** Reasoning models count hidden reasoning tokens against the cap, so the cap gets headroom. */
const REASONING_HEADROOM = 2;

const withoutPatterns = (value: unknown): unknown => {
    if (Array.isArray(value)) {
        return value.map(withoutPatterns);
    }

    if (value === null || typeof value !== 'object') {
        return value;
    }

    const kept = Object.entries(value).filter(([key]) => key !== 'pattern' && key !== '$schema');

    return Object.fromEntries(kept.map(([key, nested]) => [key, withoutPatterns(nested)]));
};

type ErrorBody = { error?: { code?: unknown; type?: unknown; message?: unknown } };

const errorDetail = (body: unknown): { code: string | null; message: string | null } => {
    const error = (body as ErrorBody | null)?.error;

    if (error === undefined || error === null) {
        return { code: null, message: null };
    }

    const message = typeof error.message === 'string' ? error.message.slice(0, 300) : null;

    return { code: errorCode(error), message };
};

const errorCode = (error: NonNullable<ErrorBody['error']>): string | null => {
    if (typeof error.code === 'string') {
        return error.code;
    }

    if (typeof error.type === 'string') {
        return error.type;
    }

    return null;
};

/** Words a provider uses for an empty balance or spent quota, matched in lower case. */
const OUT_OF_CREDIT_WORDS = ['insufficient_quota', 'quota', 'credit', 'billing'];

const mentionsOutOfCredits = (code: string | null, message: string | null): boolean => {
    const text = `${code ?? ''} ${message ?? ''}`.toLowerCase();

    return OUT_OF_CREDIT_WORDS.some((word) => text.includes(word));
};

/**
 * Turns a refused call into a ProviderError. A refused key (401, 403, or Gemini's 400
 * `API_KEY_INVALID`) is `key_rejected`, a missing model `model_unavailable` and a spent balance
 * `out_of_credits`, so the app can tell the workspace what to fix.
 */
const failure = (name: string, status: number, body: unknown): ProviderError => {
    const { code, message } = errorDetail(body);
    const described = `${name} answered ${status}${message === null ? '' : `: ${message}`}`;

    if (status === 401 || status === 403 || (status === 400 && `${message ?? ''}`.toLowerCase().includes('api key not valid'))) {
        return new ProviderError('key_rejected', described, false);
    }

    if (status === 404) {
        return new ProviderError('model_unavailable', described, false);
    }

    if ((status === 429 || status === 402) && mentionsOutOfCredits(code, message)) {
        return new ProviderError('out_of_credits', described, false, true);
    }

    if (status === 429) {
        return new ProviderError(code ?? 'rate_limited', described, code === 'rate_limit_exceeded', true);
    }

    if (status === 402) {
        return new ProviderError(code ?? 'insufficient_credits', described, false, true);
    }

    if (status === 408 || status >= 500) {
        return new ProviderError(code ?? 'unavailable', described, true);
    }

    return new ProviderError(code ?? 'invalid_request', described, false);
};

type Completion = {
    id?: unknown;
    choices?: { message?: { content?: unknown }; finish_reason?: unknown }[];
    usage?: { prompt_tokens?: unknown; completion_tokens?: unknown; cost?: unknown };
};

const tokens = (value: unknown): number | null => {
    if (typeof value !== 'number' || !Number.isInteger(value)) {
        return null;
    }

    return value;
};

const finishReason = (value: unknown): ProviderResponse['finishReason'] => {
    if (value === 'stop') {
        return 'stop';
    }

    if (value === 'length') {
        return 'length';
    }

    return 'other';
};

/** Cost the gateway reports in USD (`usage.cost`), as micro-USD. OpenAI reports none. */
const reportedCost = (value: unknown): number | null => {
    if (typeof value !== 'number' || value < 0) {
        return null;
    }

    return Math.round(value * 1_000_000);
};

export const createOpenAiCompatibleProvider = (options: OpenAiCompatibleOptions): Provider => {
    const send = options.fetch ?? fetch;

    const generate = async (request: ProviderRequest): Promise<ProviderResponse> => {
        const response = await send(`${options.baseUrl}/chat/completions`, {
            method: 'POST',
            headers: { Authorization: `Bearer ${options.apiKey}`, 'Content-Type': 'application/json', 'X-Request-Id': request.requestId },
            body: JSON.stringify({
                model: request.model,
                messages: [{ role: 'system', content: request.system }, ...request.messages],
                response_format: {
                    type: 'json_schema',
                    json_schema: { name: request.responseSchema.name, schema: withoutPatterns(request.responseSchema.schema), strict: false },
                },
                [options.tokenLimitField ?? 'max_completion_tokens']: request.maxOutputTokens * REASONING_HEADROOM,
            }),
            signal: request.signal,
        });

        const body: unknown = await response.json().catch(() => null);

        if (!response.ok) {
            throw failure(options.name, response.status, body);
        }

        const completion = body as Completion;
        const choice = completion.choices?.[0];
        const text = choice?.message?.content;

        if (typeof text !== 'string') {
            throw new ProviderError('empty_response', `${options.name} returned no text.`, true);
        }

        return {
            text,
            usage: { inputTokens: tokens(completion.usage?.prompt_tokens), outputTokens: tokens(completion.usage?.completion_tokens) },
            providerRequestId: typeof completion.id === 'string' ? completion.id : null,
            reportedCostMicros: reportedCost(completion.usage?.cost),
            finishReason: finishReason(choice?.finish_reason),
        };
    };

    return { name: options.name, capabilities: new Set(['text', 'structured_output']), generate };
};
