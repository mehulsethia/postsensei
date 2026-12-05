<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconArrowRight } from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { useIntervalFn, usePreferredReducedMotion } from '@vueuse/core';
import { computed, ref } from 'vue';

import LandingAgentDemo from '@/components/landing/LandingAgentDemo.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { Button } from '@/components/ui/button';
import { useSocialSignupQuery } from '@/composables/useSocialSignupQuery';
import {
    FLOATING_NETWORKS,
    HERO_AGENT_INTERVAL_MS,
    HERO_AGENTS,
    type LandingAgent,
    SIGNUP_OFFER,
    signupHref,
} from '@/lib/landing';
import { redirect as googleRedirect } from '@/routes/auth/google';

/**
 * The first screen: the promise, with the headline cycling through the AI agents that work
 * with PostSensei, network tiles floating around, and the desktop where the AI plans a week in
 * PostSensei. A visitor who prefers reduced motion keeps "AI agents".
 */
const page = usePage();
const agentIndex = ref(0);
const headlineIndex = ref(0);
const reducedMotion = usePreferredReducedMotion();

const agent = computed(
    (): LandingAgent => HERO_AGENTS[headlineIndex.value % HERO_AGENTS.length],
);

const nextHeadlineAgent = (): void => {
    if (reducedMotion.value === 'reduce') {
        return;
    }

    headlineIndex.value = (headlineIndex.value + 1) % HERO_AGENTS.length;
};

useIntervalFn(nextHeadlineAgent, HERO_AGENT_INTERVAL_MS);

const googleEnabled = computed((): boolean =>
    Boolean(page.props.googleAuthEnabled),
);

const signupQuery = useSocialSignupQuery(() => null);

const googleUrl = computed((): string =>
    googleRedirect.url({
        query: { ...signupQuery.value, offer: SIGNUP_OFFER },
    }),
);

const floatStyle = (delay: string): Record<string, string> => ({
    animationDelay: delay,
});
</script>

<template>
    <section
        class="relative px-3 pt-3 sm:px-4 sm:pt-4"
        data-testid="landing-hero"
    >
        <div
            class="relative overflow-hidden rounded-[2rem] bg-gradient-to-b from-landing-lime via-landing-lime/60 to-background px-5 pt-32 pb-10 sm:rounded-[2.5rem] sm:pt-40"
        >
            <div
                class="pointer-events-none absolute inset-x-0 top-0 h-[46rem]"
                aria-hidden="true"
            >
                <span
                    v-for="network in FLOATING_NETWORKS"
                    :key="network.platform"
                    class="landing-float absolute hidden size-16 items-center justify-center rounded-2xl border border-white bg-card shadow-[0_14px_30px_-14px_rgb(22_22_22/0.35)] xl:flex"
                    :class="network.position"
                    :style="floatStyle(network.delay)"
                >
                    <PlatformBrandIcon
                        :platform="network.platform"
                        colored
                        class="size-8"
                    />
                </span>
            </div>

            <div class="relative mx-auto max-w-4xl text-center">
                <h1
                    class="text-[clamp(2.6rem,6.8vw,5.4rem)] leading-[0.98] font-bold tracking-[-0.045em] text-balance"
                >
                    Run your personal brand on autopilot with
                    <span
                        data-testid="landing-hero-agent"
                        aria-live="polite"
                        class="inline-flex items-center gap-[0.18em] align-bottom whitespace-nowrap"
                    >
                        <span
                            class="inline-flex size-[0.95em] items-center justify-center rounded-[0.22em] border border-border bg-card shadow-sm"
                        >
                            <Transition name="landing-swap" mode="out-in">
                                <component
                                    :is="agent.logo"
                                    :key="agent.name"
                                    class="size-[0.58em]"
                                    :class="agent.logoClass"
                                />
                            </Transition>
                        </span>
                        <Transition name="landing-swap" mode="out-in">
                            <span
                                :key="agent.name"
                                data-testid="landing-hero-agent-name"
                                >{{ agent.name }}</span
                            >
                        </Transition>
                    </span>
                </h1>
                <p
                    class="mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-muted-foreground sm:text-xl"
                >
                    PostSensei learns your voice, your stories and your facts.
                    Your AI writes from them, schedules across your networks and
                    tells you what worked, so every post still sounds like you.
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
                        <a :href="googleUrl" data-testid="landing-google">
                            <Google class="size-4" aria-hidden="true" />
                            Join with Google
                        </a>
                    </Button>
                    <Button as-child size="lg">
                        <a
                            :href="signupHref()"
                            data-testid="landing-get-started-hero"
                        >
                            Start for $0
                            <IconArrowRight class="size-4" />
                        </a>
                    </Button>
                </div>
                <p class="mt-5 text-sm text-muted-foreground">
                    Works with Claude, ChatGPT, OpenClaw and any AI agent that
                    speaks MCP.
                </p>
            </div>

            <div class="relative mx-auto mt-16 max-w-6xl">
                <LandingAgentDemo v-model:agent="agentIndex" />
            </div>
        </div>
    </section>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .landing-float {
        animation: landing-float 7s ease-in-out infinite;
    }

    .landing-swap-enter-active,
    .landing-swap-leave-active {
        transition:
            opacity 220ms ease,
            transform 220ms ease;
    }

    .landing-swap-enter-from {
        opacity: 0;
        transform: translateY(0.3em);
    }

    .landing-swap-leave-to {
        opacity: 0;
        transform: translateY(-0.3em);
    }
}

@keyframes landing-float {
    0%,
    100% {
        transform: translateY(0) rotate(-2deg);
    }

    50% {
        transform: translateY(-12px) rotate(2deg);
    }
}
</style>
