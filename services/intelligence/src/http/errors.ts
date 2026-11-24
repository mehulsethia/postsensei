import type { ErrorCode } from '../contracts/v1.ts';

const STATUS: Record<ErrorCode, number> = {
    unauthenticated: 401,
    forbidden: 403,
    not_found: 404,
    validation_failed: 422,
    version_conflict: 409,
    idempotency_conflict: 409,
    generation_in_progress: 409,
    brand_archived: 409,
    budget_exceeded: 402,
    rate_limited: 429,
    generation_failed: 502,
    internal_error: 500,
};

/** An expected failure with a stable code the Laravel client maps to a user-facing message. */
export class ServiceError extends Error {
    readonly code: ErrorCode;
    readonly status: number;
    readonly details: unknown;

    constructor(code: ErrorCode, message: string, details?: unknown) {
        super(message);
        this.name = 'ServiceError';
        this.code = code;
        this.status = STATUS[code];
        this.details = details;
    }
}

export const notFound = (what: string): ServiceError => new ServiceError('not_found', `${what} not found.`);
