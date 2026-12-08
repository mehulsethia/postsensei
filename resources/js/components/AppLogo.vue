<script setup lang="ts">
withDefaults(
    defineProps<{
        /** `full` is the mark and the "PostSensei" wordmark, `mark` the mark alone. */
        variant?: 'full' | 'mark';
    }>(),
    { variant: 'full' },
);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-[0.38em] font-logo leading-none font-bold tracking-[-0.035em] text-foreground"
        role="img"
        aria-label="PostSensei"
        data-testid="app-logo"
    >
        <!-- The "P" with a paper plane on lime, cropped from the source art in design/brand/postsensei-logo-v2.png. -->
        <img
            src="/images/logo-mark.png"
            alt=""
            aria-hidden="true"
            class="size-[1.15em] shrink-0 rounded-[22%]"
        />
        <span v-if="variant === 'full'" aria-hidden="true">PostSensei</span>
    </span>
</template>
