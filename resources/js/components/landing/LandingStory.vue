<script setup lang="ts">
import { IconCheck } from '@tabler/icons-vue';
import { useElementBounding, useMediaQuery, useWindowSize } from '@vueuse/core';
import {
    type Component,
    computed,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
} from 'vue';

import LandingAccordion from '@/components/landing/LandingAccordion.vue';
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import LandingBrandBrainMock from '@/components/landing/mocks/LandingBrandBrainMock.vue';
import LandingCalendarMock from '@/components/landing/mocks/LandingCalendarMock.vue';
import LandingCarouselMock from '@/components/landing/mocks/LandingCarouselMock.vue';
import LandingComposerMock from '@/components/landing/mocks/LandingComposerMock.vue';
import LandingInsightsMock from '@/components/landing/mocks/LandingInsightsMock.vue';
import LandingRemixMock from '@/components/landing/mocks/LandingRemixMock.vue';
import { clamp, filled } from '@/lib/helpers';
import {
    type AccordionItem,
    BRAND_BRAIN_ITEMS,
    CALENDAR_ITEMS,
    CAROUSEL_POINTS,
    COMPOSER_ITEMS,
    INSIGHTS_POINTS,
    REMIX_ITEMS,
} from '@/lib/landing';

/**
 * How PostSensei works, told as one scroll: the steps on the left along a rail, and a stage
 * on the right that stays in place and shows the step being read, its mock drifting as the page
 * moves. Picking a point inside a step makes that step the one on stage. On a phone each step
 * shows its own mock under its text, without the stage.
 */
type PointsKey = 'brandBrain' | 'composer' | 'remix' | 'calendar';

interface StoryStep {
    key: string;
    anchor?: string;
    label: string;
    title: string;
    body: string;
    tint: string;
    mock: Component;
    items?: AccordionItem[];
    pointsKey?: PointsKey;
    testId?: string;
    points?: string[];
}

const STEPS: StoryStep[] = [
    {
        key: 'brand-brain',
        anchor: 'brand-brain',
        label: 'Brand Brain',
        title: "It writes from what's true about you",
        body: 'Your Brand Brain holds who you are and how you sound. Every draft starts there, in the app or in your AI, so nothing reads generic and nothing is made up.',
        tint: 'bg-landing-lime',
        mock: LandingBrandBrainMock,
        items: BRAND_BRAIN_ITEMS,
        pointsKey: 'brandBrain',
        testId: 'landing-brand-brain-point',
    },
    {
        key: 'create',
        anchor: 'create',
        label: 'Create',
        title: 'Write it once. Shape it for every network',
        body: "Write the idea once, then give each network its own version, yourself or with your AI. Every version is checked against that network's limits before it goes out.",
        tint: 'bg-landing-sky',
        mock: LandingComposerMock,
        items: COMPOSER_ITEMS,
        pointsKey: 'composer',
        testId: 'landing-composer-point',
    },
    {
        key: 'remix',
        label: 'Remix',
        title: 'Turn what inspires you into your own posts',
        body: 'Save the posts you wish you had written, then remix them with your own take and your own stories. Same spark, your voice.',
        tint: 'bg-landing-sand',
        mock: LandingRemixMock,
        items: REMIX_ITEMS,
        pointsKey: 'remix',
        testId: 'landing-remix-point',
    },
    {
        key: 'carousels',
        label: 'Carousels',
        title: 'Carousels from a thread, in seconds',
        body: 'Your best thread already has the slides in it. PostSensei lays them out in your colors, ready to post.',
        tint: 'bg-landing-sage',
        mock: LandingCarouselMock,
        points: CAROUSEL_POINTS,
    },
    {
        key: 'publish',
        anchor: 'publish',
        label: 'Publish',
        title: 'Plan it all in one calendar',
        body: 'See every post on every network in one place, drag them where they belong, or let your AI fill the open slots for you.',
        tint: 'bg-landing-clay',
        mock: LandingCalendarMock,
        items: CALENDAR_ITEMS,
        pointsKey: 'calendar',
        testId: 'landing-calendar-point',
    },
    {
        key: 'insights',
        label: 'Insights',
        title: 'Know what works, and do more of it',
        body: "Every network's numbers in one report, so the next week is planned from what actually landed.",
        tint: 'bg-landing-lime',
        mock: LandingInsightsMock,
        points: INSIGHTS_POINTS,
    },
];

const openPoints = reactive<Record<PointsKey, number>>({
    brandBrain: 0,
    composer: 0,
    remix: 0,
    calendar: 0,
});

const isDesktop = useMediaQuery('(min-width: 1024px)');

const section = ref<HTMLElement | null>(null);
const stepElements = ref<HTMLElement[]>([]);
const activeIndex = ref(0);

