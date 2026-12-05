<script setup lang="ts">
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import type { PlatformValue } from '@/types/platform';

/** A network's logo on a white tile, as the menu, the cards and the hero show it. */
defineProps<{
    platform: PlatformValue;
}>();
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center rounded-xl border border-border bg-card shadow-sm"
    >
        <PlatformBrandIcon :platform="platform" colored class="size-[55%]" />
    </span>
</template>
