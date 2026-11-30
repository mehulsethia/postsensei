<script setup lang="ts">
import { Head, InfiniteScroll, router, useForm } from '@inertiajs/vue3';
import {
    IconCheck,
    IconExternalLink,
    IconInbox,
    IconRefresh,
    IconRotate,
} from '@tabler/icons-vue';
import { computed } from 'vue';

import ChannelAvatar from '@/components/ChannelAvatar.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Button } from '@/components/ui/button';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import date from '@/date';
import AppLayout from '@/layouts/AppLayout.vue';
import { blank, filled } from '@/lib/helpers';
import { authorLabel, intentClass, sentimentDotClass } from '@/lib/inbox';
import { index, reply, sync, update } from '@/routes/app/inbox';
import type { InboxChannel, InboxMessage, InboxPageProps } from '@/types/inbox';

/**
 * The Inbox (PostSensei milestone 8): comments, replies and mentions
 * on your posts, answered in place. Claude drafts answers in your voice
 * through MCP (list-inbox-messages-tool). English only (DECISIONS.md 017).
 */
const props = defineProps<InboxPageProps>();

const STATUS_TABS: { value: string; label: string }[] = [
    { value: 'open', label: 'Open' },
    { value: 'resolved', label: 'Resolved' },
    { value: '', label: 'All' },
];

const form = useForm({ text: '', resolve: false });

const isEmpty = computed((): boolean => blank(props.messages.data));
const unavailableChannels = computed((): InboxChannel[] =>
    props.channels.filter((channel) => filled(channel.unavailable)),
);
const hasUnavailable = computed((): boolean =>
    filled(unavailableChannels.value),
);
const currentStatus = computed((): string => orEmpty(props.filters.status));
const isResolved = computed((): boolean => {
    if (props.selected === null) {
        return false;
    }

    return props.selected.status === 'resolved';
});

const resolveLabel = computed((): string => {
    if (isResolved.value) {
        return 'Reopen';
    }

    return 'Mark resolved';
});

/** A filter as the selects hold it: missing reads as empty. */
const orEmpty = (value: string | null): string => {
    if (value === null) {
        return '';
    }

    return value;
};

/** An empty select is left out of the URL. */
const orNull = (value: string): string | null => {
    if (blank(value)) {
        return null;
    }

    return value;
};

const intentValue = computed((): string => orEmpty(props.filters.intent));
const channelValue = computed((): string => orEmpty(props.filters.channel));
const awaitingLabel = computed((): string => {
    if (props.counts.awaiting === 1) {
        return '1 message is waiting for a reply.';
    }

    return `${props.counts.awaiting} messages are waiting for a reply.`;
});

const visit = (query: Record<string, string | null>): void => {
    router.get(
        index.url({
            query: {
                status: currentStatus.value,
                intent: props.filters.intent,
                channel: props.filters.channel,
                ...query,
            },
        }),
        {},
        { preserveState: true, preserveScroll: true, reset: ['messages'] },
    );
};

const tabClass = (value: string): string => {
    if (currentStatus.value === value) {
        return 'bg-primary-selected text-primary-text';
    }

    return 'hover:bg-accent';
};

const isSelected = (message: InboxMessage): boolean => {
    if (props.selected === null) {
        return false;
    }

    return props.selected.id === message.id;
};

const rowClass = (message: InboxMessage): string => {
    if (isSelected(message)) {
        return 'border-foreground bg-accent';
    }

    if (!message.read) {
        return 'bg-card font-medium';
    }

    return 'bg-card';
};

const pickStatus = (value: string): void => {
    visit({ status: value, message: null });
};

const pickIntent = (event: Event): void => {
    visit({ intent: orNull((event.target as HTMLSelectElement).value) });
};

const pickChannel = (event: Event): void => {
    visit({ channel: orNull((event.target as HTMLSelectElement).value) });
};

/** Opening a message reloads it and the counts only; the list keeps its pages. */
const open = (message: InboxMessage): void => {
    form.reset();
    router.get(
        index.url({
            query: {
                status: currentStatus.value,
                intent: props.filters.intent,
                channel: props.filters.channel,
                message: message.id,
            },
        }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            only: ['selected', 'counts'],
        },
    );
};

const time = (message: InboxMessage): string =>
    date.diffForHumans(message.received_at);

