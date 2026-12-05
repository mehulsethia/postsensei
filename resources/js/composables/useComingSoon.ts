import { usePage } from '@inertiajs/vue3';
import { computed, type ComputedRef } from 'vue';

import { getPlatformLabel } from '@/composables/usePlatformLogo';
import { joinNames } from '@/lib/comingSoon';

export interface ComingSoon {
    /** Platform values switched off on PostSensei Cloud. */
    platforms: ComputedRef<string[]>;
    isComingSoon: (platform: string) => boolean;
    /** The platforms of the list that publish today, in the list's order. */
    availableOf: <T extends string>(platforms: T[]) => T[];
    /** The platforms of the list still coming soon, in the list's order. */
    comingSoonOf: <T extends string>(platforms: T[]) => T[];
    /** The names of the list's platforms that publish today, as a sentence ("A, B and C"). */
    availableNames: (platforms: string[]) => string;
    /** The names of the list's platforms still coming soon, as a sentence. */
    comingSoonNames: (platforms: string[]) => string;
}

/**
 * Which networks are "Coming soon": the shared `comingSoonPlatforms` prop
 * (`Platform::comingSoon()`), read by the connect grid and the marketing pages, so
 * switching a network on releases it everywhere at once.
 */
export const useComingSoon = (): ComingSoon => {
    const page = usePage();

    const platforms = computed((): string[] => {
        const shared = page.props.comingSoonPlatforms as string[] | undefined;

        if (shared === undefined) {
            return [];
        }

        return shared;
    });

    const isComingSoon = (platform: string): boolean =>
        platforms.value.includes(platform);

    const availableOf = <T extends string>(list: T[]): T[] =>
        list.filter((platform) => !isComingSoon(platform));

    const comingSoonOf = <T extends string>(list: T[]): T[] =>
        list.filter((platform) => isComingSoon(platform));

    const availableNames = (list: string[]): string =>
        joinNames(availableOf(list).map(getPlatformLabel));

    const comingSoonNames = (list: string[]): string =>
        joinNames(comingSoonOf(list).map(getPlatformLabel));

    return {
        platforms,
        isComingSoon,
        availableOf,
        comingSoonOf,
        availableNames,
        comingSoonNames,
    };
};
