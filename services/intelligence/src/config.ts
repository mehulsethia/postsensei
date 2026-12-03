import { z } from 'zod';

const port = z.coerce.number().int().min(1).max(65535);
const positiveInt = z.coerce.number().int().min(1);
const nonNegativeInt = z.coerce.number().int().min(0);

export const AI_PROVIDERS = ['fixture', 'explabs', 'openai'] as const;
export type AiProviderName = (typeof AI_PROVIDERS)[number];

const schema = z.object({
    INTELLIGENCE_HOST: z.string().min(1).default('127.0.0.1'),
    INTELLIGENCE_PORT: port.default(4100),
    INTELLIGENCE_LOG_LEVEL: z.enum(['fatal', 'error', 'warn', 'info', 'debug', 'trace', 'silent']).default('info'),

    INTELLIGENCE_DB_HOST: z.string().min(1),
    INTELLIGENCE_DB_PORT: port.default(5432),
    INTELLIGENCE_DB_NAME: z.string().min(1),
    INTELLIGENCE_DB_USER: z.string().min(1),
    INTELLIGENCE_DB_PASSWORD: z.string().min(1),
    INTELLIGENCE_DB_SSL: z.enum(['disable', 'require']).default('disable'),
    INTELLIGENCE_DB_POOL_MAX: positiveInt.max(50).default(5),

    INTELLIGENCE_ASSERTION_SECRET: z.string().min(32, 'INTELLIGENCE_ASSERTION_SECRET must be at least 32 characters'),
    INTELLIGENCE_ASSERTION_ISSUER: z.string().min(1).default('postsensei-laravel'),
    INTELLIGENCE_ASSERTION_AUDIENCE: z.string().min(1).default('postsensei-intelligence'),
    INTELLIGENCE_ASSERTION_MAX_TTL_SECONDS: positiveInt.max(300).default(120),
    INTELLIGENCE_ASSERTION_CLOCK_SKEW_SECONDS: nonNegativeInt.max(30).default(5),

    /** Providers in failover order, comma separated: `fixture`, or any of `explabs`, `openai`. */
    INTELLIGENCE_AI_PROVIDER: z
        .string()
        .default('fixture')
        .transform((value) =>
            value
                .split(',')
                .map((name) => name.trim())
                .filter((name) => name !== ''),
        )
        .pipe(z.array(z.enum(AI_PROVIDERS)).min(1)),
    EXPLABS_API_KEY: z.string().default(''),
    INTELLIGENCE_EXPLABS_URL: z.url().default('https://api.experientiallabs.ai/v1'),
    OPENAI_API_KEY: z.string().default(''),
    INTELLIGENCE_OPENAI_URL: z.url().default('https://api.openai.com/v1'),
    INTELLIGENCE_GENERATION_DEADLINE_MS: positiveInt.max(120_000).default(20_000),
    INTELLIGENCE_DEFAULT_MONTHLY_COST_LIMIT_MICROS: nonNegativeInt.default(5_000_000),
    INTELLIGENCE_DEFAULT_MONTHLY_REQUEST_LIMIT: nonNegativeInt.default(500),
    INTELLIGENCE_DEFAULT_PER_MINUTE_REQUEST_LIMIT: positiveInt.default(10),
});

export type Config = {
    server: { host: string; port: number; logLevel: z.infer<typeof schema>['INTELLIGENCE_LOG_LEVEL'] };
    database: { host: string; port: number; database: string; user: string; password: string; ssl: boolean; max: number };
    assertion: { secret: string; issuer: string; audience: string; maxTtlSeconds: number; clockSkewSeconds: number };
    gateway: {
        providers: AiProviderName[];
        keys: { explabs: string; openai: string };
        urls: { explabs: string; openai: string };
        deadlineMs: number;
        defaultBudget: { monthlyCostLimitMicros: number; monthlyRequestLimit: number; perMinuteRequestLimit: number };
    };
};

/**
 * Reads the service configuration from the environment. Every value has a safe local default
 * except the database credentials and the assertion secret, which must be supplied, so a
 * deployment elsewhere only changes the environment, never the code.
 */
export const loadConfig = (env: NodeJS.ProcessEnv = process.env): Config => {
    const parsed = schema.safeParse(env);

    if (!parsed.success) {
        const problems = parsed.error.issues.map((issue) => `${issue.path.join('.')}: ${issue.message}`);

        throw new Error(`Invalid Intelligence configuration:\n${problems.join('\n')}`);
    }

    const e = parsed.data;
    const missingKeys = e.INTELLIGENCE_AI_PROVIDER.filter(
        (name) => (name === 'explabs' && e.EXPLABS_API_KEY === '') || (name === 'openai' && e.OPENAI_API_KEY === ''),
    );

    if (missingKeys.length > 0) {
        throw new Error(`Invalid Intelligence configuration:\nINTELLIGENCE_AI_PROVIDER: no API key for ${missingKeys.join(', ')}`);
    }

    return {
        server: { host: e.INTELLIGENCE_HOST, port: e.INTELLIGENCE_PORT, logLevel: e.INTELLIGENCE_LOG_LEVEL },
        database: {
            host: e.INTELLIGENCE_DB_HOST,
            port: e.INTELLIGENCE_DB_PORT,
            database: e.INTELLIGENCE_DB_NAME,
            user: e.INTELLIGENCE_DB_USER,
            password: e.INTELLIGENCE_DB_PASSWORD,
            ssl: e.INTELLIGENCE_DB_SSL === 'require',
            max: e.INTELLIGENCE_DB_POOL_MAX,
        },
        assertion: {
            secret: e.INTELLIGENCE_ASSERTION_SECRET,
            issuer: e.INTELLIGENCE_ASSERTION_ISSUER,
            audience: e.INTELLIGENCE_ASSERTION_AUDIENCE,
            maxTtlSeconds: e.INTELLIGENCE_ASSERTION_MAX_TTL_SECONDS,
            clockSkewSeconds: e.INTELLIGENCE_ASSERTION_CLOCK_SKEW_SECONDS,
        },
        gateway: {
            providers: e.INTELLIGENCE_AI_PROVIDER,
            keys: { explabs: e.EXPLABS_API_KEY, openai: e.OPENAI_API_KEY },
            urls: { explabs: e.INTELLIGENCE_EXPLABS_URL.replace(/\/+$/, ''), openai: e.INTELLIGENCE_OPENAI_URL.replace(/\/+$/, '') },
            deadlineMs: e.INTELLIGENCE_GENERATION_DEADLINE_MS,
            defaultBudget: {
                monthlyCostLimitMicros: e.INTELLIGENCE_DEFAULT_MONTHLY_COST_LIMIT_MICROS,
                monthlyRequestLimit: e.INTELLIGENCE_DEFAULT_MONTHLY_REQUEST_LIMIT,
                perMinuteRequestLimit: e.INTELLIGENCE_DEFAULT_PER_MINUTE_REQUEST_LIMIT,
            },
        },
    };
};
