<script setup lang="ts">
import { IconCheck } from '@tabler/icons-vue';

/** The text beside a network page's mock: the heading, what it does, and its points. */
defineProps<{
    heading: string;
    body: string;
    points: string[];
}>();
</script>

<template>
    <div>
        <h2
            class="text-[clamp(1.9rem,3.4vw,2.7rem)] leading-[1.04] font-semibold tracking-[-0.035em] text-balance"
        >
            {{ heading }}
        </h2>
        <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
            {{ body }}
        </p>
        <ul class="mt-8 border-t border-border">
            <li
                v-for="point in points"
                :key="point"
                class="flex items-start gap-3 border-b border-border py-3.5 leading-relaxed"
            >
                <IconCheck
                    class="mt-1 size-4 shrink-0 text-primary-text"
                    aria-hidden="true"
                />
                {{ point }}
            </li>
        </ul>
    </div>
</template>
