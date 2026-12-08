<script setup lang="ts">
import { IconPlus } from '@tabler/icons-vue';
import { computed } from 'vue';

import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import { useComingSoon } from '@/composables/useComingSoon';
import { FAQ, faqAnswer, type FaqEntry } from '@/lib/landing';

/**
 * Questions people ask before signing up, each one opening in place. An entry with `answerFor`
 * builds its answer from the coming-soon list, so it stays true as each network ships.
 */
const props = withDefaults(
    defineProps<{
        entries?: FaqEntry[];
    }>(),
    { entries: () => FAQ },
);

const comingSoon = useComingSoon();

const shownEntries = computed((): FaqEntry[] =>
    props.entries.map((entry) => ({
        ...entry,
        answer: faqAnswer(entry, comingSoon),
    })),
);

const entryTestId = (index: number): string => `landing-faq-entry-${index}`;

const entryNumber = (index: number): string =>
    String(index + 1).padStart(2, '0');

const questionTestId = (index: number): string =>
    `landing-faq-question-${index}`;
</script>

<template>
    <section
        id="faq"
        class="mx-auto grid max-w-7xl scroll-mt-16 gap-10 px-5 py-24 sm:px-8 lg:grid-cols-[1fr_1.6fr] lg:gap-16 lg:py-32"
        aria-labelledby="landing-faq-title"
    >
        <div class="lg:sticky lg:top-28 lg:self-start">
            <LandingEyebrow label="Questions" />
            <h2
                id="landing-faq-title"
                class="mt-5 text-[clamp(2.2rem,4.2vw,3.4rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
            >
                Questions, answered.
            </h2>
        </div>

        <div class="border-t border-foreground">
            <details
                v-for="(entry, index) in shownEntries"
                :key="entry.question"
                class="group border-b border-border"
                :data-testid="entryTestId(index)"
            >
                <summary
                    :data-testid="questionTestId(index)"
                    class="flex cursor-pointer list-none items-center gap-5 py-6 text-lg font-semibold tracking-tight transition-colors hover:text-primary-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring [&::-webkit-details-marker]:hidden"
                >
                    <span
                        class="w-6 shrink-0 font-mono text-xs font-medium text-muted-foreground"
                        >{{ entryNumber(index) }}</span
                    >
                    <span class="flex-1">{{ entry.question }}</span>
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-full border border-border transition-[transform,background-color,border-color] duration-300 group-open:rotate-45 group-open:border-primary group-open:bg-primary"
                    >
                        <IconPlus class="size-4" aria-hidden="true" />
                    </span>
                </summary>
                <p
                    class="max-w-[42rem] pb-7 pl-11 leading-relaxed text-muted-foreground"
                >
                    {{ entry.answer }}
                </p>
            </details>
        </div>
    </section>
</template>
