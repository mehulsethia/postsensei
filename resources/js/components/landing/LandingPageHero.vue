<script setup lang="ts">
import { computed, useSlots } from 'vue';

/**
 * The first screen of a marketing page (pricing, networks, AI agents): left-aligned on a dot
 * field that fades out, closed by a hairline. The title and description come as props; the
 * `eyebrow` slot goes above the title, the default slot under the description (buttons, a
 * search, a toggle), `aside` to the right on wide screens, and `below` under it all, full width.
 */
defineProps<{
    title: string;
    description: string;
    titleTestId?: string;
}>();

const slots = useSlots();

const hasAside = computed((): boolean => slots.aside !== undefined);

const gridClass = computed((): string => {
    if (hasAside.value) {
        return 'lg:grid-cols-[1.08fr_1fr] lg:gap-12';
    }

    return 'lg:grid-cols-[minmax(0,52rem)]';
});
</script>

<template>
    <section
        class="relative overflow-hidden border-b border-border pt-28 sm:pt-32"
    >
        <div
            class="landing-page-dots pointer-events-none absolute inset-0"
            aria-hidden="true"
        />

        <div
            class="relative mx-auto grid max-w-7xl items-center gap-14 px-5 pb-16 sm:px-8 lg:pb-24"
            :class="gridClass"
        >
            <div class="min-w-0">
                <slot name="eyebrow" />
                <h1
                    class="mt-6 text-[clamp(2.4rem,4.8vw,4.2rem)] leading-[1.02] font-semibold tracking-[-0.035em] text-balance"
                    :data-testid="titleTestId"
                >
                    {{ title }}
                </h1>
                <p
                    class="mt-6 max-w-2xl text-lg leading-relaxed text-muted-foreground sm:text-xl"
                >
                    {{ description }}
                </p>
                <slot />
            </div>

            <div v-if="hasAside" class="min-w-0">
                <slot name="aside" />
            </div>
        </div>

        <slot name="below" />
    </section>
</template>

<style scoped>
.landing-page-dots {
    background-image: radial-gradient(
        var(--border-strong) 1px,
        transparent 1.2px
    );
    background-size: 22px 22px;
    mask-image: radial-gradient(
        ellipse 70% 60% at 70% 30%,
        black 20%,
        transparent 75%
    );
}
</style>
