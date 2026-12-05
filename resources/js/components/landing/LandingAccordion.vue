<script setup lang="ts">
import { IconChevronDown } from '@tabler/icons-vue';
import {
    useIntersectionObserver,
    useIntervalFn,
    usePreferredReducedMotion,
} from '@vueuse/core';
import { computed, ref } from 'vue';

import { useComingSoon } from '@/composables/useComingSoon';
import { accordionBody, type AccordionItem } from '@/lib/landing';

/**
 * A feature's points, one open at a time. While on screen it moves to the next point on its
 * own, with a bar filling above the open one; hovering pauses it, and picking a point takes over.
 * The open index is a model, so the section's mock can follow it.
 */
const props = withDefaults(
    defineProps<{
        items: AccordionItem[];
        testId: string;
        durationMs?: number;
    }>(),
    { durationMs: 7000 },
);

const active = defineModel<number>('active', { required: true });

const comingSoon = useComingSoon();

const shownItems = computed((): AccordionItem[] =>
    props.items.map((item) => ({
        ...item,
        body: accordionBody(item, comingSoon),
    })),
);

const TICK_MS = 100;

const root = ref<HTMLElement | null>(null);
const elapsed = ref(0);
const paused = ref(false);
const inView = ref(false);
const motion = usePreferredReducedMotion();

useIntersectionObserver(
    root,
    ([entry]) => {
        inView.value = Boolean(entry?.isIntersecting);
    },
    { threshold: 0.3 },
);

const advances = (): boolean => {
    if (motion.value === 'reduce') {
        return false;
    }

    if (paused.value) {
        return false;
    }

    return inView.value;
};

useIntervalFn(() => {
    if (!advances()) {
        return;
    }

    elapsed.value += TICK_MS;

    if (elapsed.value < props.durationMs) {
        return;
    }

    elapsed.value = 0;
    active.value = (active.value + 1) % props.items.length;
}, TICK_MS);

const isOpen = (index: number): boolean => index === active.value;

const progressStyle = (index: number): Record<string, string> => {
    if (!isOpen(index)) {
        return { width: '0%' };
    }

    return { width: `${(elapsed.value / props.durationMs) * 100}%` };
};

const titleClass = (index: number): string => {
    if (isOpen(index)) {
        return 'text-foreground';
    }

    return 'text-muted-foreground hover:text-foreground';
};

const chevronClass = (index: number): string => {
    if (isOpen(index)) {
        return 'rotate-180 bg-primary text-primary-strong';
    }

    return 'bg-muted text-muted-foreground';
};

const panelClass = (index: number): string => {
    if (isOpen(index)) {
        return 'grid-rows-[1fr] opacity-100';
    }

    return 'grid-rows-[0fr] opacity-0';
};

const itemTestId = (index: number): string => `${props.testId}-${index}`;

const toggleTestId = (index: number): string =>
    `${props.testId}-${index}-toggle`;

const select = (index: number): void => {
    active.value = index;
    elapsed.value = 0;
};

const pause = (): void => {
    paused.value = true;
};

const resume = (): void => {
    paused.value = false;
};
</script>

<template>
    <div
        ref="root"
        class="mt-10"
        @mouseenter="pause"
        @mouseleave="resume"
        @focusin="pause"
        @focusout="resume"
    >
        <div
            v-for="(item, index) in shownItems"
            :key="item.title"
            class="relative border-b border-border"
            :data-testid="itemTestId(index)"
        >
            <span class="absolute inset-x-0 top-0 h-0.5 bg-border/60">
                <span
                    class="block h-full bg-primary-strong transition-[width] duration-100 ease-linear"
                    :style="progressStyle(index)"
                />
            </span>
            <button
                type="button"
                class="flex w-full items-center justify-between gap-6 py-5 text-left text-xl font-semibold tracking-tight transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                :class="titleClass(index)"
                :aria-expanded="isOpen(index)"
                :data-testid="toggleTestId(index)"
                @click="select(index)"
            >
                {{ item.title }}
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full transition-[transform,background-color]"
                    :class="chevronClass(index)"
                >
                    <IconChevronDown class="size-4" />
                </span>
            </button>
            <div
                class="grid transition-[grid-template-rows,opacity] duration-300"
                :class="panelClass(index)"
            >
                <p
                    class="overflow-hidden pr-12 leading-relaxed text-muted-foreground"
                >
                    <span class="block pb-5">{{ item.body }}</span>
                </p>
            </div>
        </div>
    </div>
</template>
