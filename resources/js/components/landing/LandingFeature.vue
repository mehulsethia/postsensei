<script setup lang="ts">
import { computed } from 'vue';

/**
 * One feature of the landing page: a tinted panel holding a live mock of the app, beside the
 * heading and its points. `reverse` puts the panel on the right.
 */
const props = withDefaults(
    defineProps<{
        tint: string;
        reverse?: boolean;
    }>(),
    { reverse: false },
);

const panelClass = computed((): string[] => {
    if (props.reverse) {
        return [props.tint, 'lg:order-2'];
    }

    return [props.tint];
});
</script>

<template>
    <div
        class="mx-auto grid max-w-6xl gap-10 px-5 py-12 lg:grid-cols-[1.08fr_1fr] lg:items-center lg:gap-16 lg:py-16"
    >
        <div
            class="relative flex min-h-[26rem] min-w-0 items-center justify-center overflow-hidden rounded-[2rem] p-5 sm:min-h-[30rem] sm:p-10"
            :class="panelClass"
        >
            <slot name="visual" />
        </div>
        <div class="min-w-0">
            <slot />
        </div>
    </div>
</template>
