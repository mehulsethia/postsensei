<script setup lang="ts">
import {
    IconArrowUpRight,
    IconCalendarEvent,
    IconCircleCheckFilled,
    IconPlus,
} from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import ComingSoonPill from '@/components/landing/ComingSoonPill.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingPageHero from '@/components/landing/LandingPageHero.vue';
import NetworkTile from '@/components/landing/networks/NetworkTile.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { Button } from '@/components/ui/button';
import { useGoogleSignup } from '@/composables/landing/useGoogleSignup';
import { useComingSoon } from '@/composables/useComingSoon';
import { signupHref } from '@/lib/landing';
import type { MarketingNetwork } from '@/lib/networks';

/**
 * A network page's first screen: the promise, the ways in and the formats PostSensei publishes
 * there on the left; on the right, the network joined to PostSensei over a scheduled post.
 */
const props = defineProps<{
    network: MarketingNetwork;
}>();

const { isComingSoon } = useComingSoon();

const comingSoon = computed((): boolean =>
    isComingSoon(props.network.platform),
);

const comingSoonNote = computed(
    (): string =>
        `PostSensei does not publish to ${props.network.name} yet. Start today with your other networks, and ${props.network.name} shows up in your account the day it ships.`,
);

const eyebrowLabel = computed((): string => `${props.network.name} scheduler`);

const { googleEnabled, googleUrl } = useGoogleSignup();
</script>

<template>
    <div data-testid="network-hero">
        <LandingPageHero
            :title="network.headline"
            :description="network.intro"
            title-test-id="network-hero-title"
        >
            <template #eyebrow>
                <div class="flex flex-wrap items-center gap-3">
                    <LandingEyebrow :label="eyebrowLabel" />
                    <span v-if="comingSoon" data-testid="network-coming-soon">
                        <ComingSoonPill />
                    </span>
                </div>
            </template>

            <p
                v-if="comingSoon"
                class="mt-5 max-w-2xl border-l-2 border-primary py-1 pl-4 text-base leading-relaxed"
                data-testid="network-coming-soon-note"
            >
                {{ comingSoonNote }}
            </p>

            <div class="mt-9 flex flex-wrap items-center gap-3">
                <Button
                    as-child
                    size="lg"
                    class="group bg-primary-strong text-primary-strong-foreground hover:bg-primary hover:text-primary-foreground"
                >
                    <a
                        :href="signupHref()"
                        data-testid="network-get-started-hero"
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
                    <a :href="googleUrl" data-testid="network-google">
                        <Google class="size-4" aria-hidden="true" />
                        Join with Google
                    </a>
                </Button>
            </div>

            <ul
                class="mt-8 flex flex-wrap gap-2"
                aria-label="Formats"
                data-testid="network-formats"
            >
                <li
                    v-for="format in network.formats"
                    :key="format"
                    class="rounded-md border border-border-strong bg-card px-3 py-1.5 font-mono text-xs tracking-[0.06em]"
                >
                    {{ format }}
                </li>
            </ul>

            <template #aside>
                <div
                    class="relative overflow-hidden rounded-[1.75rem] border border-border-strong bg-landing-lime/60 p-6 sm:p-10"
                    aria-hidden="true"
                >
                    <div class="network-hero-dots absolute inset-0" />

                    <div
                        class="relative flex items-center justify-center gap-4"
                    >
                        <NetworkTile
                            :platform="network.platform"
                            class="size-16 -rotate-6 shadow-lg"
                        />
                        <span
                            class="flex size-9 items-center justify-center rounded-full border border-border-strong bg-card"
                        >
                            <IconPlus class="size-4 text-muted-foreground" />
                        </span>
                        <span
                            class="flex size-16 rotate-6 items-center justify-center rounded-xl bg-primary-strong text-4xl text-primary shadow-lg"
                        >
                            <AppLogo variant="mark" />
                        </span>
                    </div>

                    <div
                        class="network-hero-line relative mx-auto my-4 h-10 w-px"
                    />

                    <div
                        class="relative rounded-[1.25rem] border border-border bg-card p-5 shadow-[0_40px_80px_-40px_rgb(22_22_22/0.45)] sm:p-6"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="relative flex size-10 items-center justify-center rounded-full bg-landing-sand font-bold"
                            >
                                Y
                                <span
                                    class="absolute -right-1 -bottom-1 flex size-5 items-center justify-center rounded-full bg-card ring-1 ring-border"
                                >
                                    <PlatformBrandIcon
                                        :platform="network.platform"
                                        colored
                                        class="size-3.5"
                                    />
                                </span>
                            </span>
                            <div>
                                <p class="text-sm font-semibold">You</p>
                                <p
                                    class="flex items-center gap-1 text-xs text-muted-foreground"
                                >
                                    <IconCalendarEvent class="size-3.5" />
                                    Thu 09:00
                                </p>
                            </div>
                            <span
                                class="ml-auto flex items-center gap-1 rounded-full bg-primary-subtle px-2.5 py-1 text-xs font-semibold text-primary-text"
                            >
                                <IconCircleCheckFilled class="size-3.5" />
                                Scheduled
                            </span>
                        </div>
                        <p class="mt-4 leading-relaxed">
                            {{ network.sample }}
                        </p>
                    </div>
                </div>
            </template>
        </LandingPageHero>
    </div>
</template>

<style scoped>
.network-hero-dots {
    background-image: radial-gradient(
        rgb(22 22 22 / 0.12) 1px,
        transparent 1.2px
    );
    background-size: 18px 18px;
}

/* A dashed line runs from the pair down into the post, as if publishing into it. */
.network-hero-line {
    background-image: linear-gradient(
        to bottom,
        var(--primary-strong) 50%,
        transparent 50%
    );
    background-size: 1px 8px;
    animation: network-hero-flow 900ms linear infinite;
}

@keyframes network-hero-flow {
    to {
        background-position: 0 8px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .network-hero-line {
        animation: none;
    }
}
</style>
