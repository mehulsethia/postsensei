<script setup lang="ts">
import { IconExternalLink, IconInfoCircle } from '@tabler/icons-vue';
import { computed } from 'vue';

import { Checkbox } from '@/components/ui/checkbox';
import { filled } from '@/lib/helpers';
import { isVideo } from '@/lib/mediaType';
import type { Option } from '@/types/brand-brain';
import type {
    ReadSourceResponse,
    SourceMediaItem,
    SourceNetwork,
} from '@/types/remix';

/**
 * The source post as it was read: who wrote it, its words and its media. Each image or video
 * can go into the draft; it belongs to its creator, which the note under it says.
 */
const props = defineProps<{
    read: ReadSourceResponse;
    networks: Option<SourceNetwork>[];
}>();

const selected = defineModel<string[]>('selected', { required: true });

const networkLabel = computed((): string => {
    const network = props.networks.find(
        (option) => option.value === props.read.source.network,
    );

    if (network === undefined) {
        return 'Post';
    }

    return network.label;
});

const author = computed((): string => {
    const { author_name, author_handle } = props.read.source;

    if (filled(author_name) && filled(author_handle)) {
        return `${author_name} · @${author_handle}`;
    }

    if (filled(author_handle)) {
        return `@${author_handle}`;
    }

    return author_name;
});

const hasMedia = computed((): boolean => filled(props.read.media));

const skippedMedia = computed(
    (): number => props.read.media_count - props.read.media.length,
);

const skippedNote = computed((): string => {
    if (skippedMedia.value === 1) {
        return "1 more file couldn't be brought in.";
    }

    return `${skippedMedia.value} more files couldn't be brought in.`;
});

const hasSkipped = computed((): boolean => skippedMedia.value > 0);

const isSelected = (item: SourceMediaItem): boolean =>
    selected.value.includes(item.id);

const toggle = (
    item: SourceMediaItem,
    checked: boolean | 'indeterminate',
): void => {
    if (checked === true) {
        selected.value = [...selected.value, item.id];

        return;
    }

    selected.value = selected.value.filter((id) => id !== item.id);
};

const showsVideo = (item: SourceMediaItem): boolean => isVideo(item);

const useLabel = (item: SourceMediaItem): string =>
    `Use this ${mediaLabel(item).toLowerCase()} in my post`;

const mediaLabel = (item: SourceMediaItem): string => {
    if (item.original_type === 'video' && !isVideo(item)) {
        return 'Video cover (the video itself streams only)';
    }

    if (isVideo(item)) {
        return 'Video';
    }

    return 'Image';
};
</script>

<template>
    <section
        class="space-y-4 rounded-lg border bg-card p-5"
        data-testid="remix-source-preview"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p
                    class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                >
                    {{ networkLabel }}
                </p>
                <p
                    v-if="author"
                    class="truncate font-medium"
                    data-testid="remix-source-author"
                >
                    {{ author }}
                </p>
            </div>
            <a
                v-if="read.source.url"
                :href="read.source.url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex shrink-0 items-center gap-1 text-sm text-primary-text hover:underline"
                data-testid="remix-source-link"
            >
                Original
                <IconExternalLink class="size-3.5" />
            </a>
        </div>

        <p
            class="max-h-72 overflow-auto text-sm whitespace-pre-line"
            data-testid="remix-source-text"
        >
            {{ read.source.text }}
        </p>

        <div v-if="hasMedia" class="space-y-2">
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                <label
                    v-for="item in read.media"
                    :key="item.id"
                    class="relative block cursor-pointer overflow-hidden rounded-md border"
                    :data-testid="`remix-media-${item.id}`"
                >
                    <video
                        v-if="showsVideo(item)"
                        :src="item.url"
                        class="aspect-square w-full bg-muted object-cover"
                        controls
                        preload="metadata"
                    />
                    <img
                        v-else
                        :src="item.url"
                        :alt="mediaLabel(item)"
                        class="aspect-square w-full bg-muted object-cover"
                    />
                    <span
                        class="absolute top-2 left-2 rounded bg-background/90 p-1"
                    >
                        <Checkbox
                            :model-value="isSelected(item)"
                            :aria-label="useLabel(item)"
                            :data-testid="`remix-media-use-${item.id}`"
                            @update:model-value="toggle(item, $event)"
                        />
                    </span>
                    <span class="block px-2 py-1 text-xs text-muted-foreground">
                        {{ mediaLabel(item) }}
                    </span>
                </label>
            </div>
            <p class="flex items-start gap-1.5 text-xs text-muted-foreground">
                <IconInfoCircle class="mt-0.5 size-3.5 shrink-0" />
                This media belongs to its creator. Tick it only if you have the
                right to post it, or credit them.
            </p>
        </div>
        <p
            v-if="hasSkipped"
            class="text-xs text-muted-foreground"
            data-testid="remix-media-skipped"
        >
            {{ skippedNote }}
        </p>
    </section>
</template>
