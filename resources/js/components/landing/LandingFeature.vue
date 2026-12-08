<script setup lang="ts">
import { computed, ref } from 'vue';

import { useScrollProgress } from '@/composables/landing/useScrollProgress';

/**
 * One feature of a marketing page: the heading and its points on the left, and on the right a
 * framed stage (a window bar over a tinted dot field) holding a live mock of the app. The stage
 * rises into place and the mock drifts a little slower than the page as it scrolls in. A visitor
 * who prefers reduced motion sees it still.
 */
const props = defineProps<{
    tint: string;
}>();

const root = ref<HTMLElement | null>(null);
const progress = useScrollProgress(root, 0.35);

const frameStyle = computed(
    (): Record<string, string> => ({
        opacity: `${0.4 + progress.value * 0.6}`,
        transform: `translateY(${(1 - progress.value) * 56}px)`,
    }),
);

const visualStyle = computed(
    (): Record<string, string> => ({
        transform: `translateY(${(1 - progress.value) * 28}px)`,
    }),
);

const stageClass = computed((): string => props.tint);
</script>

<template>
    <div
        ref="root"
        class="mx-auto max-w-7xl px-5 sm:px-8 [&:first-child>div]:border-t-0"
    >
        <div
            class="grid gap-10 border-t border-border py-14 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:items-center lg:gap-16 lg:py-20"
        >
            <div class="min-w-0">
                <slot />
            </div>

            <div
                class="min-w-0 overflow-hidden rounded-[1.75rem] border border-border-strong bg-card shadow-[0_30px_70px_-45px_rgb(22_22_22/0.5)] will-change-transform"
                :style="frameStyle"
            >
                <div
                    class="flex items-center gap-1.5 border-b border-border px-4 py-3"
                    aria-hidden="true"
                >
                    <span class="size-2.5 rounded-full bg-border-strong" />
                    <span class="size-2.5 rounded-full bg-border-strong" />
                    <span class="size-2.5 rounded-full bg-primary" />
                </div>
                <div
                    class="landing-feature-stage relative flex min-h-[24rem] items-center justify-center overflow-hidden p-5 sm:min-h-[28rem] sm:p-10"
                    :class="stageClass"
                >
                    <div
                        class="relative flex w-full justify-center"
                        :style="visualStyle"
                    >
                        <slot name="visual" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.landing-feature-stage::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: radial-gradient(
        rgb(22 22 22 / 0.12) 1px,
        transparent 1.2px
    );
    background-size: 18px 18px;
    pointer-events: none;
}
</style>