const activeStep = computed((): StoryStep => STEPS[activeIndex.value]);

const activate = (index: number): void => {
    activeIndex.value = index;
};

let observer: IntersectionObserver | null = null;

/** The step crossing the middle of the screen is the one on stage. */
const watchSteps = (): void => {
    observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                const index = stepElements.value.indexOf(
                    entry.target as HTMLElement,
                );

                if (index >= 0) {
                    activate(index);
                }
            });
        },
        { rootMargin: '-45% 0px -45% 0px' },
    );

    stepElements.value.forEach((element) => observer?.observe(element));
};

onMounted(watchSteps);

onBeforeUnmount(() => {
    observer?.disconnect();
});

const { top, height } = useElementBounding(section);
const { height: viewportHeight } = useWindowSize();

/** How far the reader is through the whole story, from 0 to 1. */
const storyProgress = computed((): number => {
    if (height.value === 0) {
        return 0;
    }

    return clamp((viewportHeight.value / 2 - top.value) / height.value, 0, 1);
});

/** How far the reader is through the step on stage, from 0 to 1. */
const stepProgress = computed((): number =>
    clamp(storyProgress.value * STEPS.length - activeIndex.value, 0, 1),
);

const railStyle = computed(
    (): Record<string, string> => ({
        height: `${storyProgress.value * 100}%`,
    }),
);

/** The mock drifts up as its step is read, and the floating label the other way. */
const mockStyle = computed(
    (): Record<string, string> => ({
        transform: `translateY(${(0.5 - stepProgress.value) * 36}px)`,
    }),
);

const chipStyle = computed(
    (): Record<string, string> => ({
        transform: `translateY(${(stepProgress.value - 0.5) * 60}px) rotate(-4deg)`,
    }),
);

const padded = (value: number): string => String(value).padStart(2, '0');

const stepNumber = (index: number): string => padded(index + 1);

const stageCounter = computed(
    (): string => `${stepNumber(activeIndex.value)} / ${padded(STEPS.length)}`,
);

const isActive = (index: number): boolean => index === activeIndex.value;

const stepClass = (index: number): string => {
    if (!isDesktop.value) {
        return '';
    }

    if (isActive(index)) {
        return 'opacity-100';
    }

    return 'opacity-35';
};

const markerClass = (index: number): string => {
    if (index <= activeIndex.value) {
        return 'border-primary-strong bg-primary-strong text-primary';
    }

    return 'border-border-strong bg-background text-muted-foreground';
};

const segmentClass = (index: number): string => {
    if (index <= activeIndex.value) {
        return 'bg-primary-strong';
    }

    return 'bg-primary-strong/15';
};

const hasItems = (step: StoryStep): boolean => filled(step.items);

const mockProps = (step: StoryStep): Record<string, number> => {
    if (step.pointsKey === undefined) {
        return {};
    }

    return { active: openPoints[step.pointsKey] };
};

const stepItems = (step: StoryStep): AccordionItem[] => {
    if (step.items === undefined) {
        return [];
    }

    return step.items;
};

const stepTestId = (step: StoryStep): string => {
    if (step.testId === undefined) {
        return step.key;
    }

    return step.testId;
};

/** Only a step with points has a key; the fallback is never read. */
const pointsKeyOf = (step: StoryStep): PointsKey => {
    if (step.pointsKey === undefined) {
        return 'brandBrain';
    }

    return step.pointsKey;
};

const storyStepTestId = (step: StoryStep): string =>
    `landing-story-step-${step.key}`;

/** Keeps each step's element, so the observer can tell which one is on screen. */
const stepRef =
    (index: number) =>
    (element: unknown): void => {
        if (element instanceof HTMLElement) {
            stepElements.value[index] = element;
        }
    };
</script>

