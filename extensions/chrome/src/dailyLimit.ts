import type { CapturedNetwork, CapturedPost } from '@/types';

/**
 * At most this many posts per network a day leave the extension (counted when they are sent to
 * PostSensei, the browser's calendar day). Networks restrict accounts that read in bulk; a
 * person saving by hand stays far below it.
 */
export const DAILY_LIMIT = 100;

const STORAGE_KEY = 'dailyUsage';

export const NETWORK_NAMES: Record<CapturedNetwork, string> = {
    x: 'X',
    linkedin: 'LinkedIn',
    instagram: 'Instagram',
    threads: 'Threads',
};

export interface DailyUsage {
    day: string;
    counts: Partial<Record<CapturedNetwork, number>>;
}

export interface Allowance {
    allowed: CapturedPost[];
    held: number;
    /** The network that ran out, when nothing at all could be sent. */
    exhausted: CapturedNetwork | null;
}

/** The browser's calendar day, `2026-12-03`. */
export const today = (): string => new Date().toLocaleDateString('en-CA');

const isUsage = (value: unknown): value is DailyUsage => {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    const candidate = value as Partial<DailyUsage>;

    if (typeof candidate.day !== 'string') {
        return false;
    }

    return typeof candidate.counts === 'object' && candidate.counts !== null;
};

/** Today's counts; a stored day other than today starts again from zero. */
const readUsage = async (day: string): Promise<DailyUsage> => {
    const stored = (await chrome.storage.local.get([STORAGE_KEY]))[STORAGE_KEY];

    if (!isUsage(stored)) {
        return { day, counts: {} };
    }

    if (stored.day !== day) {
        return { day, counts: {} };
    }

    return stored;
};

const used = (usage: DailyUsage, network: CapturedNetwork): number => {
    const count = usage.counts[network];

    if (typeof count !== 'number') {
        return 0;
    }

    return count;
};

/** Splits the posts into what today's limit still lets through, per network, in page order. */
export const allow = (
    usage: DailyUsage,
    posts: CapturedPost[],
): Allowance & { usage: DailyUsage } => {
    const counts = { ...usage.counts };
    const allowed: CapturedPost[] = [];
    let exhausted: CapturedNetwork | null = null;

    for (const post of posts) {
        const count = counts[post.network] ?? 0;

        if (count >= DAILY_LIMIT) {
            exhausted = post.network;

            continue;
        }

        counts[post.network] = count + 1;
        allowed.push(post);
    }

    if (allowed.length > 0) {
        exhausted = null;
    }

    return {
        allowed,
        held: posts.length - allowed.length,
        exhausted,
        usage: { day: usage.day, counts },
    };
};

let queue: Promise<unknown> = Promise.resolve();

/**
 * Takes today's places for these posts and records them before anything is sent, one call at a
 * time, so two tabs saving at once can never pass the limit together.
 */
export const reserve = (posts: CapturedPost[]): Promise<Allowance> => {
    const next = queue.then(async () => {
        const result = allow(await readUsage(today()), posts);

        await chrome.storage.local.set({ [STORAGE_KEY]: result.usage });

        return {
            allowed: result.allowed,
            held: result.held,
            exhausted: result.exhausted,
        };
    });

    queue = next.catch(() => undefined);

    return next;
};

/** How many posts of this network can still be sent today. */
export const remainingToday = async (
    network: CapturedNetwork,
): Promise<number> =>
    Math.max(0, DAILY_LIMIT - used(await readUsage(today()), network));

export const limitReachedMessage = (network: CapturedNetwork): string =>
    `You've saved ${DAILY_LIMIT} ${NETWORK_NAMES[network]} posts today, the daily limit that keeps your account safe. Try again tomorrow.`;
