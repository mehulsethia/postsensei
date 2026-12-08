<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconArrowUpRight, IconMessageCircle } from '@tabler/icons-vue';
import { computed } from 'vue';

import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import { LANDING_AGENTS } from '@/lib/landing';
import type { MarketingNetwork } from '@/lib/networks';
import { index as agentsIndex } from '@/routes/agents';

/**
 * The dark band of a network page: the user's own AI running this network through PostSensei,
 * with a prompt to try and a way to the AI agent pages.
 */
const props = defineProps<{
    network: MarketingNetwork;
}>();

const heading = computed(
    (): string => `Let your AI run ${props.network.name} for you`,
);

const prompt = computed(
    (): string =>
        `Plan next week on ${props.network.name} from my notes, in my voice, and put the posts in my open slots.`,
);
</script>

<template>
    <section
        class="landing-band-dots relative overflow-hidden bg-primary-strong text-white"
        aria-labelledby="network-ai-title"
        data-testid="network-ai"
    >
        <div>
            <div
                class="relative mx-auto grid max-w-7xl gap-12 px-5 py-20 sm:px-8 lg:grid-cols-2 lg:items-center lg:py-28"
            >
                <div>
                    <LandingEyebrow label="Your AI" tone="dark" />
                    <h2
                        id="network-ai-title"
                        class="mt-5 text-[clamp(2.1rem,3.6vw,3.1rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
                    >
                        {{ heading }}
                    </h2>
                    <p class="mt-6 text-lg leading-relaxed text-white/70">
                        Connect Claude, ChatGPT or any AI agent that speaks MCP.
                        It reads your Brand Brain and this network's playbook,
                        writes in your voice and schedules. You approve what
                        goes out.
                    </p>
                    <Link
                        :href="agentsIndex()"
                        class="group mt-8 inline-flex items-center gap-1.5 rounded-sm font-medium text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        data-testid="network-ai-agents"
                    >
                        See every AI agent
                        <IconArrowUpRight
                            class="size-4 transition-transform group-hover:rotate-45"
                            aria-hidden="true"
                        />
                    </Link>
                </div>
                <div
                    class="overflow-hidden rounded-[1.25rem] border border-white/10 bg-white/[0.04]"
                    aria-hidden="true"
                >
                    <p
                        class="flex items-center gap-2 border-b border-white/10 px-4 py-3 font-mono text-xs text-white/50"
                    >
                        <span class="size-1.5 rounded-full bg-primary" />
                        mcp · postsensei · connected
                    </p>
                    <div class="p-5">
                        <p
                            class="flex gap-3 rounded-2xl rounded-br-md bg-white/10 px-4 py-3 leading-relaxed"
                        >
                            <IconMessageCircle
                                class="mt-0.5 size-5 shrink-0 text-white/60"
                            />
                            <span>“{{ prompt }}”</span>
                        </p>
                        <div class="mt-6 flex flex-wrap gap-2.5">
                            <span
                                v-for="agent in LANDING_AGENTS"
                                :key="agent.name"
                                class="flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-medium text-primary-strong"
                            >
                                <component :is="agent.logo" class="size-4" />
                                {{ agent.name }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
/* A faint dot field over the ink band, fading out toward the bottom. */
.landing-band-dots::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: radial-gradient(
        rgb(255 255 255 / 0.12) 1px,
        transparent 1.2px
    );
    background-size: 22px 22px;
    mask-image: linear-gradient(to bottom, black, transparent 85%);
    pointer-events: none;
}
</style>
