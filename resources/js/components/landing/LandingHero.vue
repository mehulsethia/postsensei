<script setup lang="ts">
import { IconArrowRight } from '@tabler/icons-vue';
import Google from '@thesvg/vue/google';
import { useIntervalFn, usePreferredReducedMotion } from '@vueuse/core';
import { computed, ref } from 'vue';

import LandingAgentDemo from '@/components/landing/LandingAgentDemo.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingNetworks from '@/components/landing/LandingNetworks.vue';
import { Button } from '@/components/ui/button';
import { useGoogleSignup } from '@/composables/landing/useGoogleSignup';
import { useScrollProgress } from '@/composables/landing/useScrollProgress';
import {
    HERO_AGENT_INTERVAL_MS,
    HERO_AGENTS,
    type LandingAgent,
    signupHref,
} from '@/lib/landing';

/**
 * The first screen: the promise on the left, with the headline cycling through the AI agents
 * that work with PostSensei, and the orbit of agents and networks on the right. Below it, the
 * desktop where the AI plans a week in PostSensei, tilted back until it is scrolled into view.
 * A visitor who prefers reduced motion keeps "AI agents" and a flat desktop.
 */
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

const { googleEnabled, googleUrl } = useGoogleSignup();

const demo = ref<HTMLElement | null>(null);
const demoProgress = useScrollProgress(demo, 0.3);

/** The desktop leans back and sits lower until it is scrolled into view, then lies flat. */
const demoStyle = computed((): Record<string, string> => {
    const remaining = 1 - demoProgress.value;

    return {
        transform: `perspective(1800px) rotateX(${remaining * 22}deg) scale(${0.9 + demoProgress.value * 0.1}) translateY(${remaining * 48}px)`,
    };
});

const glowStyle = computed(
    (): Record<string, string> => ({
        opacity: `${0.35 + demoProgress.value * 0.65}`,
    }),
);
</script>

<template>
    <section
        class="relative overflow-hidden border-b border-border pt-28 sm:pt-32"
        data-testid="landing-hero"
    >
        <div
            class="landing-dots pointer-events-none absolute inset-0"
            aria-hidden="true"
        />

        <div
            class="relative mx-auto grid max-w-7xl items-center gap-14 px-5 sm:px-8 lg:grid-cols-[1.08fr_1fr] lg:gap-10"
        >
            <div>
                <LandingEyebrow label="Your voice · your AI · every network" />

                <h1
                    class="mt-6 text-[clamp(2.4rem,4.6vw,4.2rem)] leading-[1.02] font-semibold tracking-[-0.035em] text-balance"
                >
                    Run your personal brand
                    <span class="landing-highlight">on autopilot</span> with
                    <span
                        data-testid="landing-hero-agent"
                        aria-live="polite"
                        class="inline-flex items-center gap-[0.18em] align-bottom whitespace-nowrap"
                    >
                        <span
                            class="inline-flex size-[0.95em] items-center justify-center rounded-full border border-border bg-card shadow-sm"
                        >
                            <Transition name="landing-swap" mode="out-in">
                                <component
                                    :is="agent.logo"
                                    :key="agent.name"
                                    class="size-[0.55em]"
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
                    class="mt-7 max-w-xl text-lg leading-relaxed text-muted-foreground sm:text-xl"
                >
                    PostSensei learns your voice, your stories and your facts.
                    Your AI writes from them, schedules across your networks and
                    tells you what worked, so every post still sounds like you.
                </p>

                <div class="mt-9 flex flex-wrap items-center gap-3">
                    <Button as-child size="lg" class="group">
                        <a
                            :href="signupHref()"
                            data-testid="landing-get-started-hero"
                        >
                            Start for $0
                            <IconArrowRight
                                class="size-4 transition-transform group-hover:translate-x-1"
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
                        <a :href="googleUrl" data-testid="landing-google">
                            <Google class="size-4" aria-hidden="true" />
                            Join with Google
                        </a>
                    </Button>
                </div>
                <p
                    class="mt-6 flex items-start gap-2 text-sm text-muted-foreground"
                >
                    <span
                        class="landing-live mt-1.5 size-2 shrink-0 rounded-full bg-primary-text"
                        aria-hidden="true"
                    />
                    Works with Claude, ChatGPT, OpenClaw and any AI agent that
                    speaks MCP.
                </p>
            </div>

            <LandingNetworks />
        </div>

        <div
            ref="demo"
            class="relative mx-auto mt-20 max-w-6xl px-5 pb-20 sm:px-8 lg:mt-24"
        >
            <div class="mb-6 flex items-center justify-between gap-4">
                <LandingEyebrow label="Watch your AI plan a week" />
                <span
                    class="hidden font-mono text-xs text-muted-foreground sm:block"
                    >Live demo, sample posts</span
                >
            </div>
            <div
                class="pointer-events-none absolute inset-x-[10%] top-1/3 h-2/3 rounded-full bg-primary/40 blur-[90px] transition-opacity"
                :style="glowStyle"
                aria-hidden="true"
            />
            <div
                class="relative origin-top will-change-transform"
                :style="demoStyle"
            >
                <LandingAgentDemo v-model:agent="agentIndex" />
            </div>
        </div>
    </section>
</template>

<style scoped>
.landing-dots {
    background-image: radial-gradient(
        var(--border-strong) 1px,
        transparent 1.2px
    );
    background-size: 22px 22px;
    mask-image: radial-gradient(
        ellipse 70% 60% at 70% 30%,
        black 20%,
        transparent 75%
    );
}

/* A lime highlighter stroke swept under "on autopilot". */
.landing-highlight {
    background-image: linear-gradient(var(--primary), var(--primary));
    background-position: 0 88%;
    background-repeat: no-repeat;
    background-size: 100% 0.32em;
    box-decoration-break: clone;
}

@media (prefers-reduced-motion: no-preference) {
    .landing-highlight {
        animation: landing-highlight 900ms 300ms cubic-bezier(0.65, 0, 0.35, 1)
            backwards;
    }

    .landing-live {
        animation: landing-live 2s ease-in-out infinite;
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

@keyframes landing-highlight {
    from {
        background-size: 0% 0.32em;
    }
}

@keyframes landing-live {
    0%,
    100% {
        box-shadow: 0 0 0 0 rgb(91 110 0 / 0.45);
    }

    50% {
        box-shadow: 0 0 0 6px rgb(91 110 0 / 0);
    }
}
</style>
