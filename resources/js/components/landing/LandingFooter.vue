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

/** The closing call to action, the footer columns and the wordmark the page ends on. */
const props = defineProps<{
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();

const { availableOf, isComingSoon } = useComingSoon();

/** Six networks PostSensei publishes to today, for the closing call to action. */
const ctaNetworks = computed(() => availableOf(NETWORKS).slice(0, 6));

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
    <footer class="px-3 pb-3 sm:px-4 sm:pb-4">
        <div
            class="relative overflow-hidden rounded-[2rem] bg-primary px-6 py-20 text-center text-primary-strong sm:rounded-[2.5rem] lg:py-28"
        >
            <div class="flex justify-center -space-x-2.5" aria-hidden="true">
                <span
                    v-for="agent in LANDING_AGENTS"
                    :key="agent.name"
                    class="flex size-14 items-center justify-center rounded-2xl border-2 border-primary bg-card shadow-md"
                >
                    <component :is="agent.logo" class="size-7" />
                </span>
                <span
                    v-for="network in ctaNetworks"
                    :key="network"
                    class="flex size-14 items-center justify-center rounded-2xl border-2 border-primary bg-card shadow-md"
                >
                    <PlatformBrandIcon
                        :platform="network"
                        colored
                        class="size-7"
                    />
                </span>
            </div>
            <h2
                class="mx-auto mt-10 max-w-3xl text-[clamp(2.6rem,6vw,5rem)] leading-[0.98] font-bold tracking-[-0.045em]"
            >
                Stop posting to six apps by hand
            </h2>
            <p class="mx-auto mt-6 max-w-xl text-lg leading-relaxed">
                Fill your Brand Brain once, connect your AI, and plan your next
                month of posts in one conversation, in your voice.
            </p>
            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <Button
                    as-child
                    size="lg"
                    class="bg-primary-strong text-primary-strong-foreground hover:bg-primary-strong/90"
                >
                    <a
                        :href="signupHref()"
                        data-testid="landing-get-started-footer"
                    >
                        Start for $0
                        <IconArrowRight class="size-4" />
                    </a>
                </Button>
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-3 pt-16">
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
                <span
                    >© {{ year }} PostSensei. Open source under AGPL-3.0.</span
                >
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
            class="pointer-events-none mt-6 overflow-hidden text-center text-[clamp(4rem,19vw,17rem)] leading-[0.78] font-bold tracking-[-0.06em] text-landing-lime select-none"
            aria-hidden="true"
        >
            postsensei
        </p>
    </footer>
</template>