const author = (message: InboxMessage): string => authorLabel(message);

const channelName = (message: InboxMessage): string => {
    if (message.channel.name === null) {
        return '';
    }

    return message.channel.name;
};

const send = (resolve: boolean): void => {
    if (props.selected === null) {
        return;
    }

    form.resolve = resolve;
    form.post(reply.url(props.selected.id), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const sendAndResolve = (): void => send(true);
const sendOnly = (): void => send(false);

const nextStatus = (): string => {
    if (isResolved.value) {
        return 'open';
    }

    return 'resolved';
};

const toggleResolved = (): void => {
    if (props.selected === null) {
        return;
    }

    router.patch(
        update.url(props.selected.id),
        { status: nextStatus() },
        { preserveScroll: true },
    );
};

const checkNow = (): void => {
    router.post(sync.url(), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Inbox" />

    <AppLayout full-width>
        <template #header>
            <div class="flex w-full items-center justify-between gap-3">
                <h1 class="font-heading text-lg font-medium">Inbox</h1>
                <Button
                    variant="outline"
                    data-testid="inbox-check-now"
                    @click="checkNow"
                >
                    <IconRefresh class="size-4" />
                    Check now
                </Button>
            </div>
        </template>

        <div
            class="grid min-h-0 flex-1 overflow-hidden lg:grid-cols-[420px_minmax(0,1fr)]"
            data-testid="inbox-page"
        >
            <div class="flex min-h-0 flex-col border-r">
                <div class="space-y-3 border-b p-4">
                    <p
                        class="text-sm text-muted-foreground"
                        data-testid="inbox-awaiting"
                    >
                        {{ awaitingLabel }}
                    </p>
                    <div class="flex gap-1 rounded-full border p-1">
                        <button
                            v-for="tab in STATUS_TABS"
                            :key="tab.value"
                            type="button"
                            class="flex-1 rounded-full px-3 py-1 text-sm"
                            :class="tabClass(tab.value)"
                            :data-testid="`inbox-tab-${tab.label.toLowerCase()}`"
                            @click="pickStatus(tab.value)"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                    <div class="flex gap-2">
                        <NativeSelect
                            :model-value="intentValue"
                            data-testid="inbox-intent"
                            @change="pickIntent"
                        >
                            <NativeSelectOption value=""
                                >Everything</NativeSelectOption
                            >
                            <NativeSelectOption value="question"
                                >Questions</NativeSelectOption
                            >
                            <NativeSelectOption value="complaint"
                                >Complaints</NativeSelectOption
                            >
                            <NativeSelectOption value="praise"
                                >Praise</NativeSelectOption
                            >
                            <NativeSelectOption value="comment"
                                >Comments</NativeSelectOption
                            >
                        </NativeSelect>
                        <NativeSelect
                            :model-value="channelValue"
                            data-testid="inbox-channel"
                            @change="pickChannel"
                        >
                            <NativeSelectOption value=""
                                >All channels</NativeSelectOption
                            >
                            <NativeSelectOption
                                v-for="channel in channels"
                                :key="channel.id"
                                :value="channel.id"
                            >
                                {{ channel.display_label }}
                            </NativeSelectOption>
                        </NativeSelect>
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-auto p-3">
                    <EmptyState
                        v-if="isEmpty"
                        :icon="IconInbox"
                        title="Nothing here"
                        description="Comments and replies on your recent posts show up here. The Inbox checks every 15 minutes."
                        data-testid="inbox-empty"
                    />
                    <InfiniteScroll
                        v-else
                        data="messages"
                        items-element="#inbox-list"
                        preserve-url
                    >
                        <div id="inbox-list" class="space-y-2">
                            <button
                                v-for="message in messages.data"
                                :key="message.id"
                                type="button"
                                class="w-full space-y-1.5 rounded-xl border p-3 text-left transition-colors hover:bg-accent"
                                :class="rowClass(message)"
                                :data-testid="`inbox-message-${message.id}`"
                                @click="open(message)"
                            >
                                <div
                                    class="flex items-center gap-2 text-xs text-muted-foreground"
                                >
                                    <ChannelAvatar
                                        :platform="message.platform"
                                        :name="channelName(message)"
                                        :src="message.channel.avatar_url"
                                        :size="20"
                                    />
                                    <span class="min-w-0 flex-1 truncate">{{
                                        author(message)
                                    }}</span>
                                    <span>{{ time(message) }}</span>
                                </div>
                                <p class="line-clamp-2 text-sm">
                                    {{ message.text }}
                                </p>
                                <div class="flex items-center gap-2 text-xs">
                                    <span
                                        class="rounded px-1.5 py-0.5"
                                        :class="intentClass(message)"
                                        >{{ message.intent_label }}</span
                                    >
                                    <span
                                        class="size-2 rounded-full"
                                        :class="sentimentDotClass(message)"
                                    />
                                    <span
                                        v-if="message.replied_at"
                                        class="text-muted-foreground"
                                        >Replied</span
                                    >
                                </div>
                            </button>
                        </div>
                    </InfiniteScroll>

                    <div
                        v-if="hasUnavailable"
                        class="mt-4 space-y-1 rounded-xl border border-dashed p-3 text-xs text-muted-foreground"
                        data-testid="inbox-unavailable"
                    >
                        <p class="font-medium text-foreground">
                            Not in the Inbox
                        </p>
                        <p
                            v-for="channel in unavailableChannels"
                            :key="channel.id"
                        >
                            {{ channel.display_label }}:
                            {{ channel.unavailable }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="min-h-0 overflow-auto p-6">
                <div
                    v-if="selected"
                    class="mx-auto max-w-2xl space-y-5"
                    data-testid="inbox-detail"
                >
                    <div
                        v-if="selected.post_excerpt"
                        class="rounded-xl bg-muted px-4 py-3 text-sm text-muted-foreground"
                    >
                        <span class="font-medium text-foreground"
                            >In reply to your post:</span
                        >
                        {{ selected.post_excerpt }}
                    </div>
                    <div class="space-y-2 rounded-xl border p-5">
                        <div
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <span class="font-medium">{{
                                author(selected)
                            }}</span>
                            <span class="text-muted-foreground">{{
                                time(selected)
                            }}</span>
                        </div>
                        <p
                            class="text-base whitespace-pre-line"
                            data-testid="inbox-detail-text"
                        >
                            {{ selected.text }}
                        </p>
                        <div class="flex items-center gap-3 text-xs">
                            <span
                                class="rounded px-1.5 py-0.5"
                                :class="intentClass(selected)"
                                >{{ selected.intent_label }}</span
                            >
                            <a
                                v-if="selected.permalink"
                                :href="selected.permalink"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1 text-primary-text hover:underline"
                            >
                                <IconExternalLink class="size-3.5" />
                                View on the network
                            </a>
                        </div>
                    </div>

                    <div
                        v-if="selected.reply_text"
                        class="rounded-xl bg-primary-subtle px-4 py-3 text-sm"
                        data-testid="inbox-detail-reply"
                    >
                        <span class="font-medium">You replied:</span>
                        {{ selected.reply_text }}
                    </div>

                    <div v-if="canReply" class="space-y-3">
                        <Textarea
                            v-model="form.text"
                            rows="4"
                            placeholder="Write a reply. Or ask Claude: draft replies to my open Inbox messages in my voice."
                            data-testid="inbox-reply-text"
                        />
                        <p
                            v-if="form.errors.text"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.text }}
                        </p>
                        <div class="flex flex-wrap justify-end gap-2">
                            <Button
                                variant="outline"
                                data-testid="inbox-toggle-resolved"
                                @click="toggleResolved"
                            >
                                <IconRotate v-if="isResolved" class="size-4" />
                                <IconCheck v-else class="size-4" />
                                {{ resolveLabel }}
                            </Button>
                            <Button
                                variant="outline"
                                :loading="form.processing"
                                data-testid="inbox-send"
                                @click="sendOnly"
                            >
                                Send
                            </Button>
                            <Button
                                :loading="form.processing"
                                data-testid="inbox-send-resolve"
                                @click="sendAndResolve"
                            >
                                Send and resolve
                            </Button>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">
                        Replies go out in public at once, so only someone who
                        publishes directly in this workspace can send them.
                    </p>
                </div>
                <EmptyState
                    v-else
                    :icon="IconInbox"
                    title="Pick a message"
                    description="Choose a message on the left to read it and reply."
                />
            </div>
        </div>
    </AppLayout>
</template>
