<script setup lang="ts">
import { IconPlus } from '@tabler/icons-vue';
import { computed } from 'vue';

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

const questionTestId = (index: number): string =>
    `landing-faq-question-${index}`;
</script>

<template>
    <section
        id="faq"
        class="mx-auto grid max-w-6xl scroll-mt-16 gap-10 px-6 pb-24 lg:grid-cols-[1fr_1.6fr]"
        aria-labelledby="landing-faq-title"
    >
        <h2
            id="landing-faq-title"
            class="text-[clamp(2rem,4vw,3rem)] leading-[1] font-bold tracking-[-0.04em]"
        >
            Questions, answered.
        </h2>

        <div class="border-t border-foreground">
            <details
                v-for="(entry, index) in shownEntries"
                :key="entry.question"
                class="group border-b border-border"
                :data-testid="entryTestId(index)"
            >
                <summary
                    :data-testid="questionTestId(index)"
                    class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring [&::-webkit-details-marker]:hidden"
                >
                    {{ entry.question }}
                    <IconPlus
                        class="size-5 shrink-0 text-muted-foreground transition-transform group-open:rotate-45"
                        aria-hidden="true"
                    />
                </summary>
                <p
                    class="max-w-[42rem] pb-6 leading-relaxed text-muted-foreground"
                >
                    {{ entry.answer }}
                </p>
            </details>
        </div>
    </section>
</template>
