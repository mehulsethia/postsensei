<script setup lang="ts">
import { Deferred, Head, Link } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconCalendarEvent,
    IconChevronRight,
    IconCircleCheck,
    IconClock,
} from '@tabler/icons-vue';
import { computed } from 'vue';

import HomePostRow from '@/components/home/HomePostRow.vue';
import HomeWinner from '@/components/home/HomeWinner.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { openPostComposer } from '@/composables/useGlobalPostComposer';
import date from '@/date';
import AppLayout from '@/layouts/AppLayout.vue';
import { blank, filled } from '@/lib/helpers';
import {
    attentionItems,
    runwayBarHeight,
    runwayHeadline,
    weekSummary,
} from '@/lib/home';
import { calendar } from '@/routes/app';
import { index as inboxIndex } from '@/routes/app/inbox';
import { index as postsIndex } from '@/routes/app/posts';
import { channels as channelsSettings } from '@/routes/app/workspace';
import type {
    HomeBestTimes,
    HomePageProps,
    HomeRunwayDay,
    HomeTopPost,
    HomeWeek,
} from '@/types/home';

/**
 * Home (PostSensei milestone 8): what needs you today, how full the
 * schedule is and how the brand is doing. English only (DECISIONS.md 017).
 */
const props = defineProps<HomePageProps>();

const RUNWAY_DAYS = 14;

const attention = computed(() =>
    attentionItems(props.attention, {
        approvals: postsIndex.url({ query: { tab: 'approvals' } }),
        failed: postsIndex.url({ query: { tab: 'sent' } }),
        channels: channelsSettings.url(),
        inbox: inboxIndex.url(),
    }),
);

const hasAttention = computed((): boolean => filled(attention.value));
const runwayText = computed((): string =>
    runwayHeadline(props.runway.filled, RUNWAY_DAYS),
);
const scheduledText = computed((): string => {
    if (props.runway.total === 1) {
        return '1 post scheduled';
    }

    return `${props.runway.total} posts scheduled`;
});
const nothingToday = computed((): boolean => blank(props.upcoming.today));
const nothingTomorrow = computed((): boolean => blank(props.upcoming.tomorrow));
const queueUrl = computed((): string =>
    postsIndex.url({ query: { tab: 'queue' } }),
);

const barStyle = (day: HomeRunwayDay): Record<string, string> => ({
    height: `${runwayBarHeight(day, props.runway.days)}%`,
});

const barClass = (day: HomeRunwayDay): string => {
    if (day.posts === 0) {
        return 'bg-border-strong';
    }

    return 'bg-primary';
};

const barTitle = (day: HomeRunwayDay): string => {
    return `${date.formatMonthDay(day.date)}: ${day.posts} scheduled`;
};

const hasWinners = computed((): boolean => {
    if (props.winners === undefined) {
        return false;
    }

    return filled(props.winners);
});

const weekText = (week: HomeWeek): string => weekSummary(week);

const bestPostText = (best: HomeTopPost | null): string => {
    if (best === null || best.excerpt === null) {
        return '';
    }

    return `Best post: "${best.excerpt}"`;
};

const bestTimeLabel = (slot: { weekday: number; hour: number }): string => {
    const hour = String(slot.hour).padStart(2, '0');

    return `${date.formatShortWeekday(slot.weekday)} ${date.formatHourOption(hour)}`;
};

const bestTimeSource = (times: HomeBestTimes): string => {
    if (times.source === 'history') {
        return 'From how your own posts did over the last 90 days.';
    }

    return 'Suggested for your networks until you have enough posts of your own.';
};

const writePost = (): void => {
    openPostComposer();
};
</script>

