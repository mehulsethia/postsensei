/**
 * Price table used for cost estimates and budget reservations, in micro-USD per million
 * tokens. Each row carries a version, recorded on every run, so an estimate can always be
 * traced to the prices it used.
 *
 * The fixture rows are synthetic: the fixture provider costs nothing, but a non-zero price
 * lets budgets and the usage ledger be exercised end to end. Usage screens label them.
 * A real provider row is added only together with its approved adapter, from the provider's
 * published pricing page.
 */
export type Price = {
    version: string;
    inputMicrosPerMillion: number;
    outputMicrosPerMillion: number;
    synthetic: boolean;
};

const PRICES: Record<string, Price> = {
    'fixture:fixture-draft-1': {
        version: 'fixture-synthetic-2026-11',
        inputMicrosPerMillion: 1_000_000,
        outputMicrosPerMillion: 4_000_000,
        synthetic: true,
    },
    // gpt-6-luna as listed by the Experiential Labs model catalog (GET /v1/models) on
    // December 2, 2026. Calls inside the gateway's free daily allowance report a cost of 0, which
    // is recorded as the actual cost; the estimate only sizes the budget reservation.
    'explabs:gpt-6-luna': {
        version: 'explabs-catalog-2026-12-02',
        inputMicrosPerMillion: 100_000,
        outputMicrosPerMillion: 500_000,
        synthetic: false,
    },
    // The same model billed by OpenAI directly once the free allowance is spent. Taken from the
    // gateway's catalog, which passes OpenAI's price through; confirm on openai.com/api/pricing.
    'openai:gpt-6-luna': {
        version: 'explabs-catalog-2026-12-02',
        inputMicrosPerMillion: 100_000,
        outputMicrosPerMillion: 500_000,
        synthetic: false,
    },
};

export const priceFor = (provider: string, model: string): Price => {
    const price = PRICES[`${provider}:${model}`];

    if (price === undefined) {
        throw new Error(`No price for ${provider}:${model}. Add one before routing a task to it.`);
    }

    return price;
};

export const estimateCostMicros = (price: Price, inputTokens: number, outputTokens: number): number =>
    Math.ceil((inputTokens * price.inputMicrosPerMillion + outputTokens * price.outputMicrosPerMillion) / 1_000_000);

/** Rough token count for text a provider did not count for us: about four characters each. */
export const estimateTokens = (text: string): number => Math.ceil(text.length / 4);
