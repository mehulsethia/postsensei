<script setup lang="ts">
import {
    IconBrain,
    IconCircleCheckFilled,
    IconClock,
    IconLock,
} from '@tabler/icons-vue';
import type { Component } from 'vue';

import {
    BRAND_ENTRIES,
    type BrandEntry,
    type BrandEntryStatus,
} from '@/lib/landing';

/** Create > Brand Brain as a card: the entries the open accordion point is about light up. */
const props = defineProps<{
    active: number;
}>();

const TABS: string[] = ['Identity', 'Voice', 'Stories', 'Facts', 'Rules'];

interface StatusBadge {
    label: string;
    icon: Component;
    class: string;
}

const STATUS_BADGES: Record<Exclude<BrandEntryStatus, 'none'>, StatusBadge> = {
    confirmed: {
        label: 'Confirmed',
        icon: IconCircleCheckFilled,
        class: 'bg-success-subtle text-success-text',
    },
    unverified: {
        label: 'Unverified',
        icon: IconClock,
        class: 'bg-landing-sand text-foreground',
    },
    private: {
        label: 'Private',
        icon: IconLock,
        class: 'bg-primary-strong text-primary-strong-foreground',
    },
};

const hasBadge = (entry: BrandEntry): boolean => entry.status !== 'none';

const badge = (entry: BrandEntry): StatusBadge => {
    if (entry.status === 'none') {
        return STATUS_BADGES.confirmed;
    }

    return STATUS_BADGES[entry.status];
};

const entryClass = (entry: BrandEntry): string => {
    if (entry.item === props.active) {
        return 'border-primary-strong/70 bg-card shadow-md';
    }

    return 'border-border bg-card/70 opacity-45';
};

const tabClass = (index: number): string => {
    if (index === 1) {
        return 'bg-primary-strong text-primary-strong-foreground';
    }

    return 'bg-muted text-muted-foreground';
};
</script>

<template>
    <div
        class="w-full max-w-md rounded-2xl border border-border bg-background p-4 shadow-[0_30px_60px_-30px_rgb(22_22_22/0.3)] sm:p-5"
        aria-hidden="true"
    >
        <div class="flex items-center gap-2.5">
            <span
                class="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-strong"
            >
                <IconBrain class="size-4.5" />
            </span>
            <p class="font-bold">Brand Brain</p>
            <span
                class="ml-auto rounded-full bg-muted px-2.5 py-0.5 text-xs text-muted-foreground"
                >24 entries</span
            >
        </div>
        <div class="mt-4 flex flex-wrap gap-1.5">
            <span
                v-for="(tab, index) in TABS"
                :key="tab"
                class="rounded-full px-2.5 py-1 text-xs font-medium"
                :class="tabClass(index)"
                >{{ tab }}</span
            >
        </div>
        <ul class="mt-4 space-y-2">
            <li
                v-for="entry in BRAND_ENTRIES"
                :key="entry.text"
                class="flex items-start gap-3 rounded-xl border p-3 transition-all duration-500"
                :class="entryClass(entry)"
            >
                <span
                    class="mt-px w-12 shrink-0 text-[0.7rem] font-semibold text-muted-foreground"
                    >{{ entry.kind }}</span
                >
                <span class="flex-1 text-sm leading-snug">{{
                    entry.text
                }}</span>
                <span
                    v-if="hasBadge(entry)"
                    class="flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[0.68rem] font-medium"
                    :class="badge(entry).class"
                >
                    <component :is="badge(entry).icon" class="size-3" />
                    {{ badge(entry).label }}
                </span>
            </li>
        </ul>
    </div>
</template>
