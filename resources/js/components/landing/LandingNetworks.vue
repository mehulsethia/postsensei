<script setup lang="ts">
import {
    useIntersectionObserver,
    useIntervalFn,
    usePreferredReducedMotion,
} from '@vueuse/core';
import { computed, ref } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { useComingSoon } from '@/composables/useComingSoon';
import { getPlatformLabel } from '@/composables/usePlatformLogo';
import { HERO_AGENTS, type LandingAgent, NETWORKS } from '@/lib/landing';
import type { PlatformValue } from '@/types/platform';

/**
 * One brain, every network: PostSensei at the centre, the AI agents that connect to it on the
 * inner ring and every network it publishes to on the outer ring, turning the other way. Every
 * few seconds a lime spoke goes out to a network that is live today, as if a post went out.
 * The rings gather when they first scroll into view. A visitor who prefers reduced motion sees
 * them still, with no pulse.
 */
const PULSE_EVERY_MS = 2400;
const OUTER_RADIUS = 46;
const INNER_RADIUS = 28;

const { availableOf, isComingSoon } = useComingSoon();
const motion = usePreferredReducedMotion();

const heading = computed((): string => {
    const available = availableOf(NETWORKS).length;

    if (available === NETWORKS.length) {
        return `Publishes to ${available} networks`;
    }

    return `Publishes to ${available} networks, with more coming soon`;
});

/** The agents on the inner ring: everything the hero names, except the generic "AI agents". */
const agents = computed((): LandingAgent[] => HERO_AGENTS.slice(1));

const root = ref<HTMLElement | null>(null);
const gathered = ref(false);
const pulse = ref(0);
const pulseIndex = ref(-1);

useIntersectionObserver(
    root,
    ([entry]) => {
        if (entry?.isIntersecting) {
            gathered.value = true;
        }
    },
    { threshold: 0.25 },
);

const liveIndexes = computed((): number[] =>
    NETWORKS.flatMap((network, index) => {
        if (isComingSoon(network)) {
            return [];
        }

        return [index];
    }),
);

const nextPulse = (): void => {
    if (motion.value === 'reduce') {
        return;
    }

    if (!gathered.value) {
        return;
    }

    const choices = liveIndexes.value;

    if (choices.length === 0) {
        return;
    }

    pulse.value += 1;
    pulseIndex.value = choices[(pulse.value * 5) % choices.length];
};

useIntervalFn(nextPulse, PULSE_EVERY_MS);

const angleOf = (index: number, count: number, offset: number): number =>
    (360 / count) * index + offset;

const placement = (angle: number, radius: number): Record<string, string> => ({
    transform: `translate(-50%, -50%) rotate(${angle}deg) translateX(${radius}cqw) rotate(${-angle}deg)`,
});

const networkPlacement = (index: number): Record<string, string> =>
    placement(angleOf(index, NETWORKS.length, -90), OUTER_RADIUS);

const agentPlacement = (index: number): Record<string, string> =>
    placement(angleOf(index, agents.value.length, -64), INNER_RADIUS);

/** Each tile lands a little after the one before it. */
const gatherStyle = (index: number): Record<string, string> => ({
    transitionDelay: `${index * 55}ms`,
});

const gatherClass = computed((): string => {
    if (gathered.value) {
        return 'scale-100 opacity-100';
    }

    return 'scale-0 opacity-0';
});

const isPulsing = (index: number): boolean => index === pulseIndex.value;

const networkTileClass = (network: PlatformValue, index: number): string => {
    if (isComingSoon(network)) {
        return 'opacity-45 grayscale';
    }

    if (isPulsing(index)) {
        return 'scale-115 ring-2 ring-primary shadow-[0_0_0_6px_rgb(212_245_60/0.35)]';
    }

    return '';
};

const networkTileClasses = (
    network: PlatformValue,
    index: number,
): string[] => [gatherClass.value, networkTileClass(network, index)];

/** The agents land after every network. */
const agentGatherStyle = (index: number): Record<string, string> =>
    gatherStyle(index + NETWORKS.length);

const spokeStyle = computed(
    (): Record<string, string> => ({
        transform: `rotate(${angleOf(pulseIndex.value, NETWORKS.length, -90)}deg)`,
        width: `${OUTER_RADIUS}cqw`,
    }),
);

const hasPulse = computed((): boolean => pulseIndex.value >= 0);

const networkLabel = (network: PlatformValue): string => {
    if (isComingSoon(network)) {
        return `${getPlatformLabel(network)} (coming soon)`;
    }

    return getPlatformLabel(network);
};
</script>

