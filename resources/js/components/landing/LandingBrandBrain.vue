<script setup lang="ts">
import { ref } from 'vue';

import LandingAccordion from '@/components/landing/LandingAccordion.vue';
import LandingFeature from '@/components/landing/LandingFeature.vue';
import LandingBrandBrainMock from '@/components/landing/mocks/LandingBrandBrainMock.vue';
import { BRAND_BRAIN_ITEMS } from '@/lib/landing';

/** The Brand Brain: what every post is written from. */
const active = ref(0);
</script>

<template>
    <section
        id="brand-brain"
        class="scroll-mt-24"
        aria-labelledby="landing-brand-brain-title"
    >
        <LandingFeature tint="bg-landing-lime">
            <template #visual>
                <LandingBrandBrainMock :active="active" />
            </template>

            <h2
                id="landing-brand-brain-title"
                class="text-[clamp(2.1rem,3.9vw,3.1rem)] leading-[1] font-bold tracking-[-0.04em]"
            >
                It writes from what's true about you
            </h2>
            <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
                Your Brand Brain holds who you are and how you sound. Every
                draft starts there, in the app or in your AI, so nothing reads
                generic and nothing is made up.
            </p>
            <LandingAccordion
                v-model:active="active"
                :items="BRAND_BRAIN_ITEMS"
                test-id="landing-brand-brain-point"
            />
        </LandingFeature>
    </section>
</template>
