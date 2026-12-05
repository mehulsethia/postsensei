import { usePage } from '@inertiajs/vue3';
import { computed, type ComputedRef } from 'vue';

import { useSocialSignupQuery } from '@/composables/useSocialSignupQuery';
import { SIGNUP_OFFER } from '@/lib/landing';
import { redirect as googleRedirect } from '@/routes/auth/google';

/**
 * "Join with Google" on the marketing pages: whether Google sign-in is on, and its link, which
 * carries the visitor's preferences and the marketing pages' trial offer.
 */
export const useGoogleSignup = (): {
    googleEnabled: ComputedRef<boolean>;
    googleUrl: ComputedRef<string>;
} => {
    const page = usePage();
    const signupQuery = useSocialSignupQuery(() => null);

    const googleEnabled = computed((): boolean =>
        Boolean(page.props.googleAuthEnabled),
    );

    const googleUrl = computed((): string =>
        googleRedirect.url({
            query: { ...signupQuery.value, offer: SIGNUP_OFFER },
        }),
    );

    return { googleEnabled, googleUrl };
};
