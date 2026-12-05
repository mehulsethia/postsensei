<script setup lang="ts">
import { IconMessageCircle } from '@tabler/icons-vue';

import type { AgentPromptSection, MarketingAgent } from '@/lib/agents';

/** The text beside an agent page's mock: the heading, what you would ask, and what happens. */
const props = defineProps<{
    agent: MarketingAgent;
    section: AgentPromptSection;
}>();

const heading = (): string => props.section.heading(props.agent.name);

const body = (): string => props.section.body(props.agent.name);
</script>

<template>
    <div>
        <h2
            class="text-[clamp(1.9rem,3.6vw,2.8rem)] leading-[1.02] font-bold tracking-[-0.04em] text-balance"
        >
            {{ heading() }}
        </h2>
        <p
            class="mt-6 flex gap-3 rounded-2xl rounded-bl-md bg-muted px-4 py-3 text-[0.95rem] leading-relaxed"
        >
            <IconMessageCircle
                class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <span>“{{ section.prompt }}”</span>
        </p>
        <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
            {{ body() }}
        </p>
    </div>
</template>
