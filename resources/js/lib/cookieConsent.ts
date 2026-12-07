import { computed, ref } from 'vue';

import { filled } from '@/lib/helpers';

/**
 * The visitor's answer to the cookie banner, kept in the `postsensei_consent` cookie for
 * 180 days. Strictly necessary cookies need no answer; analytics (PostHog) and marketing
 * (Google Tag Manager) load only once their category is granted. Guests have no user to
 * keep it for, so it is a cookie, not the per-user browser storage.
 */
export interface CookieConsent {
    analytics: boolean;
    marketing: boolean;
}

export type ConsentCategory = keyof CookieConsent;

const COOKIE_NAME = 'postsensei_consent';
const COOKIE_VERSION = 1;
const COOKIE_MAX_AGE = 60 * 60 * 24 * 180;

interface StoredConsent extends CookieConsent {
    version: number;
}

const isStoredConsent = (value: unknown): value is StoredConsent => {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    const stored = value as Record<string, unknown>;

    if (stored.version !== COOKIE_VERSION) {
        return false;
    }

    if (typeof stored.analytics !== 'boolean') {
        return false;
    }

    return typeof stored.marketing === 'boolean';
};

const cookieValue = (): string | null => {
    const prefix = `${COOKIE_NAME}=`;
    const entry = document.cookie
        .split('; ')
        .find((candidate) => candidate.startsWith(prefix));

    if (entry === undefined) {
        return null;
    }

    return entry.slice(prefix.length);
};

/** The stored answer, or null when the visitor has not answered (or answered an older banner). */
const readConsent = (): CookieConsent | null => {
    const raw = cookieValue();

    if (!filled(raw)) {
        return null;
    }

    try {
        const parsed: unknown = JSON.parse(decodeURIComponent(raw));

        if (!isStoredConsent(parsed)) {
            return null;
        }

        return { analytics: parsed.analytics, marketing: parsed.marketing };
    } catch {
        return null;
    }
};

const writeConsent = (choice: CookieConsent): void => {
    const value = encodeURIComponent(
        JSON.stringify({ version: COOKIE_VERSION, ...choice }),
    );
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';

    document.cookie = `${COOKIE_NAME}=${value}; Max-Age=${COOKIE_MAX_AGE}; Path=/; SameSite=Lax${secure}`;
};

const metaContent = (name: string): string | null => {
    const content = document
        .querySelector<HTMLMetaElement>(`meta[name="${name}"]`)
        ?.getAttribute('content');

    if (!filled(content)) {
        return null;
    }

    return content;
};

/** The Google Tag Manager container the server configured (`GTM_ID`), or null. */
export const tagManagerId = (): string | null => metaContent('gtm-id');

/** The cookie policy page, or null where the legal pages are off (self-hosted). */
export const cookiePolicyUrl = (): string | null =>
    metaContent('cookie-policy-url');

const analyticsAvailable = ref(false);

export const consent = ref<CookieConsent | null>(null);

/** Whether the visitor opened the banner again from "Cookie settings". */
export const consentSettingsOpen = ref(false);

/** There is something to ask about: PostHog or Google Tag Manager is configured. */
export const consentNeeded = computed((): boolean => {
    if (analyticsAvailable.value) {
        return true;
    }

    return filled(tagManagerId());
});

export const marketingAvailable = (): boolean => filled(tagManagerId());

export const analyticsCategoryAvailable = (): boolean =>
    analyticsAvailable.value;

const grantedCallbacks: Record<ConsentCategory, (() => void)[]> = {
    analytics: [],
    marketing: [],
};

const started: Record<ConsentCategory, boolean> = {
    analytics: false,
    marketing: false,
};

const start = (category: ConsentCategory): void => {
    if (started[category]) {
        return;
    }

    if (consent.value?.[category] !== true) {
        return;
    }

    started[category] = true;
    grantedCallbacks[category].forEach((callback) => callback());
};

/**
 * Reads the stored answer once at boot. `analytics` says whether this build has analytics
 * to ask about (PostHog configured); the marketing category follows the GTM meta tag.
 */
export const bootCookieConsent = (analytics: boolean): void => {
    analyticsAvailable.value = analytics;
    consent.value = readConsent();
};

/** Runs `callback` once the category is granted: at once when it already is, else when it is. */
export const whenConsented = (
    category: ConsentCategory,
    callback: () => void,
): void => {
    grantedCallbacks[category].push(callback);
    start(category);
};

/**
 * Stores the visitor's answer and starts what it grants. A category taken back after it
 * started reloads the page: a loaded script cannot be unloaded.
 */
export const saveConsent = (choice: CookieConsent): void => {
    const revoked = (['analytics', 'marketing'] as const).some((category) => {
        return started[category] && !choice[category];
    });

    writeConsent(choice);
    consent.value = choice;
    consentSettingsOpen.value = false;

    if (revoked) {
        window.location.reload();

        return;
    }

    start('analytics');
    start('marketing');
};

export const openConsentSettings = (): void => {
    consentSettingsOpen.value = true;
};

export const closeConsentSettings = (): void => {
    consentSettingsOpen.value = false;
};
