/**
 * The provider boundary. Everything provider-specific (endpoints, auth, request shape, error
 * codes) lives in an adapter that implements `Provider`; the gateway only sees these types.
 */

export type Capability = 'text' | 'structured_output';

export type ProviderMessage = { role: 'user' | 'assistant'; content: string };

export type ProviderRequest = {
    model: string;
    system: string;
    messages: ProviderMessage[];
    /** JSON Schema the output must satisfy, for providers with native structured output. */
    responseSchema: { name: string; schema: Record<string, unknown> };
    maxOutputTokens: number;
    temperature: number;
    requestId: string;
    signal: AbortSignal;
};

export type ProviderResponse = {
    text: string;
    usage: { inputTokens: number | null; outputTokens: number | null };
    providerRequestId: string | null;
    /** Cost the provider itself reported for this call, in micro-USD. Null when it reports none. */
    reportedCostMicros: number | null;
    finishReason: 'stop' | 'length' | 'other';
};

export type Provider = {
    name: string;
    capabilities: ReadonlySet<Capability>;
    generate: (request: ProviderRequest) => Promise<ProviderResponse>;
};

/**
 * A failed provider call. `retriable` says whether trying the same provider again could help;
 * `failover` says the next provider in the chain should take over (a spent free allowance, a
 * rate limit or no credits), which happens without using up the run's retries.
 */
export class ProviderError extends Error {
    readonly code: string;
    readonly retriable: boolean;
    readonly failover: boolean;

    constructor(code: string, message: string, retriable: boolean, failover = false) {
        super(message);
        this.name = 'ProviderError';
        this.code = code;
        this.retriable = retriable;
        this.failover = failover;
    }
}
