<script setup lang="ts">
import { IconCheck } from '@tabler/icons-vue';
import { ref } from 'vue';

import LandingAccordion from '@/components/landing/LandingAccordion.vue';
import LandingFeature from '@/components/landing/LandingFeature.vue';
import LandingCalendarMock from '@/components/landing/mocks/LandingCalendarMock.vue';
import LandingInsightsMock from '@/components/landing/mocks/LandingInsightsMock.vue';
import { CALENDAR_ITEMS, INSIGHTS_POINTS } from '@/lib/landing';

/** Publish: the calendar, queue, Repurpose and inbox, then what worked. */
const calendarActive = ref(0);
</script>

<template>
    <section
        id="publish"
        class="scroll-mt-24"
        aria-labelledby="landing-publish-title"
    >
        <LandingFeature tint="bg-landing-clay">
            <template #visual>
                <LandingCalendarMock :active="calendarActive" />
            </template>

            <h2
                id="landing-publish-title"
                class="text-[clamp(2.1rem,3.9vw,3.1rem)] leading-[1] font-bold tracking-[-0.04em]"
            >
                Plan it all in one calendar
            </h2>
            <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
                See every post on every network in one place, drag them where
                they belong, or let your AI fill the open slots for you.
            </p>
            <LandingAccordion
                v-model:active="calendarActive"
                :items="CALENDAR_ITEMS"
                test-id="landing-calendar-point"
            />
        </LandingFeature>

        <LandingFeature tint="bg-landing-lime" reverse>
            <template #visual>
                <LandingInsightsMock />
            </template>

            <h2
                class="text-[clamp(2.1rem,3.9vw,3.1rem)] leading-[1] font-bold tracking-[-0.04em]"
            >
                Know what works, and do more of it
            </h2>
            <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
                Every network's numbers in one report, so the next week is
                planned from what actually landed.
            </p>
            <ul class="mt-8 space-y-4">
                <li
                    v-for="point in INSIGHTS_POINTS"
                    :key="point"
                    class="flex items-center gap-3 text-lg"
                >
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-primary-strong"
                    >
                        <IconCheck class="size-4" />
                    </span>
                    {{ point }}
                </li>
            </ul>
        </LandingFeature>
    </section>
</template>
