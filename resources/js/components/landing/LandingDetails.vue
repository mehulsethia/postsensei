<script setup lang="ts">
import {
    IconClockHour4,
    IconInbox,
    IconKey,
    IconLayoutGrid,
    IconListNumbers,
    IconMessageCircle,
    IconPhoto,
    IconShieldCheck,
    IconTimeline,
} from '@tabler/icons-vue';
import {
    useIntersectionObserver,
    useIntervalFn,
    usePreferredReducedMotion,
} from '@vueuse/core';
import { type Component, ref } from 'vue';

import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import { filled } from '@/lib/helpers';

/**
 * The details that make PostSensei work every day, in a grid of hairline cells. Three wide
 * cells carry a small live picture: a poll filling in, a post taking the next free queue time,
 * and the AI providers a workspace can bring its own key for. Every cell is something the app
 * does today.
 */
type DetailVisual = 'poll' | 'queue' | 'keys';

interface Detail {
    title: string;
    body: string;
    icon: Component;
    visual?: DetailVisual;
}

const DETAILS: Detail[] = [
    {
        title: 'Threads and polls',
        body: 'Write a thread or a poll where the network takes one, and see how the votes went.',
        icon: IconTimeline,
        visual: 'poll',
    },
    {
        title: 'A comment under your post',
        body: 'Add a comment on LinkedIn that goes out right after your post.',
        icon: IconMessageCircle,
    },
    {
        title: 'Approvals',
        body: 'Posts from members who need approval wait until someone approves them.',
        icon: IconShieldCheck,
    },
    {
        title: 'One inbox',
        body: 'Reply to comments from your networks without leaving PostSensei.',
        icon: IconInbox,
    },
    {
        title: 'Posting times and a queue',
        body: 'Set when each channel posts. Add to queue takes the next free time.',
        icon: IconListNumbers,
        visual: 'queue',
    },
    {
        title: 'Media library',
        body: 'Keep your images and videos in one place and use them in any post.',
        icon: IconPhoto,
    },
    {
        title: 'A workspace per brand',
        body: "Keep each brand's channels, posts and members apart.",
        icon: IconLayoutGrid,
    },
    {
        title: 'Every channel on its own clock',
        body: 'Each channel posts in its own time zone, wherever you are.',
        icon: IconClockHour4,
    },
    {
        title: 'Your own AI key',
        body: 'The writing tools in the app run on your own key, so you choose the model and see the bill.',
        icon: IconKey,
        visual: 'keys',
    },
];

const POLL_CHOICES: { label: string; share: number }[] = [
    { label: 'Ship on Fridays', share: 54 },
    { label: 'Post less, say more', share: 31 },
    { label: 'Answer every email', share: 15 },
];

const QUEUE_SLOTS: string[] = ['Mon 9 AM', 'Tue 12 PM', 'Wed 9 AM', 'Thu 3 PM'];

const AI_PROVIDERS: string[] = [
    'OpenAI',
    'Anthropic',
    'Google Gemini',
    'OpenRouter',
];

const root = ref<HTMLElement | null>(null);
const seen = ref(false);
const nextSlot = ref(1);
const motion = usePreferredReducedMotion();

useIntersectionObserver(
    root,
    ([entry]) => {
        if (entry?.isIntersecting) {
            seen.value = true;
        }
    },
    { threshold: 0.2 },
);

const moveQueue = (): void => {
    if (motion.value === 'reduce') {
        return;
    }

    if (!seen.value) {
        return;
    }

    nextSlot.value = (nextSlot.value % (QUEUE_SLOTS.length - 1)) + 1;
};

useIntervalFn(moveQueue, 1800);

const isWide = (detail: Detail): boolean => filled(detail.visual);

const cellClass = (detail: Detail): string => {
    if (isWide(detail)) {
        return 'sm:col-span-2';
    }

    return '';
};

const showsVisual = (detail: Detail, visual: DetailVisual): boolean =>
    detail.visual === visual;

const barStyle = (share: number): Record<string, string> => {
    if (!seen.value) {
        return { width: '0%' };
    }

    return { width: `${share}%` };
};

/** Each bar fills a little after the one above it. */
const pollBarStyle = (
    share: number,
    index: number,
): Record<string, string> => ({
    ...barStyle(share),
    transitionDelay: `${index * 150}ms`,
});

