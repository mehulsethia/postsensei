<script setup lang="ts">
import { computed, ref } from 'vue';

import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import { useScrollProgress } from '@/composables/landing/useScrollProgress';

/**
 * A demo shown under a marketing page's first screen: it leans back and sits lower until it is
 * scrolled into view, then lies flat, with a lime glow brightening behind it. A visitor who
 * prefers reduced motion sees it flat.
 */
defineProps<{
    label: string;
    note?: string;
}>();

const root = ref<HTMLElement | null>(null);
const progress = useScrollProgress(root, 0.3);

const frameStyle = computed((): Record<string, string> => {
    const remaining = 1 - progress.value;

    return {
        transform: `perspective(1800px) rotateX(${remaining * 22}deg) scale(${0.9 + progress.value * 0.1}) translateY(${remaining * 48}px)`,
    };
});

const glowStyle = computed(
    (): Record<string, string> => ({
        opacity: `${0.35 + progress.value * 0.65}`,
    }),
);
</script>

<template>
    <div ref="root" class="relative mx-auto max-w-6xl px-5 pb-20 sm:px-8">
        <div class="mb-6 flex items-center justify-between gap-4">
            <LandingEyebrow :label="label" />
            <span
                v-if="note"
                class="hidden font-mono text-xs text-muted-foreground sm:block"
                >{{ note }}</span
            >
        </div>
        <div
            class="pointer-events-none absolute inset-x-[10%] top-1/3 h-2/3 rounded-full bg-primary/40 blur-[90px] transition-opacity"
            :style="glowStyle"
            aria-hidden="true"
        />
        <div
            class="relative origin-top will-change-transform"
            :style="frameStyle"
        >
            <slot />
        </div>
    </div>
</template>
