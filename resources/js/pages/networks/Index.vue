<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowUpRight } from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { computed } from 'vue';

import ComingSoonPill from '@/components/landing/ComingSoonPill.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingFaq from '@/components/landing/LandingFaq.vue';
import LandingFeature from '@/components/landing/LandingFeature.vue';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingHeader from '@/components/landing/LandingHeader.vue';
import LandingNetworks from '@/components/landing/LandingNetworks.vue';
import LandingPageHero from '@/components/landing/LandingPageHero.vue';
import NetworkPoints from '@/components/landing/networks/NetworkPoints.vue';
import NetworkTile from '@/components/landing/networks/NetworkTile.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { Button } from '@/components/ui/button';
import { useGoogleSignup } from '@/composables/landing/useGoogleSignup';
import { useComingSoon } from '@/composables/useComingSoon';
import { COMPOSER_SOURCE, COMPOSER_VERSIONS, signupHref } from '@/lib/landing';
import {
    type MarketingNetwork,
    NETWORK_GROUPS,
    NETWORK_INDEX_FAQ,
    networksInGroup,
    networksWithAnalytics,
} from '@/lib/networks';
import { show as networkShow } from '@/routes/networks';

/** Every social network PostSensei publishes to, at `/channels` (English only, DECISIONS.md 017). */
defineProps<{
    sourceCodeUrl: string;
    docsUrl: string;
    privacyUrl: string;
    termsUrl: string;
}>();

const { isComingSoon } = useComingSoon();

/** Networks with analytics that PostSensei publishes to today. */
const analyticsNetworks = computed((): MarketingNetwork[] =>
    networksWithAnalytics().filter(
        (network) => !isComingSoon(network.platform),
    ),
);

const ONE_POST_POINTS = [
    'Every channel in one post',
    'Different text for a network when it needs it',
    'A live preview for every network',
];

const analyticsPoints = computed((): string[] => [
    `Analytics for ${analyticsNetworks.value.length} networks, with more on the way`,
    'Your top posts, and the change from the period before',
    'Ask your AI what worked and plan the next week from it',
]);

const networkIsComingSoon = (network: MarketingNetwork): boolean =>
    isComingSoon(network.platform);

const { googleEnabled, googleUrl } = useGoogleSignup();

const networkHref = (network: MarketingNetwork): string =>
    networkShow.url(network.slug);

const networkTestId = (network: MarketingNetwork): string =>
    `networks-card-${network.slug}`;

const formatsLine = (network: MarketingNetwork): string =>
    network.formats.join(' · ');
</script>

