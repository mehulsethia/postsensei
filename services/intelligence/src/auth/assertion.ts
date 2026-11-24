import { createHmac, timingSafeEqual } from 'node:crypto';

import { z } from 'zod';

import type { Config } from '../config.ts';
import { ABILITIES, type Ability } from '../contracts/v1.ts';

/**
 * Who a request acts for. Built only from a verified assertion: the workspace a request may
 * touch comes from here, never from its body, query or path.
 */
export type Actor = {
    userId: string;
    workspaceId: string;
    abilities: ReadonlySet<Ability>;
    assertionId: string;
    expiresAt: Date;
};

export type AssertionErrorCode =
    | 'missing'
    | 'malformed'
    | 'unsupported_algorithm'
    | 'bad_signature'
    | 'wrong_issuer'
    | 'wrong_audience'
    | 'expired'
    | 'not_yet_valid'
    | 'lifetime_too_long'
    | 'replayed';

export class AssertionError extends Error {
    readonly code: AssertionErrorCode;

    constructor(code: AssertionErrorCode, message: string) {
        super(message);
        this.name = 'AssertionError';
        this.code = code;
    }
}

const headerSchema = z.object({ alg: z.string(), typ: z.literal('JWT').optional() }).loose();

const claimsSchema = z.object({
    iss: z.string(),
    aud: z.string(),
    sub: z.uuid(),
    wid: z.uuid(),
    abl: z.array(z.enum(ABILITIES)).max(ABILITIES.length),
    iat: z.number().int(),
    exp: z.number().int(),
    jti: z.string().min(16).max(100),
});

export type AssertionClaims = z.infer<typeof claimsSchema>;

const decodeSegment = (segment: string): unknown => {
    if (!/^[A-Za-z0-9_-]+$/.test(segment)) {
        throw new AssertionError('malformed', 'Assertion segment is not base64url.');
    }

    try {
        return JSON.parse(Buffer.from(segment, 'base64url').toString('utf8'));
    } catch {
        throw new AssertionError('malformed', 'Assertion segment is not JSON.');
    }
};

export const sign = (secret: string, claims: AssertionClaims): string => {
    const header = Buffer.from(JSON.stringify({ alg: 'HS256', typ: 'JWT' })).toString('base64url');
    const payload = Buffer.from(JSON.stringify(claims)).toString('base64url');
    const signature = createHmac('sha256', secret).update(`${header}.${payload}`).digest('base64url');

    return `${header}.${payload}.${signature}`;
};

/**
 * Verifies a short-lived HS256 assertion minted by Laravel: signature first (constant time),
 * then algorithm, issuer, audience, validity window and maximum lifetime. Replay protection
 * (single use of `jti`) is the caller's job because it needs the database.
 */
export const verify = (token: string | undefined, settings: Config['assertion'], now: Date = new Date()): AssertionClaims => {
    if (token === undefined || token === '') {
        throw new AssertionError('missing', 'No service assertion supplied.');
    }

    const parts = token.split('.');

    if (parts.length !== 3) {
        throw new AssertionError('malformed', 'Assertion must have three segments.');
    }

    const [headerSegment, payloadSegment, signatureSegment] = parts as [string, string, string];
    const header = headerSchema.safeParse(decodeSegment(headerSegment));

    if (!header.success) {
        throw new AssertionError('malformed', 'Assertion header is invalid.');
    }

    if (header.data.alg !== 'HS256') {
        throw new AssertionError('unsupported_algorithm', 'Only HS256 assertions are accepted.');
    }

    const expected = createHmac('sha256', settings.secret).update(`${headerSegment}.${payloadSegment}`).digest();
    const supplied = Buffer.from(signatureSegment, 'base64url');

    if (supplied.length !== expected.length || !timingSafeEqual(supplied, expected)) {
        throw new AssertionError('bad_signature', 'Assertion signature does not match.');
    }

    const claims = claimsSchema.safeParse(decodeSegment(payloadSegment));

    if (!claims.success) {
        throw new AssertionError('malformed', 'Assertion claims are invalid.');
    }

    const { data } = claims;
    const nowSeconds = Math.floor(now.getTime() / 1000);
    const skew = settings.clockSkewSeconds;

    if (data.iss !== settings.issuer) {
        throw new AssertionError('wrong_issuer', 'Assertion issuer is not trusted.');
    }

    if (data.aud !== settings.audience) {
        throw new AssertionError('wrong_audience', 'Assertion is meant for another service.');
    }

    if (data.exp <= nowSeconds - skew) {
        throw new AssertionError('expired', 'Assertion has expired.');
    }

    if (data.iat > nowSeconds + skew) {
        throw new AssertionError('not_yet_valid', 'Assertion was issued in the future.');
    }

    if (data.exp - data.iat > settings.maxTtlSeconds) {
        throw new AssertionError('lifetime_too_long', 'Assertion lifetime exceeds the allowed maximum.');
    }

    return data;
};

export const toActor = (claims: AssertionClaims): Actor => ({
    userId: claims.sub,
    workspaceId: claims.wid,
    abilities: new Set(claims.abl),
    assertionId: claims.jti,
    expiresAt: new Date(claims.exp * 1000),
});
