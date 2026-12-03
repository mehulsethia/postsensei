import { savePosts } from '@/api';
import { limitReachedMessage, reserve } from '@/dailyLimit';
import { isConfigured, readSettings } from '@/settings';
import type { CapturedPost, ExtensionMessage, SaveResponse } from '@/types';

/**
 * The service worker: the only part that talks to PostSensei. Content scripts hand it the
 * posts the user chose to save; it keeps them within today's limit per network (`DAILY_LIMIT`)
 * and sends them with the API key from the settings.
 */
const isSaveMessage = (
    message: unknown,
): message is { kind: 'save'; posts: CapturedPost[] } => {
    if (typeof message !== 'object' || message === null) {
        return false;
    }

    const candidate = message as Partial<ExtensionMessage>;

    if (candidate.kind !== 'save') {
        return false;
    }

    return Array.isArray((candidate as { posts?: unknown }).posts);
};

const handleSave = async (posts: CapturedPost[]): Promise<SaveResponse> => {
    const settings = await readSettings();

    if (!isConfigured(settings)) {
        void chrome.runtime.openOptionsPage();

        return {
            ok: false,
            error: 'Connect the extension to PostSensei first: add your PostSensei URL and an API key.',
        };
    }

    if (posts.length === 0) {
        return {
            ok: false,
            error: 'No posts found on this page. Scroll to load some, then try again.',
        };
    }

    const allowance = await reserve(posts);

    if (allowance.exhausted !== null) {
        return { ok: false, error: limitReachedMessage(allowance.exhausted) };
    }

    const response = await savePosts(settings, allowance.allowed);

    if (!response.ok) {
        return response;
    }

    return { ...response, held: allowance.held };
};

chrome.runtime.onMessage.addListener((message, _sender, sendResponse) => {
    if (!isSaveMessage(message)) {
        return false;
    }

    void handleSave(message.posts).then(sendResponse);

    // Keeps the channel open for the asynchronous answer.
    return true;
});