<template>
    <div
        class="min-h-screen bg-background text-foreground antialiased"
        data-testid="networks-page"
    >
        <Head title="Your social networks in one scheduler">
            <meta
                name="description"
                content="Plan, write and schedule posts to LinkedIn, Threads, Instagram, Facebook and more from one calendar, with the AI you already use."
            />
        </Head>

        <LandingHeader />

        <main>
            <LandingPageHero
                title="Your social networks in one scheduler"
                description="Plan, write and schedule posts to LinkedIn, Threads, Instagram, Facebook and more from one calendar, with the AI you already use. New networks arrive one by one."
            >
                <template #eyebrow>
                    <LandingEyebrow label="Networks" />
                </template>

                <div class="mt-9 flex flex-wrap items-center gap-3">
                    <Button
                        as-child
                        size="lg"
                        class="group bg-primary-strong text-primary-strong-foreground hover:bg-primary hover:text-primary-foreground"
                    >
                        <a
                            :href="signupHref()"
                            data-testid="networks-get-started-hero"
                        >
                            Start for $0
                            <IconArrowUpRight
                                class="size-4 transition-transform group-hover:rotate-45"
                                aria-hidden="true"
                            />
                        </a>
                    </Button>
                    <Button
                        v-if="googleEnabled"
                        as-child
                        size="lg"
                        variant="outline"
                        class="bg-card"
                    >
                        <a :href="googleUrl" data-testid="networks-google">
                            <Google class="size-4" aria-hidden="true" />
                            Join with Google
                        </a>
                    </Button>
                </div>

                <template #aside>
                    <LandingNetworks />
                </template>
            </LandingPageHero>

            <section
                class="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:py-24"
                aria-labelledby="networks-list-title"
            >
                <div
                    class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-end"
                >
                    <div>
                        <LandingEyebrow number="01" label="Every network" />
                        <h2
                            id="networks-list-title"
                            class="mt-5 max-w-2xl text-[clamp(1.9rem,3.4vw,2.8rem)] leading-[1.04] font-semibold tracking-[-0.035em]"
                        >
                            Social networks you can schedule with PostSensei
                        </h2>
                    </div>
                    <p
                        class="max-w-md text-lg text-muted-foreground lg:justify-self-end"
                    >
                        Open a network to see its formats, options and what your
                        AI can do there.
                    </p>
                </div>

                <div
                    v-for="group in NETWORK_GROUPS"
                    :key="group.key"
                    class="mt-14"
                >
                    <h3
                        class="font-mono text-xs tracking-[0.14em] text-muted-foreground uppercase"
                    >
                        {{ group.title }}
                    </h3>
                    <ul
                        class="mt-4 grid border-t border-l border-border sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <li
                            v-for="network in networksInGroup(group.key)"
                            :key="network.slug"
                            class="border-r border-b border-border"
                        >
                            <Link
                                :href="networkHref(network)"
                                class="group relative flex h-full items-center gap-4 overflow-hidden p-5 transition-colors hover:bg-card focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                                :data-testid="networkTestId(network)"
                            >
                                <span
                                    class="absolute inset-x-0 bottom-0 h-0.5 origin-left scale-x-0 bg-primary transition-transform duration-300 group-hover:scale-x-100"
                                    aria-hidden="true"
                                />
                                <NetworkTile
                                    :platform="network.platform"
                                    class="size-12 transition-transform duration-300 group-hover:-rotate-6"
                                />
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="flex items-center gap-2 font-semibold"
                                        >{{ network.name }}
                                        <ComingSoonPill
                                            v-if="networkIsComingSoon(network)"
                                    /></span>
                                    <span
                                        class="block text-sm text-muted-foreground"
                                        >{{ formatsLine(network) }}</span
                                    >
                                </span>
                                <IconArrowUpRight
                                    class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:rotate-45 group-hover:text-foreground"
                                    aria-hidden="true"
                                />
                            </Link>
                        </li>
                    </ul>
                </div>
            </section>

            <LandingFeature tint="bg-landing-sand">
                <template #visual>
                    <div class="w-full max-w-md space-y-3" aria-hidden="true">
                        <p
                            class="rounded-2xl rounded-br-md bg-primary-strong px-4 py-3 text-sm leading-relaxed text-primary-strong-foreground"
                        >
                            {{ COMPOSER_SOURCE }}
                        </p>
                        <div
                            v-for="version in COMPOSER_VERSIONS"
                            :key="version.label"
                            class="rounded-[1.1rem] border border-border bg-card p-4 shadow-md"
                        >
                            <p
                                class="flex items-center gap-2 text-xs font-semibold text-muted-foreground"
                            >
                                <PlatformBrandIcon
                                    :platform="version.platform"
                                    colored
                                    class="size-4"
                                />
                                {{ version.label }}
                            </p>
                            <p class="mt-2 text-sm leading-relaxed">
                                {{ version.text }}
                            </p>
                        </div>
                    </div>
                </template>
                <NetworkPoints
                    heading="One post, adjusted for each network"
                    body="Pick your channels and write once. Customize the text for any network that needs it, or let your AI write each version from your Brand Brain. The preview shows the post as it will go out."
                    :points="ONE_POST_POINTS"
                />
            </LandingFeature>

            <LandingFeature tint="bg-landing-sky">
                <template #visual>
                    <ul
                        class="grid w-full max-w-md grid-cols-3 gap-2.5"
                        aria-hidden="true"
                    >
                        <li
                            v-for="network in analyticsNetworks"
                            :key="network.slug"
                            class="flex aspect-square items-center justify-center rounded-2xl border border-border bg-card shadow-md"
                        >
                            <PlatformBrandIcon
                                :platform="network.platform"
                                colored
                                class="size-9"
                            />
                        </li>
                    </ul>
                </template>
                <NetworkPoints
                    heading="Analytics for every network, side by side"
                    body="Followers, reach and engagement for each channel in one report, next to the period before."
                    :points="analyticsPoints"
                />
            </LandingFeature>

            <LandingFaq :entries="NETWORK_INDEX_FAQ" />
        </main>

        <LandingFooter
            :source-code-url="sourceCodeUrl"
            :docs-url="docsUrl"
            :privacy-url="privacyUrl"
            :terms-url="termsUrl"
        />
    </div>
</template>
