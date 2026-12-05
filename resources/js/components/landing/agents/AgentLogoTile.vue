<script setup lang="ts">
import type { MarketingAgent } from '@/lib/agents';

/** An agent's logo on a white tile, as the menu, the cards and the hero show it. */
defineProps<{
    agent: MarketingAgent;
}>();
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center rounded-xl border border-border bg-card shadow-sm"
    >
        <component
            :is="agent.logo"
            class="size-[55%]"
            :class="agent.logoClass"
            aria-hidden="true"
        />
    </span>
</template>
