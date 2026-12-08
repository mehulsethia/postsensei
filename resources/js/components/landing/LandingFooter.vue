<script setup lang="ts">
import { IconArrowRight } from '@tabler/icons-vue';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { Button } from '@/components/ui/button';
import { useComingSoon } from '@/composables/useComingSoon';
import dayjs from '@/dayjs';
import { consentNeeded, openConsentSettings } from '@/lib/cookieConsent';
import {
    FOOTER_ACCOUNT,
    FOOTER_COLUMNS,
    type FooterColumn,
    type FooterLink,
    type FooterPage,
} from '@/lib/footer';
import { filled } from '@/lib/helpers';
import { LANDING_AGENTS, NETWORKS, signupHref } from '@/lib/landing';
import { login, pricing } from '@/routes';
import { show as agentShow, index as agentsIndex } from '@/routes/agents';
import { home } from '@/routes/app';
import { show as legal } from '@/routes/legal';
import { show as networkShow, index as networksIndex } from '@/routes/networks';

/**
 * The closing call to action on a full-width lime band, the footer columns and the outlined
 * wordmark the page ends on, which fills with lime under the pointer.
 */
const props = defineProps<{
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();

const { availableOf, isComingSoon } = useComingSoon();

/** Four networks PostSensei publishes to today, for the closing call to action. */
const ctaNetworks = computed(() => availableOf(NETWORKS).slice(0, 4));

/** A channel link to a network PostSensei does not publish to yet. */
const linkIsComingSoon = (link: FooterLink): boolean => {
    if (link.network === undefined) {
        return false;
    }

    if (link.platform === undefined) {
        return false;
    }

    return isComingSoon(link.platform);
};

const year = dayjs().year();

const pageHref = (page: FooterPage): string | null => {
    if (page === 'pricing') {
        return pricing.url();
    }

    if (page === 'networks') {
        return networksIndex.url();
    }

    if (page === 'agents') {
        return agentsIndex.url();
    }

    if (page === 'legal') {
        return legal.url();
    }

    if (page === 'login') {
        return login.url();
    }

    if (page === 'register') {
        return signupHref();
    }

    if (page === 'source') {
        return props.sourceCodeUrl;
    }

    if (page === 'privacy') {
        return presentUrl(props.privacyUrl);
    }

    return presentUrl(props.termsUrl);
};

const presentUrl = (url: string): string | null => {
    if (filled(url)) {
        return url;
    }

    return null;
};

/** Where a footer link goes, or null for a page not built yet. */
const linkHref = (link: FooterLink): string | null => {
    if (link.docs !== undefined) {
        return `${props.docsUrl.replace(/\/+$/, '')}/${link.docs}`;
    }

    if (filled(link.network)) {
        return networkShow.url(link.network);
    }

    if (filled(link.agent)) {
        return agentShow.url(link.agent);
    }

    if (filled(link.section)) {
        return `${home.url()}#${link.section}`;
    }

    if (filled(link.page)) {
        return pageHref(link.page);
    }

    return null;
};

const hasHref = (link: FooterLink): boolean => linkHref(link) !== null;

const anchorHref = (link: FooterLink): string | undefined => {
    const href = linkHref(link);

    if (href === null) {
        return undefined;
    }

    return href;
};

/** The Account links sit under Resources, as one column. */
const showsAccount = (column: FooterColumn): boolean =>
    column.title === 'Resources';

const isExternal = (link: FooterLink): boolean => link.page === 'source';

const linkTarget = (link: FooterLink): string | undefined => {
    if (isExternal(link)) {
        return '_blank';
    }

    return undefined;
};

const linkRel = (link: FooterLink): string | undefined => {
    if (isExternal(link)) {
        return 'noopener noreferrer';
    }

    return undefined;
};

const linkTestId = (link: FooterLink): string | undefined => {
    if (isExternal(link)) {
        return 'landing-source-footer';
    }

    return undefined;
};

const columnLabel = (column: FooterColumn): string => column.title;

const openCookieSettings = (): void => {
    openConsentSettings();
};
</script>

<template>
    <footer>
        <div
            class="relative isolate overflow-hidden bg-primary text-primary-strong"
        >
            <span
                class="absolute top-1/2 -right-40 -z-10 size-[44rem] -translate-y-1/2 rounded-full border border-primary-strong/15"
                aria-hidden="true"
            />
            <span
                class="absolute top-1/2 -right-16 -z-10 size-[28rem] -translate-y-1/2 rounded-full border border-dashed border-primary-strong/20"
                aria-hidden="true"
            />
            <div
                class="mx-auto grid max-w-7xl gap-12 px-5 py-20 sm:px-8 lg:grid-cols-[1.3fr_1fr] lg:items-end lg:py-28"
            >
                <h2
                    class="text-[clamp(2.6rem,6vw,5.2rem)] leading-[0.98] font-semibold tracking-[-0.04em]"
                >
                    Stop posting to six apps by hand
                </h2>
                <div>
                    <p class="max-w-md text-lg leading-relaxed">
                        Fill your Brand Brain once, connect your AI, and plan
                        your next month of posts in one conversation, in your
                        voice.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-5">
                        <Button
                            as-child
                            size="lg"
                            class="group bg-primary-strong text-primary-strong-foreground hover:bg-primary-strong/90"
                        >
                            <a
                                :href="signupHref()"
                                data-testid="landing-get-started-footer"
                            >
                                Start for $0
                                <IconArrowRight
                                    class="size-4 transition-transform group-hover:translate-x-1"
                                />
                            </a>
                        </Button>
                        <span class="flex -space-x-2" aria-hidden="true">
                            <span
                                v-for="agent in LANDING_AGENTS"
                                :key="agent.name"
                                class="flex size-10 items-center justify-center rounded-full border-2 border-primary bg-card"
                            >
                                <component :is="agent.logo" class="size-5" />
                            </span>
                            <span
                                v-for="network in ctaNetworks"
                                :key="network"
                                class="flex size-10 items-center justify-center rounded-full border-2 border-primary bg-card"
                            >
                                <PlatformBrandIcon
                                    :platform="network"
                                    colored
                                    class="size-5"
                                />
                            </span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-5 pt-16 sm:px-8">
            <div
                class="grid gap-10 text-sm sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-[1.6fr_repeat(6,1fr)]"
            >
                <div class="sm:col-span-2 md:col-span-4 lg:col-span-1">
                    <AppLogo class="text-xl" />
                    <p
                        class="mt-3 max-w-xs leading-relaxed text-muted-foreground"
                    >
                        Your personal brand, run with the AI you already use.
                        Plan once, post everywhere, in your own voice.
                    </p>
                </div>

                <nav
                    v-for="column in FOOTER_COLUMNS"
                    :key="column.title"
                    :aria-label="columnLabel(column)"
                >
                    <p class="font-semibold">{{ column.title }}</p>
                    <ul class="mt-3 space-y-2.5 text-muted-foreground">
                        <li v-for="link in column.links" :key="link.label">
                            <a
                                v-if="hasHref(link)"
                                :href="anchorHref(link)"
                                :target="linkTarget(link)"
                                :rel="linkRel(link)"
                                :data-testid="linkTestId(link)"
                                class="inline-flex items-center gap-2 transition-colors hover:text-foreground"
                            >
                                <PlatformBrandIcon
                                    v-if="link.platform"
                                    :platform="link.platform"
                                    colored
                                    class="size-4 shrink-0"
                                />
                                {{ link.label }}
                                <span
                                    v-if="linkIsComingSoon(link)"
                                    class="text-xs text-muted-foreground/70"
                                    >Soon</span
                                >
                            </a>
                            <span v-else class="inline-flex items-center gap-2">
                                <PlatformBrandIcon
                                    v-if="link.platform"
                                    :platform="link.platform"
                                    colored
                                    class="size-4 shrink-0"
                                />
                                {{ link.label }}
                            </span>
                        </li>
                    </ul>

                    <template v-if="showsAccount(column)">
                        <p class="mt-8 font-semibold">
                            {{ FOOTER_ACCOUNT.title }}
                        </p>
                        <ul class="mt-3 space-y-2.5 text-muted-foreground">
                            <li
                                v-for="link in FOOTER_ACCOUNT.links"
                                :key="link.label"
                            >
                                <a
                                    :href="anchorHref(link)"
                                    class="transition-colors hover:text-foreground"
                                    >{{ link.label }}</a
                                >
                            </li>
                        </ul>
                    </template>
                </nav>
            </div>

            <div
                class="mt-14 flex flex-wrap items-center justify-between gap-3 border-t border-border pt-6 text-xs text-muted-foreground"
            >
                <span>© {{ year }} PostSensei</span>
                <button
                    v-if="consentNeeded"
                    type="button"
                    class="transition-colors hover:text-foreground"
                    data-testid="landing-cookie-settings"
                    @click="openCookieSettings"
                >
                    {{ $t('cookie_consent.settings') }}
                </button>
            </div>
        </div>

        <p
            class="landing-wordmark mt-6 overflow-hidden text-center text-[clamp(4rem,19vw,17rem)] leading-[0.78] font-bold tracking-[-0.06em] select-none"
            aria-hidden="true"
        >
            postsensei
        </p>
    </footer>
</template>

<style scoped>
.landing-wordmark {
    color: transparent;
    -webkit-text-stroke: 1.5px var(--border-strong);
    transition:
        color 500ms ease,
        -webkit-text-stroke-color 500ms ease;
}

.landing-wordmark:hover {
    color: var(--landing-lime);
    -webkit-text-stroke-color: var(--primary);
}
</style>
