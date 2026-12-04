<script setup lang="ts">
import { IconTrendingUp } from '@tabler/icons-vue';
import { useIntersectionObserver } from '@vueuse/core';
import { computed, ref } from 'vue';

import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { INSIGHT_SERIES, INSIGHT_STATS } from '@/lib/landing';
import { Platform } from '@/types/platform';

/** Insights as a card: the period's numbers, a growth line that draws itself, the top post. */
const WIDTH = 320;
const HEIGHT = 110;

const root = ref<HTMLElement | null>(null);
const drawn = ref(false);

useIntersectionObserver(
    root,
    ([entry]) => {
        if (entry?.isIntersecting) {
            drawn.value = true;
        }
    },
    { threshold: 0.4 },
);

const points = computed((): string[] => {
    const step = WIDTH / (INSIGHT_SERIES.length - 1);

    return INSIGHT_SERIES.map((value, index) => {
        const x = Math.round(index * step);
        const y = Math.round(HEIGHT - (value / 100) * HEIGHT);

        return `${x},${y}`;
    });
});

const linePath = computed((): string => `M${points.value.join(' L')}`);

const areaPath = computed(
    (): string => `${linePath.value} L${WIDTH},${HEIGHT} L0,${HEIGHT} Z`,
);

const viewBox = `0 0 ${WIDTH} ${HEIGHT}`;

const lineClass = computed((): string => {
    if (drawn.value) {
        return 'landing-draw';
    }

    return 'opacity-0';
});
</script>

<template>
    <div
        ref="root"
        class="w-full max-w-lg rounded-2xl border border-border bg-background p-4 shadow-[0_30px_60px_-30px_rgb(22_22_22/0.3)] sm:p-5"
        aria-hidden="true"
    >
        <div class="flex items-center gap-2.5">
            <span
                class="flex size-8 items-center justify-center rounded-lg border border-border bg-card"
            >
                <IconTrendingUp class="size-4" />
            </span>
            <p class="font-bold">Insights</p>
            <span
                class="ml-auto rounded-lg border border-border bg-card px-2.5 py-1 text-xs"
                >Last 30 days</span
            >
        </div>

        <div class="mt-4 grid grid-cols-3 gap-2">
            <div
                v-for="stat in INSIGHT_STATS"
                :key="stat.label"
                class="rounded-xl border border-border bg-card p-3"
            >
                <p class="text-[0.68rem] text-muted-foreground">
                    {{ stat.label }}
                </p>
                <p class="mt-1 text-xl font-bold tracking-tight">
                    {{ stat.value }}
                </p>
                <p
                    class="mt-0.5 flex items-center gap-0.5 text-[0.68rem] font-semibold text-success-text"
                >
                    <IconTrendingUp class="size-3" />
                    {{ stat.change }}
                </p>
            </div>
        </div>

        <div class="mt-3 rounded-xl border border-border bg-card p-3">
            <svg
                :viewBox="viewBox"
                class="h-28 w-full overflow-visible"
                preserveAspectRatio="none"
            >
                <path :d="areaPath" class="fill-landing-lime" />
                <path
                    :d="linePath"
                    class="fill-none stroke-primary-text"
                    :class="lineClass"
                    stroke-width="2.5"
                    stroke-linejoin="round"
                    stroke-linecap="round"
                    vector-effect="non-scaling-stroke"
                    pathLength="1"
                />
            </svg>
        </div>

        <div
            class="mt-3 flex items-center gap-3 rounded-xl border border-border bg-card p-3"
        >
            <PlatformBrandIcon
                :platform="Platform.LinkedIn"
                colored
                class="size-5 shrink-0"
            />
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-semibold">
                    How we doubled revenue without growth hacks
                </p>
                <p class="text-[0.68rem] text-muted-foreground">
                    Top post this period
                </p>
            </div>
            <p class="text-sm font-bold">41.2K</p>
        </div>
    </div>
</template>

<style scoped>
.landing-draw {
    stroke-dasharray: 1;
    stroke-dashoffset: 0;
}

@media (prefers-reduced-motion: no-preference) {
    .landing-draw {
        animation: landing-draw 1600ms cubic-bezier(0.4, 0, 0.2, 1) both;
    }
}

@keyframes landing-draw {
    from {
        stroke-dashoffset: 1;
    }

    to {
        stroke-dashoffset: 0;
    }
}
</style>