const shareLabel = (share: number): string => `${share}%`;

const slotClass = (index: number): string => {
    if (index === 0) {
        return 'border-border bg-muted text-muted-foreground line-through decoration-muted-foreground/40';
    }

    if (index === nextSlot.value) {
        return 'border-primary-strong bg-primary text-primary-strong shadow-[0_8px_20px_-10px_rgb(22_22_22/0.5)] -translate-y-1';
    }

    return 'border-dashed border-border-strong bg-card text-muted-foreground';
};

const slotNote = (index: number): string => {
    if (index === 0) {
        return 'Taken';
    }

    if (index === nextSlot.value) {
        return 'Your post';
    }

    return 'Free';
};
</script>

<template>
    <section
        ref="root"
        class="border-b border-border"
        aria-labelledby="landing-details-title"
        data-testid="landing-details"
    >
        <div
            class="mx-auto flex max-w-7xl flex-wrap items-end justify-between gap-6 px-5 pt-24 pb-12 sm:px-8 lg:pt-28"
        >
            <div>
                <LandingEyebrow number="02" label="The details" />
                <h2
                    id="landing-details-title"
                    class="mt-5 max-w-2xl text-[clamp(2.2rem,4.6vw,3.8rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
                >
                    The small things you'd miss every day.
                </h2>
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-5 pb-24 sm:px-8 lg:pb-28">
            <ul
                class="grid overflow-hidden rounded-[1.5rem] border-t border-l border-border sm:grid-cols-2 lg:grid-cols-4"
            >
                <li
                    v-for="detail in DETAILS"
                    :key="detail.title"
                    class="group relative flex min-h-56 flex-col border-r border-b border-border bg-background p-6 transition-colors duration-300 hover:bg-card lg:p-7"
                    :class="cellClass(detail)"
                >
                    <span
                        class="flex size-10 items-center justify-center rounded-xl border border-border bg-card transition-colors duration-300 group-hover:border-primary group-hover:bg-primary"
                    >
                        <component
                            :is="detail.icon"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </span>

                    <div
                        v-if="showsVisual(detail, 'poll')"
                        class="mt-6 space-y-2"
                        aria-hidden="true"
                    >
                        <div
                            v-for="(choice, index) in POLL_CHOICES"
                            :key="choice.label"
                            class="relative overflow-hidden rounded-lg border border-border bg-card px-3 py-2 text-sm"
                        >
                            <span
                                class="absolute inset-y-0 left-0 bg-landing-lime transition-[width] duration-1000 ease-out"
                                :style="pollBarStyle(choice.share, index)"
                            />
                            <span
                                class="relative flex justify-between gap-3 font-medium"
                            >
                                {{ choice.label }}
                                <span class="text-muted-foreground">{{
                                    shareLabel(choice.share)
                                }}</span>
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="showsVisual(detail, 'queue')"
                        class="mt-6 grid grid-cols-2 gap-2 sm:grid-cols-4"
                        aria-hidden="true"
                    >
                        <span
                            v-for="(slot, index) in QUEUE_SLOTS"
                            :key="slot"
                            class="flex flex-col gap-0.5 rounded-lg border px-3 py-2 text-xs transition-all duration-500"
                            :class="slotClass(index)"
                        >
                            <span class="font-semibold">{{ slot }}</span>
                            <span>{{ slotNote(index) }}</span>
                        </span>
                    </div>

                    <div
                        v-if="showsVisual(detail, 'keys')"
                        class="mt-6 flex flex-wrap gap-2"
                        aria-hidden="true"
                    >
                        <span
                            v-for="provider in AI_PROVIDERS"
                            :key="provider"
                            class="rounded-full border border-border bg-card px-3 py-1.5 text-xs font-medium"
                        >
                            {{ provider }}
                        </span>
                        <span
                            class="rounded-full bg-primary-strong px-3 py-1.5 font-mono text-xs text-primary"
                            >•••• 4f2a</span
                        >
                    </div>

                    <h3
                        class="mt-auto pt-8 text-lg font-semibold tracking-tight"
                    >
                        {{ detail.title }}
                    </h3>
                    <p class="mt-1.5 leading-relaxed text-muted-foreground">
                        {{ detail.body }}
                    </p>
                </li>
            </ul>
        </div>
    </section>
</template>
