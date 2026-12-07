import type { CapturedPost, SaveResponse, Settings } from '@/types';

/** The API takes at most this many posts per request (`StoreSavedItemsRequest::MAX_ITEMS`). */
export const BATCH_SIZE = 50;

const headers = (settings: Settings): Record<string, string> => ({
    Accept: 'application/json',
    'Content-Type': 'application/json',
    Authorization: `Bearer ${settings.apiKey}`,
    'X-PostSensei-Client': 'chrome-extension',
});

/** Where the account owner renews a lapsed subscription (`app.billing.index`). */
const BILLING_PATH = '/settings/account/billing';

const failureMessage = async (
    response: Response,
    settings: Settings,
): Promise<string> => {
    if (response.status === 401) {
        return 'PostSensei refused the API key. Paste a new one in the extension settings.';
    }

    if (response.status === 402) {
        return `Your PostSensei subscription isn't active, so the extension can't save posts. Renew it at ${settings.appUrl}${BILLING_PATH}`;
    }

    if (response.status === 403) {
        return "This API key's workspace doesn't allow saving posts.";
    }

    if (response.status === 422) {
        const body = (await response.json().catch(() => null)) as {
            message?: string;
        } | null;

        if (body !== null && typeof body.message === 'string') {
            return `PostSensei couldn't save these posts: ${body.message}`;
        }
    }

    return `PostSensei answered ${response.status}. Try again.`;
};

const chunks = <T>(items: T[], size: number): T[][] => {
    const result: T[][] = [];

    for (let index = 0; index < items.length; index += size) {
        result.push(items.slice(index, index + size));
    }

    return result;
};

/** Sends posts to `POST /api/saved-items`, fifty at a time, and adds up what was new. */
export const savePosts = async (
    settings: Settings,
    posts: CapturedPost[],
): Promise<SaveResponse> => {
    let created = 0;
    let duplicates = 0;
    let updated = 0;

    for (const batch of chunks(posts, BATCH_SIZE)) {
        let response: Response;

        try {
            response = await fetch(`${settings.appUrl}/api/saved-items`, {
                method: 'POST',
                headers: headers(settings),
                body: JSON.stringify({ items: batch }),
            });
        } catch {
            return {
                ok: false,
                error: `Couldn't reach PostSensei at ${settings.appUrl}. Is it running?`,
            };
        }

        if (!response.ok) {
            return {
                ok: false,
                error: await failureMessage(response, settings),
            };
        }

        const body = (await response.json()) as {
            created: number;
            duplicates: number;
            updated?: number;
        };

        created += body.created;
        duplicates += body.duplicates;
        updated += body.updated ?? 0;
    }

    return { ok: true, created, duplicates, updated, held: 0 };
};

/** Checks the URL and the key against `GET /api/workspace`; returns the workspace name. */
export const testConnection = async (
    settings: Settings,
): Promise<{ ok: true; workspace: string } | { ok: false; error: string }> => {
    let response: Response;

    try {
        response = await fetch(`${settings.appUrl}/api/workspace`, {
            headers: headers(settings),
        });
    } catch {
        return {
            ok: false,
            error: `Couldn't reach PostSensei at ${settings.appUrl}. Is it running?`,
        };
    }

    if (!response.ok) {
        return { ok: false, error: await failureMessage(response, settings) };
    }

    const body = (await response.json()) as {
        data?: { name?: string };
        name?: string;
    };
    const name = body.data?.name;

    if (typeof name === 'string') {
        return { ok: true, workspace: name };
    }

    return { ok: true, workspace: 'your workspace' };
};
