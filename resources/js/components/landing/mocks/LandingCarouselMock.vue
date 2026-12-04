<script setup lang="ts">
import { IconFileTypePdf } from '@tabler/icons-vue';

import { CAROUSEL_SLIDES } from '@/lib/landing';

/** Create > Carousels: four slides fanned out, as they come out for LinkedIn. */
const SLIDE_POSES: string[] = [
    '-rotate-[10deg] -translate-x-[58%] translate-y-8 sm:-translate-x-[96%]',
    '-rotate-[3deg] -translate-x-[20%] sm:-translate-x-[33%]',
    'rotate-[3deg] translate-x-[20%] sm:translate-x-[33%]',
    'rotate-[10deg] translate-x-[58%] translate-y-8 sm:translate-x-[96%]',
];

const slideClass = (index: number): string[] => {
    const pose = SLIDE_POSES[index] ?? '';

    if (index % 2 === 0) {
        return [pose, 'bg-primary-strong text-primary-strong-foreground'];
    }

    return [pose, 'bg-primary text-primary-strong'];
};

const slideNumber = (index: number): string =>
    `${index + 1}/${CAROUSEL_SLIDES.length}`;
</script>

<template>
    <div
        class="relative flex h-80 w-full max-w-lg items-center justify-center"
        aria-hidden="true"
    >
        <div
            v-for="(slide, index) in CAROUSEL_SLIDES"
            :key="slide.title"
            class="absolute flex aspect-[4/5] w-36 flex-col justify-between rounded-2xl p-3.5 shadow-[0_24px_40px_-20px_rgb(22_22_22/0.45)] transition-transform duration-500 hover:-translate-y-3 sm:w-40"
            :class="slideClass(index)"
        >
            <p
                class="flex items-center gap-1.5 text-[0.62rem] font-medium opacity-80"
            >
                <span
                    class="flex size-5 items-center justify-center rounded-full bg-current/15 text-[0.6rem] font-bold"
                    >Y</span
                >
                @you
            </p>
            <div>
                <p class="text-base leading-tight font-bold tracking-tight">
                    {{ slide.title }}
                </p>
                <p class="mt-1.5 text-xs opacity-80">{{ slide.body }}</p>
            </div>
            <p class="text-right text-[0.62rem] font-semibold opacity-70">
                {{ slideNumber(index) }}
            </p>
        </div>

        <span
            class="absolute bottom-0 flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 text-xs font-medium shadow-md"
        >
            <IconFileTypePdf class="size-4 text-primary-text" />
            carousel.pdf, ready for LinkedIn
        </span>
    </div>
</template>
