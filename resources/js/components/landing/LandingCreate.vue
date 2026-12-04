<script setup lang="ts">
import { IconCheck } from '@tabler/icons-vue';
import { ref } from 'vue';

import LandingAccordion from '@/components/landing/LandingAccordion.vue';
import LandingFeature from '@/components/landing/LandingFeature.vue';
import LandingCarouselMock from '@/components/landing/mocks/LandingCarouselMock.vue';
import LandingComposerMock from '@/components/landing/mocks/LandingComposerMock.vue';
import LandingRemixMock from '@/components/landing/mocks/LandingRemixMock.vue';
import { CAROUSEL_POINTS, COMPOSER_ITEMS, REMIX_ITEMS } from '@/lib/landing';

/** Create: one idea for every network, remixes of saved posts, and carousels. */
const composerActive = ref(0);
const remixActive = ref(0);
</script>

<template>
    <section
        id="create"
        class="scroll-mt-24"
        aria-labelledby="landing-create-title"
    >
        <LandingFeature tint="bg-landing-sky" reverse>
            <template #visual>
                <LandingComposerMock :active="composerActive" />
            </template>

            <h2
                id="landing-create-title"
                class="text-[clamp(2.1rem,3.9vw,3.1rem)] leading-[1] font-bold tracking-[-0.04em]"
            >
                Write it once. Shape it for every network
            </h2>
            <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
                Write the idea once, then give each network its own version,
                yourself or with your AI. Every version is checked against that
                network's limits before it goes out.
            </p>
            <LandingAccordion
                v-model:active="composerActive"
                :items="COMPOSER_ITEMS"
                test-id="landing-composer-point"
            />
        </LandingFeature>

        <LandingFeature tint="bg-landing-sand">
            <template #visual>
                <LandingRemixMock :active="remixActive" />
            </template>

            <h2
                class="text-[clamp(2.1rem,3.9vw,3.1rem)] leading-[1] font-bold tracking-[-0.04em]"
            >
                Turn what inspires you into your own posts
            </h2>
            <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
                Save the posts you wish you had written, then remix them with
                your own take and your own stories. Same spark, your voice.
            </p>
            <LandingAccordion
                v-model:active="remixActive"
                :items="REMIX_ITEMS"
                test-id="landing-remix-point"
            />
        </LandingFeature>

        <LandingFeature tint="bg-landing-sage" reverse>
            <template #visual>
                <LandingCarouselMock />
            </template>

            <h2
                class="text-[clamp(2.1rem,3.9vw,3.1rem)] leading-[1] font-bold tracking-[-0.04em]"
            >
                Carousels from a thread, in seconds
            </h2>
            <p class="mt-5 text-lg leading-relaxed text-muted-foreground">
                Your best thread already has the slides in it. PostSensei lays
                them out in your colors, ready to post.
            </p>
            <ul class="mt-8 space-y-4">
                <li
                    v-for="point in CAROUSEL_POINTS"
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
