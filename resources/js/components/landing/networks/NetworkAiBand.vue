<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconArrowRight, IconMessageCircle } from '@tabler/icons-vue';
import { computed } from 'vue';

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
        class="px-3 py-10 sm:px-4"
        aria-labelledby="network-ai-title"
        data-testid="network-ai"
    >
        <div
            class="overflow-hidden rounded-[2rem] bg-primary-strong text-white sm:rounded-[2.5rem]"
        >
            <div
                class="mx-auto grid max-w-6xl gap-12 px-6 py-20 lg:grid-cols-2 lg:items-center lg:py-24"
            >
                <div>
                    <h2
                        id="network-ai-title"
                        class="text-[clamp(2.1rem,4vw,3.2rem)] leading-[1] font-bold tracking-[-0.04em]"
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
                        class="mt-8 inline-flex items-center gap-1.5 font-medium text-primary hover:underline"
                        data-testid="network-ai-agents"
                    >
                        See every AI agent
                        <IconArrowRight class="size-4" />
                    </Link>
                </div>
                <div aria-hidden="true">
                    <p
                        class="flex gap-3 rounded-2xl rounded-br-md bg-white/10 px-4 py-3 leading-relaxed"
                    >
                        <IconMessageCircle
                            class="mt-0.5 size-5 shrink-0 text-white/60"
                        />
                        <span>“{{ prompt }}”</span>
                    </p>
                    <div class="mt-6 flex gap-2.5">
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
    </section>
</template>
