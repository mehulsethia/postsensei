<script setup lang="ts">
import {
    IconCalendarEvent,
    IconCircleCheck,
    IconInbox,
    IconRepeat,
    IconSend,
} from '@tabler/icons-vue';
import { computed } from 'vue';

import PlatformBrandIcon from '@/components/PlatformBrandIcon.vue';
import {
    CALENDAR_CHIPS,
    CALENDAR_ROWS,
    DEMO_WEEKDAYS,
    type CalendarChip,
} from '@/lib/landing';
import { Platform } from '@/types/platform';

/**
 * Publish as a card: a week of posts across networks. The open accordion point lights up its
 * posts (the queue, what Repurpose sent out, or what has replies) and the inbox opens beside it.
 */
const props = defineProps<{
    active: number;
}>();

const ROW_COUNT = CALENDAR_ROWS.length;

const gridStyle = computed(
    (): Record<string, string> => ({
        gridTemplateRows: `repeat(${ROW_COUNT}, 2.1rem)`,
    }),
);

const showsInbox = computed((): boolean => props.active === 2);

const showsRepurpose = (chip: CalendarChip): boolean => {
    if (props.active !== 1) {
        return false;
    }

    return chip.item === 1;
};

const chipStyle = (chip: CalendarChip): Record<string, string> => ({
    gridColumn: `${chip.day + 1}`,
    gridRow: `${chip.row + 1}`,
});

const chipClass = (chip: CalendarChip): string => {
    if (chip.item === props.active) {
        return 'border-primary-strong bg-card shadow-md';
    }

    return 'border-border-strong bg-card opacity-60';
};
</script>

<template>
    <div class="relative w-full max-w-xl" aria-hidden="true">
        <div
            class="rounded-2xl border border-border bg-background p-4 shadow-[0_30px_60px_-30px_rgb(22_22_22/0.3)]"
        >
            <div class="flex items-center gap-2.5">
                <span
                    class="flex size-8 items-center justify-center rounded-lg border border-border bg-card"
                >
                    <IconCalendarEvent class="size-4" />
                </span>
                <p class="font-bold">Publish</p>
                <span
                    class="ml-auto rounded-lg border border-border bg-card px-2.5 py-1 text-xs"
                    >Week</span
                >
            </div>

            <div
                class="mt-4 overflow-hidden rounded-xl border border-border bg-card"
            >
                <div
                    class="grid grid-cols-7 border-b border-border text-center text-[0.66rem] font-medium text-muted-foreground"
                >
                    <span
                        v-for="weekday in DEMO_WEEKDAYS"
                        :key="weekday"
                        class="border-l border-border py-1.5 first:border-l-0"
                        >{{ weekday }}</span
                    >
                </div>
                <div class="grid grid-cols-7 gap-1 p-1.5" :style="gridStyle">
                    <span
                        v-for="chip in CALENDAR_CHIPS"
                        :key="`${chip.day}-${chip.row}`"
                        class="relative flex h-7 min-w-0 items-center gap-1 rounded-lg border px-1 text-[0.62rem] font-medium text-muted-foreground transition-all duration-500"
                        :class="chipClass(chip)"
                        :style="chipStyle(chip)"
                    >
                        <PlatformBrandIcon
                            :platform="chip.platform"
                            colored
                            class="size-3.5 shrink-0"
                        />
                        <span>{{ chip.time }}</span>
                        <span
                            v-if="showsRepurpose(chip)"
                            class="absolute -top-2 -right-1.5 flex size-4 items-center justify-center rounded-full bg-primary text-primary-strong"
                        >
                            <IconRepeat class="size-2.5" />
                        </span>
                    </span>
                </div>
            </div>

            <p
                class="mt-3 flex items-center gap-1.5 text-xs text-muted-foreground"
            >
                <IconCircleCheck class="size-3.5 text-primary-text" />
                10 posts this week, 3 sent out by Repurpose
            </p>
        </div>

        <Transition name="landing-fade">
            <div
                v-if="showsInbox"
                class="absolute -right-2 -bottom-8 w-64 rounded-2xl border border-border bg-card p-3.5 shadow-xl sm:-right-6"
            >
                <p class="flex items-center gap-1.5 text-xs font-bold">
                    <IconInbox class="size-4" />
                    Inbox
                    <span
                        class="ml-auto rounded-full bg-primary px-1.5 text-[0.62rem] text-primary-strong"
                        >4</span
                    >
                </p>
                <div class="mt-2.5 flex gap-2">
                    <PlatformBrandIcon
                        :platform="Platform.Threads"
                        colored
                        class="mt-0.5 size-4 shrink-0"
                    />
                    <p class="text-xs leading-snug">
                        <span class="font-semibold">@sam</span> This is exactly
                        what happened to us last year.
                    </p>
                </div>
                <div
                    class="mt-2.5 flex items-center gap-2 rounded-lg border border-border px-2 py-1.5 text-xs text-muted-foreground"
                >
                    Thanks Sam, what changed it for you?
                    <IconSend class="ml-auto size-3.5 text-primary-text" />
                </div>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.landing-fade-enter-active,
.landing-fade-leave-active {
    transition:
        opacity 300ms ease,
        transform 300ms ease;
}

.landing-fade-enter-from,
.landing-fade-leave-to {
    opacity: 0;
    transform: translateY(8px);
}
</style>
