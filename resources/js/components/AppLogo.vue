<script setup lang="ts">
withDefaults(
    defineProps<{
        /** `full` is the mark and the "Personal Brand OS" wordmark, `mark` the round mark alone. */
        variant?: 'full' | 'mark';
    }>(),
    { variant: 'full' },
);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-[0.38em] font-logo leading-none font-bold tracking-[-0.035em] text-foreground"
        role="img"
        aria-label="Personal Brand OS"
        data-testid="app-logo"
    >
        <!-- A charcoal "P" (stem and bowl) on a lime disc, after the Founder OS design reference. -->
        <svg
            viewBox="0 0 410 410"
            class="size-[1.15em] shrink-0"
            aria-hidden="true"
        >
            <circle cx="205" cy="205" r="205" fill="#D4F53C" />
            <rect
                x="122"
                y="92"
                width="58"
                height="226"
                rx="29"
                fill="#161616"
            />
            <circle
                cx="218"
                cy="168"
                r="62"
                fill="none"
                stroke="#161616"
                stroke-width="56"
            />
        </svg>
        <span v-if="variant === 'full'" aria-hidden="true"
            >Personal Brand OS</span
        >
    </span>
</template>
