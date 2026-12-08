<script setup lang="ts">
import { computed } from 'vue';

/**
 * The small label above a landing section's heading: a lime marker, an optional number and the
 * section's name in spaced capitals, like a chapter in a manual.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        number?: string;
        /** `dark` for a label on the ink band, where olive would not read. */
        tone?: 'light' | 'dark';
    }>(),
    { number: undefined, tone: 'light' },
);

const labelClass = computed((): string => {
    if (props.tone === 'dark') {
        return 'text-primary';
    }

    return 'text-primary-text';
});

const numberClass = computed((): string => {
    if (props.tone === 'dark') {
        return 'text-white/50';
    }

    return 'text-muted-foreground';
});
</script>

<template>
    <p
        class="inline-flex items-center gap-2.5 font-mono text-xs font-medium tracking-[0.14em] uppercase"
        :class="labelClass"
    >
        <span class="size-2 rounded-[2px] bg-primary" aria-hidden="true" />
        <span v-if="number" :class="numberClass">{{ number }}</span>
        {{ label }}
    </p>
</template>
