<script setup lang="ts">
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { useComingSoon } from '@/composables/useComingSoon';
import { AUDIENCES, type Audience } from '@/lib/landing';
import type { PlatformValue } from '@/types/platform';

/** Who PostSensei is for, as four tinted cards with the networks each one lives on. */
const { availableOf } = useComingSoon();

/** The audience's networks PostSensei publishes to today. */
const audiencePlatforms = (audience: Audience): PlatformValue[] =>
    availableOf(audience.platforms);
</script>

<template>
    <section
        class="mx-auto max-w-6xl px-5 pt-20 pb-8 lg:pt-28"
        aria-labelledby="landing-audiences-title"
    >
        <h2
            id="landing-audiences-title"
            class="max-w-3xl text-[clamp(2.2rem,4.6vw,3.8rem)] leading-[1] font-bold tracking-[-0.04em]"
        >
            Whether it's your name on the post or your client's
        </h2>

        <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article
                v-for="audience in AUDIENCES"
                :key="audience.name"
                class="flex min-h-72 flex-col rounded-[1.75rem] p-6 transition-transform duration-300 hover:-translate-y-1"
                :class="audience.tint"
            >
                <div class="flex -space-x-2">
                    <span
                        v-for="platform in audiencePlatforms(audience)"
                        :key="platform"
                        class="flex size-12 items-center justify-center rounded-2xl border-2 border-white bg-card shadow-sm"
                    >
                        <PlatformBrandIcon
                            :platform="platform"
                            colored
                            class="size-6"
                        />
                    </span>
                </div>
                <h3 class="mt-auto pt-10 text-2xl font-bold tracking-tight">
                    {{ audience.name }}
                </h3>
                <p class="mt-2 leading-relaxed text-muted-foreground">
                    {{ audience.description }}
                </p>
            </article>
        </div>
    </section>
</template>