<template>
    <Head title="Home" />

    <AppLayout>
        <template #header>
            <h1 class="font-heading text-lg font-medium">Home</h1>
        </template>

        <div class="space-y-6 px-4 pt-2 pb-12 md:px-8" data-testid="home-page">
            <div
                v-if="hasAttention"
                class="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl bg-primary-subtle px-4 py-3 text-sm"
                data-testid="home-attention"
            >
                <IconAlertTriangle class="size-4 shrink-0" />
                <Link
                    v-for="item in attention"
                    :key="item.key"
                    :href="item.href"
                    class="inline-flex items-center gap-1 font-medium hover:underline"
                    :data-testid="`home-attention-${item.key}`"
                >
                    {{ item.label }}
                    <IconChevronRight class="size-4" />
                </Link>
            </div>
            <div
                v-else
                class="flex items-center gap-2 rounded-xl border px-4 py-3 text-sm text-muted-foreground"
                data-testid="home-all-clear"
            >
                <IconCircleCheck class="size-4 text-success" />
                Nothing needs you right now.
            </div>

            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                <div class="min-w-0 space-y-6">
                    <section
                        class="space-y-4 rounded-xl border p-5"
                        data-testid="home-runway"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="font-heading text-base font-medium">
                                    Content runway
                                </h2>
                                <p class="text-sm text-muted-foreground">
                                    {{ runwayText }}
                                </p>
                            </div>
                            <span
                                class="text-sm text-muted-foreground"
                                data-testid="home-runway-total"
                                >{{ scheduledText }}</span
                            >
                        </div>
                        <div class="flex h-20 items-end gap-1.5">
                            <div
                                v-for="day in runway.days"
                                :key="day.date"
                                class="flex-1 rounded-md"
                                :class="barClass(day)"
                                :style="barStyle(day)"
                                :title="barTitle(day)"
                            />
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button as-child data-testid="home-fill-queue">
                                <Link :href="queueUrl">Fill the queue</Link>
                            </Button>
                            <Button variant="outline" @click="writePost">
                                Write a post
                            </Button>
                        </div>
                    </section>

                    <section class="space-y-3 rounded-xl border p-5">
                        <h2 class="font-heading text-base font-medium">
                            This week
                        </h2>
                        <Deferred data="week">
                            <template #fallback>
                                <Skeleton class="h-12 w-full" />
                            </template>
                            <div v-if="week" class="space-y-1 text-sm">
                                <p data-testid="home-week">
                                    {{ weekText(week) }}
                                </p>
                                <p
                                    v-if="week.best"
                                    class="text-muted-foreground"
                                >
                                    {{ bestPostText(week.best) }}
                                </p>
                            </div>
                        </Deferred>
                    </section>

                    <section class="space-y-4 rounded-xl border p-5">
                        <div>
                            <h2 class="font-heading text-base font-medium">
                                Reuse a winner
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                Your strongest posts of the last 90 days. Post
                                one again, or ask Claude to repurpose it.
                            </p>
                        </div>
                        <Deferred data="winners">
                            <template #fallback>
                                <Skeleton class="h-24 w-full" />
                            </template>
                            <div
                                v-if="hasWinners"
                                class="space-y-5"
                                data-testid="home-winners"
                            >
                                <HomeWinner
                                    v-for="post in winners"
                                    :key="post.id"
                                    :post="post"
                                />
                            </div>
                            <p v-else class="text-sm text-muted-foreground">
                                Your best posts show here once the networks
                                share their numbers.
                            </p>
                        </Deferred>
                    </section>
                </div>

                <div class="min-w-0 space-y-6">
                    <section
                        class="space-y-4 rounded-xl border p-5"
                        data-testid="home-upcoming"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-heading text-base font-medium">
                                Today and tomorrow
                            </h2>
                            <Link
                                :href="calendar.url()"
                                class="inline-flex items-center gap-1 text-sm text-primary-text hover:underline"
                            >
                                <IconCalendarEvent class="size-4" />
                                Calendar
                            </Link>
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-sm font-medium">Today</h3>
                            <p
                                v-if="nothingToday"
                                class="text-sm text-muted-foreground"
                            >
                                Nothing scheduled.
                            </p>
                            <HomePostRow
                                v-for="post in upcoming.today"
                                :key="post.id"
                                :post="post"
                            />
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-sm font-medium">Tomorrow</h3>
                            <p
                                v-if="nothingTomorrow"
                                class="text-sm text-muted-foreground"
                            >
                                Nothing scheduled.
                            </p>
                            <HomePostRow
                                v-for="post in upcoming.tomorrow"
                                :key="post.id"
                                :post="post"
                            />
                        </div>
                    </section>

                    <section class="space-y-3 rounded-xl border p-5">
                        <h2 class="font-heading text-base font-medium">
                            Best time to post
                        </h2>
                        <Deferred data="bestTimes">
                            <template #fallback>
                                <Skeleton class="h-16 w-full" />
                            </template>
                            <div
                                v-if="bestTimes"
                                class="space-y-2"
                                data-testid="home-best-times"
                            >
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        v-for="slot in bestTimes.slots"
                                        :key="`${slot.weekday}-${slot.hour}`"
                                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm"
                                    >
                                        <IconClock class="size-4" />
                                        {{ bestTimeLabel(slot) }}
                                    </span>
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ bestTimeSource(bestTimes) }}
                                </p>
                            </div>
                        </Deferred>
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
