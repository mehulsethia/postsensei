<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { IconCalendarOff, IconPlus } from '@tabler/icons-vue';
import { computed } from 'vue';

import AppHeaderActions from '@/components/AppHeaderActions.vue';
import ChannelAvatar from '@/components/ChannelAvatar.vue';
import EmptyState from '@/components/EmptyState.vue';
import PostChannelFilter from '@/components/posts/PostChannelFilter.vue';
import ScheduleViewSwitch from '@/components/posts/ScheduleViewSwitch.vue';
import DayHeading from '@/components/publish/DayHeading.vue';
import NewPostButton from '@/components/publish/NewPostButton.vue';
import PostStatusBadge from '@/components/publish/PostStatusBadge.vue';
import PublishHeader from '@/components/publish/PublishHeader.vue';
import { Button } from '@/components/ui/button';
import { openPostComposer } from '@/composables/useGlobalPostComposer';
import type { PostDisplayStatus } from '@/composables/usePostStatus';
import date from '@/date';
import AppLayout from '@/layouts/AppLayout.vue';
import { blank } from '@/lib/helpers';
import { userTimezone } from '@/preferences';
import { edit, queue } from '@/routes/app/posts';
import type {
    SharedQueueChannel,
    SharedQueuePageProps,
    SharedQueuePostRow,
    SharedQueueRow,
    SharedQueueSlotRow,
} from '@/types/shared-queue';

/**
 * Publish > Queue (PostSensei milestone 8): every channel's upcoming
 * posts and free posting times on one timeline. Posts made together for
 * several channels share a row; a free time of several channels is one slot.
 */
const props = defineProps<SharedQueuePageProps>();

const DAYS_STEP = 14;

const isEmpty = computed((): boolean => blank(props.days));
const canShowMore = computed((): boolean => props.days_shown < props.max_days);

const selectedChannels = computed({
    get: (): string[] => props.selected_channels,
    set: (ids: string[]): void => {
        router.get(
            queue.url({ query: { channels: ids, days: props.days_shown } }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    },
});

const time = (row: SharedQueueRow): string => date.formatTime(row.at);

const rowKey = (row: SharedQueueRow): string => {
    if (row.kind === 'post') {
        return `post-${row.post_id}`;
    }

    return `slot-${row.at}`;
};

const isPost = (row: SharedQueueRow): row is SharedQueuePostRow =>
    row.kind === 'post';

const postStatus = (row: SharedQueuePostRow): PostDisplayStatus =>
    row.status as PostDisplayStatus;

const slotChannelsLabel = (row: SharedQueueSlotRow): string =>
    row.channels.map((channel) => channel.name).join(', ');

const channelsOf = (row: SharedQueueRow): SharedQueueChannel[] => row.channels;

const openPost = (row: SharedQueuePostRow): void => {
    router.visit(edit.url(row.post_id));
};

/** A free time opens the composer at that time, with the channels that are free then. */
const fillSlot = (row: SharedQueueSlotRow): void => {
    openPostComposer({
        date: date.utcToWallClock(row.at, userTimezone.value),
        socialAccountIds: row.channels.map((channel) => channel.id),
    });
};

const showMore = (): void => {
    router.get(
        queue.url({
            query: {
                channels: props.selected_channels,
                days: Math.min(props.max_days, props.days_shown + DAYS_STEP),
            },
        }),
        {},
        { preserveScroll: true, preserveState: true },
    );
};
</script>

<template>
    <Head title="Queue" />

    <AppLayout full-width>
        <template #header>
            <PublishHeader :channel="null" />
        </template>

        <div
            class="flex min-h-0 flex-1 flex-col overflow-hidden"
            data-testid="publish-queue"
        >
            <div
                class="mx-4 mt-2 flex h-12 shrink-0 items-center justify-end gap-2 border-b border-border-strong md:mx-8"
            >
                <PostChannelFilter
                    v-model="selectedChannels"
                    :channels="channels"
                    sheet-below-sm
                />
                <AppHeaderActions on-phones>
                    <div class="flex items-center gap-2">
                        <ScheduleViewSwitch active-view="queue" />
                        <NewPostButton />
                    </div>
                </AppHeaderActions>
            </div>

            <div class="min-h-0 flex-1 overflow-auto px-4 pt-4 pb-12 md:px-8">
                <EmptyState
                    v-if="isEmpty"
                    :icon="IconCalendarOff"
                    title="Nothing in the queue yet"
                    description="Set posting times on a channel to see free slots here, or schedule a post."
                    data-testid="publish-queue-empty"
                />

                <div v-else class="mx-auto max-w-4xl space-y-6">
                    <section
                        v-for="day in days"
                        :key="day.date"
                        class="space-y-2"
                        :data-testid="`queue-day-${day.date}`"
                    >
                        <DayHeading
                            :date-key="day.date"
                            :timezone="userTimezone"
                        />
                        <template v-for="row in day.rows" :key="rowKey(row)">
                            <button
                                v-if="isPost(row)"
                                type="button"
                                class="flex w-full items-center gap-3 rounded-xl border bg-card px-4 py-3 text-left transition-colors hover:bg-accent"
                                :data-testid="`queue-post-${row.post_id}`"
                                @click="openPost(row)"
                            >
                                <span
                                    class="w-16 shrink-0 text-sm text-muted-foreground tabular-nums"
                                    >{{ time(row) }}</span
                                >
                                <PostStatusBadge
                                    :status="postStatus(row)"
                                    compact
                                />
                                <span class="min-w-0 flex-1 truncate text-sm">{{
                                    row.excerpt
                                }}</span>
                                <span class="flex shrink-0 -space-x-1.5">
                                    <ChannelAvatar
                                        v-for="channel in channelsOf(row)"
                                        :key="channel.id"
                                        :platform="channel.platform"
                                        :name="channel.name"
                                        :src="channel.avatar_url"
                                        :size="28"
                                    />
                                </span>
                            </button>
                            <button
                                v-else
                                type="button"
                                class="flex w-full items-center gap-3 rounded-xl border border-dashed px-4 py-2.5 text-left text-sm text-muted-foreground transition-colors hover:border-solid hover:bg-accent hover:text-foreground"
                                :data-testid="`queue-slot-${row.at}`"
                                @click="fillSlot(row)"
                            >
                                <span class="w-16 shrink-0 tabular-nums">{{
                                    time(row)
                                }}</span>
                                <IconPlus class="size-4" />
                                <span class="min-w-0 flex-1 truncate"
                                    >Free slot ·
                                    {{ slotChannelsLabel(row) }}</span
                                >
                            </button>
                        </template>
                    </section>

                    <div v-if="canShowMore" class="flex justify-center">
                        <Button
                            variant="outline"
                            data-testid="publish-queue-more"
                            @click="showMore"
                        >
                            Show two more weeks
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
