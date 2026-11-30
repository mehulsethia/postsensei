import { blank, filled } from '@/lib/helpers';

/**
 * Whether this install has its own terms and privacy pages to link to. Without
 * them the sign-in and sign-up pages show no legal line (LEGAL_TERMS_URL,
 * LEGAL_PRIVACY_URL).
 */
export const hasLegalLinks = (legal: {
    terms: string | null;
    privacy: string | null;
}): boolean => {
    if (blank(legal.terms)) {
        return false;
    }

    return filled(legal.privacy);
};
