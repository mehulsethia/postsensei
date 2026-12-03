<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    IconArrowsShuffle,
    IconBulb,
    IconCheck,
    IconExternalLink,
    IconPlayerPlay,
    IconPlayerPlayFilled,
    IconTrash,
} from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import SavedEmbedDialog from '@/components/create/saved/SavedEmbedDialog.vue';
import { Button } from '@/components/ui/button';
import date from '@/date';
import { filled } from '@/lib/helpers';
import { index as remixIndex } from '@/routes/app/create/remix';
import { idea as ideaRoute } from '@/routes/app/create/saved';
import type { SavedItem, SavedMedia } from '@/types/saved';

/**
 * One saved post, as it was captured: who wrote it, its text and its first image or video
 * frame. Captured text is untrusted and is only ever rendered as text.
 */
const props = defineProps<{
    item: SavedItem;
    canRemix: boolean;
}>();

const emit = defineEmits<{
    dismiss: [item: SavedItem];
}>();

const LONG_TEXT = 280;

const expanded = ref(false);
const keeping = ref(false);
const isEmbedOpen = ref(false);

const preview = computed((): SavedMedia | null => {
    const first = props.item.media.at(0);

    if (first === undefined) {
        return null;
    }

    return first;
});

const previewSource = computed((): string | undefined => {
    const media = preview.value;

    if (media === null) {
        return undefined;
    }

    if (media.type === 'video') {
        return media.poster_url ?? undefined;
    }

    return media.url ?? undefined;
});

const isVideo = computed((): boolean => {
    if (preview.value === null) {
        return false;
    }

    return preview.value.type === 'video';
});

const previewAlt = computed((): string => {
    if (preview.value === null) {
        return '';
    }

    return preview.value.alt;
});
const hasPreview = computed((): boolean => filled(previewSource.value));
/** The network's embed, which "View original" opens; empty when the network has none. */
const embedUrl = computed((): string => {
    if (props.item.embed_url === null) {
        return '';
    }

    return props.item.embed_url;
});
const hasEmbed = computed((): boolean => filled(embedUrl.value));
/** The preview plays the original in place when the network has an embed. */
const previewOpensEmbed = computed((): boolean => {
    if (!hasPreview.value) {
        return false;
    }

    return hasEmbed.value;
});
const isKept = computed((): boolean => filled(props.item.idea_id));
const hasHandle = computed((): boolean => filled(props.item.author_handle));
/** Long posts start clamped, with a toggle to read the rest. */
const isLong = computed((): boolean => {
    if (props.item.text.length > LONG_TEXT) {
        return true;
    }

    return false;
});

const authorLabel = computed((): string => {
    if (filled(props.item.author_name)) {
        return props.item.author_name;
    }

    if (hasHandle.value) {
        return `@${props.item.author_handle}`;
    }

    return props.item.network_label;
});

const textClass = computed((): string => {
    if (expanded.value) {
        return '';
    }

    return 'line-clamp-6';
});

const expandLabel = computed((): string => {
    if (expanded.value) {
        return 'Show less';
    }

    return 'Show more';
});

const remixHref = computed((): string =>
    remixIndex.url({ query: { saved: props.item.id } }),
);

const toggleExpanded = (): void => {
    expanded.value = !expanded.value;
};

const keepAsIdea = (): void => {
    keeping.value = true;
    router.post(
        ideaRoute.url(props.item.id),
        {},
        {
            preserveScroll: true,
            reset: ['items'],
            onFinish: () => {
                keeping.value = false;
            },
        },
    );
};

const openEmbed = (): void => {
    isEmbedOpen.value = true;
};

const dismiss = (): void => {
    emit('dismiss', props.item);
};
</script>

<template>
    <article
        class="flex flex-col overflow-hidden rounded-lg border bg-card"
        :data-testid="`saved-item-${item.id}`"
    >
        <button
            v-if="previewOpensEmbed"
            type="button"
            class="relative block aspect-video overflow-hidden bg-muted"
            aria-label="View the original post"
            :data-testid="`saved-item-preview-${item.id}`"
            @click="openEmbed"
        >
            <img
                :src="previewSource"
                :alt="previewAlt"
                class="size-full object-cover"
                loading="lazy"
                referrerpolicy="no-referrer"
            />
            <span
                v-if="isVideo"
                class="absolute inset-0 flex items-center justify-center"
            >
                <IconPlayerPlayFilled class="size-10 text-white drop-shadow" />
            </span>
        </button>
        <a
            v-else-if="hasPreview"
            :href="item.url"
            target="_blank"
            rel="noopener noreferrer"
            class="relative block aspect-video overflow-hidden bg-muted"
        >
            <img
                :src="previewSource"
                :alt="previewAlt"
                class="size-full object-cover"
                loading="lazy"
                referrerpolicy="no-referrer"
            />
            <span
                v-if="isVideo"
                class="absolute inset-0 flex items-center justify-center"
            >
                <IconPlayerPlayFilled class="size-10 text-white drop-shadow" />
            </span>
        </a>

        <div class="flex flex-1 flex-col gap-3 p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">
                        {{ authorLabel }}
                    </p>
                    <p class="truncate text-xs text-muted-foreground">
                        {{ item.network_label }}
                        <template v-if="hasHandle">
                            · @{{ item.author_handle }}
                        </template>
                        · saved {{ date.diffForHumans(item.saved_at) }}
                    </p>
                </div>
                <a
                    :href="item.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="shrink-0 text-muted-foreground hover:text-foreground"
                    aria-label="Open the original post"
                >
                    <IconExternalLink class="size-4" />
                </a>
            </div>

            <p
                class="text-sm whitespace-pre-line"
                :class="textClass"
                data-testid="saved-item-text"
            >
                {{ item.text }}
            </p>
            <button
                v-if="isLong"
                type="button"
                class="self-start text-xs font-medium text-primary-text"
                @click="toggleExpanded"
            >
                {{ expandLabel }}
            </button>

            <div class="mt-auto flex flex-wrap items-center gap-2 pt-1">
                <Button
                    v-if="canRemix"
                    as-child
                    size="sm"
                    :data-testid="`saved-item-remix-${item.id}`"
                >
                    <Link :href="remixHref">
                        <IconArrowsShuffle class="size-4" />
                        Remix
                    </Link>
                </Button>
                <Button
                    v-if="hasEmbed"
                    size="sm"
                    variant="outline"
                    :data-testid="`saved-item-original-${item.id}`"
                    @click="openEmbed"
                >
                    <IconPlayerPlay class="size-4" />
                    View original
                </Button>
                <span
                    v-if="isKept"
                    class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                    :data-testid="`saved-item-kept-${item.id}`"
                >
                    <IconCheck class="size-4" />
                    In Ideas
                </span>
                <Button
                    v-else
                    size="sm"
                    variant="outline"
                    :loading="keeping"
                    :data-testid="`saved-item-idea-${item.id}`"
                    @click="keepAsIdea"
                >
                    <IconBulb class="size-4" />
                    Keep as idea
                </Button>
                <Button
                    size="sm"
                    variant="ghost"
                    class="ml-auto"
                    :data-testid="`saved-item-dismiss-${item.id}`"
                    @click="dismiss"
                >
                    <IconTrash class="size-4" />
                    Dismiss
                </Button>
            </div>
        </div>

        <SavedEmbedDialog
            v-if="hasEmbed"
            v-model:open="isEmbedOpen"
            :item="item"
            :embed-url="embedUrl"
        />
    </article>
</template>
