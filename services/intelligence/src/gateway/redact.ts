/**
 * Removes secret-looking values from text before it is stored, logged or sent to a model
 * provider. Brand context and topics are written by people, and people paste keys by
 * accident; a key that reaches a third-party provider cannot be taken back.
 *
 * Patterns favour recall over precision for well-known credential shapes. Each match becomes
 * `[REDACTED:<kind>]`, keeping a labelled key name (`password=`) so the sentence still reads.
 */
type Pattern = { kind: string; regex: RegExp; keepPrefix?: boolean };

const PATTERNS: readonly Pattern[] = [
    { kind: 'private_key', regex: /-----BEGIN [A-Z ]*PRIVATE KEY-----[\s\S]*?-----END [A-Z ]*PRIVATE KEY-----/g },
    { kind: 'jwt', regex: /\beyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}/g },
    { kind: 'api_key', regex: /\bsk-(?:proj-|ant-|live-|test-)?[A-Za-z0-9_-]{16,}/g },
    { kind: 'api_key', regex: /\b(?:pk|rk|sk)_(?:live|test)_[A-Za-z0-9]{16,}/g },
    { kind: 'aws_key', regex: /\b(?:AKIA|ASIA)[A-Z0-9]{16}\b/g },
    { kind: 'google_key', regex: /\bAIza[0-9A-Za-z_-]{35}\b/g },
    { kind: 'github_token', regex: /\bgh[pousr]_[A-Za-z0-9]{30,}\b/g },
    { kind: 'github_token', regex: /\bgithub_pat_[A-Za-z0-9_]{40,}\b/g },
    { kind: 'slack_token', regex: /\bxox[abprs]-[A-Za-z0-9-]{10,}\b/g },
    { kind: 'bearer_token', regex: /\b(Bearer\s+)[A-Za-z0-9._~+/=-]{16,}/gi, keepPrefix: true },
    { kind: 'url_credentials', regex: /\b([a-z][a-z0-9+.-]*:\/\/[^\s:@/]+:)[^\s@/]+(?=@)/gi, keepPrefix: true },
    {
        kind: 'secret',
        regex: /\b((?:api[_-]?key|secret|client[_-]?secret|password|passwd|pwd|access[_-]?token|auth[_-]?token|token)["']?\s*[:=]\s*["']?)[^\s"',;]{6,}/gi,
        keepPrefix: true,
    },
];

export type Redaction = { text: string; count: number };

export const redactSecrets = (text: string): Redaction => {
    let count = 0;
    let result = text;

    for (const { kind, regex, keepPrefix } of PATTERNS) {
        result = result.replace(regex, (_match: string, prefix: unknown) => {
            count++;

            if (keepPrefix === true && typeof prefix === 'string') {
                return `${prefix}[REDACTED:${kind}]`;
            }

            return `[REDACTED:${kind}]`;
        });
    }

    return { text: result, count };
};

/** Paths Fastify's logger must never print, whatever a request or error carries. */
export const LOG_REDACT_PATHS = [
    'req.headers.authorization',
    'req.headers["x-ai-credential"]',
    'headers["x-ai-credential"]',
    'req.headers.cookie',
    'headers.authorization',
    'authorization',
    'password',
    '*.password',
    'secret',
    '*.secret',
    'token',
    '*.token',
];