<template>
    <section
        ref="section"
        class="relative border-b border-border"
        aria-labelledby="landing-story-title"
        data-testid="landing-story"
    >
        <div class="mx-auto max-w-7xl px-5 pt-24 sm:px-8 lg:pt-32">
            <LandingEyebrow number="01" label="How it works" />
            <h2
                id="landing-story-title"
                class="mt-5 max-w-3xl text-[clamp(2.2rem,4.6vw,3.8rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
            >
                From what you know to a post on every network.
            </h2>
        </div>

        <div
            class="mx-auto grid max-w-7xl gap-12 px-5 pb-24 sm:px-8 lg:grid-cols-[0.95fr_1.1fr] lg:gap-16 lg:pb-32"
        >
            <div class="relative">
                <span
                    class="absolute top-0 bottom-0 left-[15px] hidden w-px bg-border lg:block"
                    aria-hidden="true"
                >
                    <span
                        class="block w-full bg-primary-strong"
                        :style="railStyle"
                    />
                </span>

                <article
                    v-for="(step, index) in STEPS"
                    :id="step.anchor"
                    :key="step.key"
                    :ref="stepRef(index)"
                    class="relative scroll-mt-24 py-10 transition-opacity duration-500 lg:flex lg:min-h-[80vh] lg:flex-col lg:justify-center lg:py-0 lg:pl-14"
                    :class="stepClass(index)"
                    :data-testid="storyStepTestId(step)"
                    @focusin="activate(index)"
                    @click="activate(index)"
                >
                    <span
                        class="absolute top-10 left-0 hidden size-8 items-center justify-center rounded-full border font-mono text-xs font-semibold transition-colors duration-300 lg:top-1/2 lg:flex lg:-translate-y-1/2"
                        :class="markerClass(index)"
                        aria-hidden="true"
                    >
                        {{ stepNumber(index) }}
                    </span>

                    <LandingEyebrow
                        :number="stepNumber(index)"
                        :label="step.label"
                    />
                    <h3
                        class="mt-4 text-[clamp(1.8rem,3vw,2.5rem)] leading-[1.05] font-semibold tracking-[-0.03em]"
                    >
                        {{ step.title }}
                    </h3>
                    <p
                        class="mt-4 text-lg leading-relaxed text-muted-foreground"
                    >
                        {{ step.body }}
                    </p>

                    <LandingAccordion
                        v-if="hasItems(step)"
                        v-model:active="openPoints[pointsKeyOf(step)]"
                        :items="stepItems(step)"
                        :test-id="stepTestId(step)"
                    />
                    <ul v-else class="mt-8 space-y-3.5">
                        <li
                            v-for="point in step.points"
                            :key="point"
                            class="flex items-center gap-3 text-lg"
                        >
                            <span
                                class="flex size-6 shrink-0 items-center justify-center rounded-md bg-primary text-primary-strong"
                            >
                                <IconCheck class="size-3.5" />
                            </span>
                            {{ point }}
                        </li>
                    </ul>

                    <div
                        v-if="!isDesktop"
                        class="relative mt-8 flex min-h-[24rem] items-center justify-center overflow-hidden rounded-[1.5rem] border border-border p-5 sm:min-h-[28rem] sm:p-8"
                        :class="step.tint"
                    >
                        <component :is="step.mock" v-bind="mockProps(step)" />
                    </div>
                </article>
            </div>

            <div v-if="isDesktop" class="relative">
                <div
                    class="sticky top-24 flex h-[calc(100vh-8rem)] max-h-[46rem] flex-col overflow-hidden rounded-[1.75rem] border border-border transition-colors duration-700"
                    :class="activeStep.tint"
                    data-testid="landing-story-stage"
                >
                    <div
                        class="flex items-center gap-4 border-b border-primary-strong/10 px-6 py-4"
                    >
                        <span class="font-mono text-xs font-semibold">{{
                            stageCounter
                        }}</span>
                        <span class="flex flex-1 gap-1.5" aria-hidden="true">
                            <span
                                v-for="(step, index) in STEPS"
                                :key="step.key"
                                class="h-1 flex-1 rounded-full transition-colors duration-500"
                                :class="segmentClass(index)"
                            />
                        </span>
                        <span class="text-sm font-semibold">{{
                            activeStep.label
                        }}</span>
                    </div>

                    <div
                        class="landing-stage-dots relative flex flex-1 items-center justify-center overflow-hidden p-8 xl:p-12"
                    >
                        <span
                            class="absolute top-8 right-8 z-10 rounded-full border border-primary-strong/10 bg-card px-3 py-1.5 text-xs font-semibold shadow-md"
                            :style="chipStyle"
                            aria-hidden="true"
                        >
                            {{ activeStep.label }}
                        </span>
                        <div class="w-full" :style="mockStyle">
                            <Transition name="landing-stage" mode="out-in">
                                <component
                                    :is="activeStep.mock"
                                    :key="activeStep.key"
                                    v-bind="mockProps(activeStep)"
                                />
                            </Transition>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.landing-stage-dots {
    background-image: radial-gradient(
        rgb(22 22 22 / 0.09) 1px,
        transparent 1.2px
    );
    background-size: 20px 20px;
}

@media (prefers-reduced-motion: no-preference) {
    .landing-stage-enter-active,
    .landing-stage-leave-active {
        transition:
            opacity 320ms ease,
            transform 420ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .landing-stage-enter-from {
        opacity: 0;
        transform: translateY(32px) scale(0.96);
    }

    .landing-stage-leave-to {
        opacity: 0;
        transform: translateY(-24px) scale(0.98);
    }
}
</style>
