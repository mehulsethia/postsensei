<script setup lang="ts">
import LandingEyebrow from '@/components/landing/LandingEyebrow.vue';
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import { useComingSoon } from '@/composables/useComingSoon';
import { AUDIENCES, type Audience } from '@/lib/landing';
import type { PlatformValue } from '@/types/platform';

/** Who PostSensei is for, as a numbered list: each row sweeps in its tint and spreads its networks on hover. */
const { availableOf } = useComingSoon();

/** The audience's networks PostSensei publishes to today. */
const audiencePlatforms = (audience: Audience): PlatformValue[] =>
    availableOf(audience.platforms);

const audienceNumber = (index: number): string =>
    String(index + 1).padStart(2, '0');
</script>

<template>
    <section
        class="border-b border-border"
        aria-labelledby="landing-audiences-title"
    >
        <div class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-28">
            <LandingEyebrow number="03" label="Who it's for" />
            <h2
                id="landing-audiences-title"
                class="mt-5 max-w-3xl text-[clamp(2.2rem,4.6vw,3.8rem)] leading-[1.02] font-semibold tracking-[-0.035em]"
            >
                Whether it's your name on the post or your client's
            </h2>

            <ol class="mt-14 border-t border-foreground">
                <li
                    v-for="(audience, index) in AUDIENCES"
                    :key="audience.name"
                    class="group relative isolate grid items-center gap-x-8 gap-y-3 overflow-hidden border-b border-border px-1 py-7 sm:px-4 lg:grid-cols-[4rem_minmax(0,1.25fr)_minmax(0,1fr)_9rem] lg:py-9"
                >
                    <span
                        class="absolute inset-0 -z-10 origin-left scale-x-0 transition-transform duration-500 ease-out group-hover:scale-x-100"
                        :class="audience.tint"
                        aria-hidden="true"
                    />
                    <span class="font-mono text-xs text-muted-foreground">{{
                        audienceNumber(index)
                    }}</span>
                    <h3
                        class="text-[clamp(1.8rem,3vw,2.6rem)] leading-none font-semibold tracking-[-0.03em] transition-transform duration-500 group-hover:translate-x-2"
                    >
                        {{ audience.name }}
                    </h3>
                    <p class="max-w-md leading-relaxed text-muted-foreground">
                        {{ audience.description }}
                    </p>
                    <div
                        class="flex -space-x-2 group-hover:space-x-1 lg:justify-end"
                    >
                        <span
                            v-for="platform in audiencePlatforms(audience)"
                            :key="platform"
                            class="flex size-11 items-center justify-center rounded-full border-2 border-background bg-card shadow-sm transition-[margin] duration-500"
                        >
                            <PlatformBrandIcon
                                :platform="platform"
                                colored
                                class="size-5"
                            />
                        </span>
                    </div>
                </li>
            </ol>
        </div>
    </section>
</template>
