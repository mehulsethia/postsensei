<script setup lang="ts">
import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import type { NetworkPanelRow } from '@/lib/networks';
import type { PlatformValue } from '@/types/platform';

/** A mock of the composer's options for one network: a title and its settings, as rows. */
defineProps<{
    platform: PlatformValue;
    title: string;
    rows: NetworkPanelRow[];
}>();
</script>

<template>
    <div
        class="w-full max-w-md rounded-[1.25rem] border border-border bg-card p-5 shadow-lg"
        aria-hidden="true"
    >
        <p class="flex items-center gap-2 text-sm font-bold">
            <PlatformBrandIcon :platform="platform" colored class="size-5" />
            {{ title }}
        </p>
        <dl class="mt-4 divide-y divide-border rounded-xl border border-border">
            <div
                v-for="row in rows"
                :key="row.label"
                class="flex items-center justify-between gap-4 px-3.5 py-3 text-sm"
            >
                <dt class="shrink-0 text-muted-foreground">{{ row.label }}</dt>
                <dd class="truncate font-medium">{{ row.value }}</dd>
            </div>
        </dl>
    </div>
</template>
