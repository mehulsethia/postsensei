<script setup lang="ts">
import {
    IconArrowRight,
    IconCalendarEvent,
    IconCircleCheckFilled,
    IconPlus,
} from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import ComingSoonPill from '@/components/landing/ComingSoonPill.vue';
import NetworkTile from '@/components/landing/networks/NetworkTile.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { Button } from '@/components/ui/button';
import { useGoogleSignup } from '@/composables/landing/useGoogleSignup';
import { useComingSoon } from '@/composables/useComingSoon';
import { signupHref } from '@/lib/landing';
import type { MarketingNetwork } from '@/lib/networks';

/**
 * A network page's first screen: the network and PostSensei side by side, the promise, the
 * ways in, the formats PostSensei publishes there, and a scheduled post in its preview.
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

const { googleEnabled, googleUrl } = useGoogleSignup();
</script>

<template>
    <section
        class="relative px-3 pt-3 sm:px-4 sm:pt-4"
        data-testid="network-hero"
    >
        <div
            class="relative overflow-hidden rounded-[2rem] bg-gradient-to-b from-landing-lime via-landing-lime/60 to-background px-5 pt-32 pb-16 sm:rounded-[2.5rem] sm:pt-40"
        >
            <div class="relative mx-auto max-w-4xl text-center">
                <div
                    class="flex items-center justify-center gap-3"
                    aria-hidden="true"
                >
                    <NetworkTile :platform="network.platform" class="size-16" />
                    <IconPlus class="size-5 text-muted-foreground" />
                    <span
                        class="flex size-16 items-center justify-center rounded-xl border border-border bg-card text-4xl shadow-sm"
                    >
                        <AppLogo variant="mark" />
                    </span>
                </div>
                <div
                    v-if="comingSoon"
                    class="mt-6 flex justify-center"
                    data-testid="network-coming-soon"
                >
                    <ComingSoonPill />
                </div>
                <h1
                    class="mt-8 text-[clamp(2.4rem,6vw,4.6rem)] leading-[0.98] font-bold tracking-[-0.045em] text-balance"
                    data-testid="network-hero-title"
                >
                    {{ network.headline }}
                </h1>
                <p
                    class="mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-muted-foreground sm:text-xl"
                >
                    {{ network.intro }}
                </p>
                <p
                    v-if="comingSoon"
                    class="mx-auto mt-4 max-w-2xl rounded-2xl bg-card/70 px-5 py-3 text-base leading-relaxed"
                    data-testid="network-coming-soon-note"
                >
                    {{ comingSoonNote }}
                </p>

                <div
                    class="mt-9 flex flex-wrap items-center justify-center gap-3"
                >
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
                    <Button as-child size="lg">
                        <a
                            :href="signupHref()"
                            data-testid="network-get-started-hero"
                        >
                            Start for $0
                            <IconArrowRight class="size-4" />
                        </a>
                    </Button>
                </div>

                <ul
                    class="mt-8 flex flex-wrap justify-center gap-2"
                    aria-label="Formats"
                    data-testid="network-formats"
                >
                    <li
                        v-for="format in network.formats"
                        :key="format"
                        class="rounded-full border border-border bg-card px-3.5 py-1.5 text-sm font-medium"
                    >
                        {{ format }}
                    </li>
                </ul>
            </div>

            <div
                class="relative mx-auto mt-14 max-w-xl rounded-[1.5rem] border border-border bg-card p-5 text-left shadow-[0_40px_80px_-40px_rgb(22_22_22/0.35)] sm:p-6"
                aria-hidden="true"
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
                <p class="mt-4 leading-relaxed">{{ network.sample }}</p>
            </div>
        </div>
    </section>
</template>
