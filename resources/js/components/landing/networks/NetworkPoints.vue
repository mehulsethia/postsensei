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
            class="text-[clamp(1.9rem,3.6vw,2.8rem)] leading-[1.02] font-bold tracking-[-0.04em] text-balance"
        >
            {{ heading }}
        </h2>
        <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
            {{ body }}
        </p>
        <ul class="mt-6 space-y-3">
            <li
                v-for="point in points"
                :key="point"
                class="flex gap-3 leading-relaxed"
            >
                <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-primary text-primary-strong"
                >
                    <IconCheck class="size-3.5" aria-hidden="true" />
                </span>
                {{ point }}
            </li>
        </ul>
    </div>
</template>
