import { consent, tagManagerId } from '@/lib/cookieConsent';

/**
 * Loads Google Tag Manager, only once the visitor granted marketing cookies (see
 * `lib/cookieConsent.ts`). The events pushed to `dataLayer` before it loads (the page
 * context, a flashed conversion) are read by GTM when it starts.
 */
export const loadTagManager = (): void => {
    const id = tagManagerId();

    if (id === null) {
        return;
    }

    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
        event: 'cookie_consent',
        analytics_consent: consentState(consent.value?.analytics === true),
        marketing_consent: 'granted',
    });
    window.dataLayer.push({
        'gtm.start': Date.now(),
        event: 'gtm.js',
    });

    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(id)}`;
    document.head.appendChild(script);
};

const consentState = (granted: boolean): 'granted' | 'denied' => {
    if (granted) {
        return 'granted';
    }

    return 'denied';
};