<template>
    <figure
        ref="root"
        class="landing-orbit relative mx-auto w-full max-w-[36rem]"
        aria-labelledby="landing-networks-title"
        data-testid="landing-networks"
    >
        <div
            class="@container relative aspect-square w-full"
            aria-hidden="true"
        >
            <span
                class="absolute inset-[4%] rounded-full border border-dashed border-border-strong"
            />
            <span
                class="absolute inset-[13%] rounded-full border border-border/70"
            />
            <span
                class="absolute inset-[22%] rounded-full border border-dashed border-border-strong"
            />
            <span
                class="landing-orbit-glow absolute inset-[34%] rounded-full bg-primary/25 blur-2xl"
            />

            <div class="landing-orbit-outer absolute inset-0">
                <span
                    v-if="hasPulse"
                    :key="pulse"
                    class="landing-spoke absolute top-1/2 left-1/2 h-0.5 origin-left rounded-full bg-gradient-to-r from-primary-strong/0 via-primary to-primary"
                    :style="spokeStyle"
                />
                <span
                    v-for="(network, index) in NETWORKS"
                    :key="network"
                    class="absolute top-1/2 left-1/2"
                    :style="networkPlacement(index)"
                >
                    <span class="landing-orbit-upright block">
                        <span
                            class="flex size-[11cqw] max-h-14 min-h-10 max-w-14 min-w-10 items-center justify-center rounded-2xl border border-border bg-card shadow-[0_10px_24px_-14px_rgb(22_22_22/0.4)] transition-[transform,opacity,box-shadow] duration-500"
                            :class="networkTileClasses(network, index)"
                            :style="gatherStyle(index)"
                        >
                            <PlatformBrandIcon
                                :platform="network"
                                colored
                                class="size-[55%]"
                            />
                        </span>
                    </span>
                </span>
            </div>

            <div class="landing-orbit-inner absolute inset-0">
                <span
                    v-for="(agent, index) in agents"
                    :key="agent.name"
                    class="absolute top-1/2 left-1/2"
                    :style="agentPlacement(index)"
                >
                    <span class="landing-orbit-upright-inner block">
                        <span
                            class="flex size-[8.5cqw] max-h-11 min-h-8 max-w-11 min-w-8 items-center justify-center rounded-full border border-border bg-background shadow-sm transition-[transform,opacity] duration-500"
                            :class="gatherClass"
                            :style="agentGatherStyle(index)"
                        >
                            <component
                                :is="agent.logo"
                                class="size-[52%]"
                                :class="agent.logoClass"
                            />
                        </span>
                    </span>
                </span>
            </div>

            <span
                class="absolute top-1/2 left-1/2 flex size-[22cqw] -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-primary-strong shadow-[0_0_0_10px_rgb(212_245_60/0.35),0_30px_60px_-20px_rgb(22_22_22/0.6)]"
            >
                <span
                    class="landing-orbit-ping absolute inset-0 rounded-full border-2 border-primary"
                />
                <AppLogo variant="mark" class="text-[9cqw]" />
            </span>
        </div>

        <figcaption
            id="landing-networks-title"
            class="mt-4 text-center text-sm font-medium text-muted-foreground"
        >
            {{ heading }}
        </figcaption>
        <ul class="sr-only">
            <li v-for="network in NETWORKS" :key="network">
                {{ networkLabel(network) }}
            </li>
        </ul>
    </figure>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .landing-orbit-outer,
    .landing-orbit-upright {
        animation: landing-orbit-spin 90s linear infinite;
    }

    .landing-orbit-upright {
        animation-direction: reverse;
    }

    .landing-orbit-inner,
    .landing-orbit-upright-inner {
        animation: landing-orbit-spin 60s linear infinite reverse;
    }

    .landing-orbit-upright-inner {
        animation-direction: normal;
    }

    .landing-orbit:hover .landing-orbit-outer,
    .landing-orbit:hover .landing-orbit-upright,
    .landing-orbit:hover .landing-orbit-inner,
    .landing-orbit:hover .landing-orbit-upright-inner {
        animation-play-state: paused;
    }

    .landing-spoke {
        animation: landing-spoke 1.6s ease-out forwards;
    }

    .landing-orbit-ping {
        animation: landing-orbit-ping 2.4s ease-out infinite;
    }

    .landing-orbit-glow {
        animation: landing-orbit-glow 4.8s ease-in-out infinite;
    }
}

.landing-spoke {
    opacity: 0;
}

.landing-orbit-ping {
    opacity: 0;
}

@keyframes landing-orbit-spin {
    to {
        transform: rotate(360deg);
    }
}

@keyframes landing-spoke {
    0% {
        opacity: 0;
        clip-path: inset(0 100% 0 0);
    }

    30% {
        opacity: 1;
        clip-path: inset(0 0 0 0);
    }

    100% {
        opacity: 0;
        clip-path: inset(0 0 0 0);
    }
}

@keyframes landing-orbit-ping {
    0% {
        opacity: 0.8;
        transform: scale(1);
    }

    100% {
        opacity: 0;
        transform: scale(1.6);
    }
}

@keyframes landing-orbit-glow {
    0%,
    100% {
        opacity: 0.6;
        transform: scale(1);
    }

    50% {
        opacity: 1;
        transform: scale(1.12);
    }
}
</style>
