import { computed, type ComputedRef } from 'vue';

import { useGuestLocale } from '@/composables/useGuestLocale';
import { detectPreferences } from '@/lib/detectPreferences';

/**
 * The query a Google or GitHub sign-in starts with: the visitor's language, time zone, week
 * start and clock, so the account is created with them (`PreservesSignupPreferences`), plus an
 * invite when there is one. Shared by the auth pages and the landing page.
 */
export const useSocialSignupQuery = (
    invite: () => string | null | undefined,
): ComputedRef<Record<string, string>> => {
    const detected = detectPreferences();
    const { signupLocale } = useGuestLocale();

    return computed((): Record<string, string> => {
        const params: Record<string, string> = {
            locale: signupLocale.value,
            timezone: detected.timezone,
            week_starts_on: detected.week_starts_on,
        };

        if (detected.time_format) {
            params.time_format = detected.time_format;
        }

        const code = invite();

        if (code) {
            params.invite = code;
        }

        return params;
    });
};
