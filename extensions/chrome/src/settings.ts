import type { Features, Settings } from '@/types';

const KEYS = ['appUrl', 'apiKey'];

/** Where PostSensei runs and the API key to use, kept in the extension's local storage only. */
export const readSettings = async (): Promise<Settings> => {
    const stored = await chrome.storage.local.get(KEYS);
    const appUrl = stored.appUrl;
    const apiKey = stored.apiKey;

    return {
        appUrl: typeof appUrl === 'string' ? appUrl : '',
        apiKey: typeof apiKey === 'string' ? apiKey : '',
    };
};

export const writeSettings = async (settings: Settings): Promise<void> => {
    await chrome.storage.local.set({
        appUrl: settings.appUrl,
        apiKey: settings.apiKey,
    });
};

export const isConfigured = (settings: Settings): boolean => {
    if (settings.appUrl === '') {
        return false;
    }

    return settings.apiKey !== '';
};

/** `https://postsensei.test/` and `https://postsensei.test` mean the same app. */
export const normalizeAppUrl = (value: string): string | null => {
    try {
        const url = new URL(value.trim());

        if (url.protocol !== 'https:' && url.hostname !== 'localhost') {
            return null;
        }

        return url.origin;
    } catch {
        return null;
    }
};

/** The host permission Chrome asks the user for, so the extension may call the app. */
export const originPattern = (appUrl: string): string => `${appUrl}/*`;

const FEATURE_KEYS: (keyof Features)[] = ['saveButtons', 'importAll'];

/** Save buttons and Import all: off until the user turns them on after reading the warning. */
export const readFeatures = async (): Promise<Features> => {
    const stored = await chrome.storage.local.get(FEATURE_KEYS);

    return {
        saveButtons: stored.saveButtons === true,
        importAll: stored.importAll === true,
    };
};

export const writeFeature = async (
    feature: keyof Features,
    enabled: boolean,
): Promise<void> => {
    await chrome.storage.local.set({ [feature]: enabled });
};
