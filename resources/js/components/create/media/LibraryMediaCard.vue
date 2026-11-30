<script setup lang="ts">
import {
    IconDots,
    IconFileTypePdf,
    IconStar,
    IconStarFilled,
} from '@tabler/icons-vue';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { filled } from '@/lib/helpers';
import type { LibraryMedia } from '@/types/media-library';

const props = defineProps<{ item: LibraryMedia }>();

const emit = defineEmits<{
    use: [];
    edit: [];
    favorite: [];
    remove: [];
}>();

const isImage = computed((): boolean => props.item.type === 'image');
const isVideo = computed((): boolean => props.item.type === 'video');
const hasAlt = computed((): boolean => filled(props.item.alt_text));

const altText = computed((): string => {
    if (props.item.alt_text === null) {
        return '';
    }

    return props.item.alt_text;
});

const usageLabel = computed((): string | null => {
    if (props.item.usage === null) {
        return null;
    }

    if (props.item.usage.status === 'published') {
        return 'Published';
    }

    if (props.item.usage.status === 'draft') {
        return 'In a draft';
    }

    return 'Scheduled';
});

const usageClass = computed((): string => {
    if (props.item.usage === null) {
        return '';
    }

    if (props.item.usage.status === 'published') {
        return 'bg-success-subtle text-success-text';
    }

    return 'bg-primary-subtle text-primary-text';
});

const favoriteLabel = computed((): string => {
    if (props.item.favorite) {
        return 'Remove from favourites';
    }

    return 'Add to favourites';
});

const use = (): void => emit('use');
const edit = (): void => emit('edit');
const favorite = (): void => emit('favorite');
const remove = (): void => emit('remove');
</script>

<template>
    <div
        class="group overflow-hidden rounded-xl border bg-card"
        :data-testid="`library-media-${item.id}`"
    >
        <button
            type="button"
            class="relative block aspect-square w-full overflow-hidden bg-muted"
            :aria-label="`Use ${item.name} in a post`"
            @click="use"
        >
            <img
                v-if="isImage"
                :src="item.url"
                :alt="altText"
                class="size-full object-cover"
                loading="lazy"
            />
            <video
                v-else-if="isVideo"
                :src="item.url"
                class="size-full object-cover"
                muted
                preload="metadata"
            />
            <span
                v-else
                class="flex size-full items-center justify-center text-muted-foreground"
            >
                <IconFileTypePdf class="size-12" />
            </span>
            <span
                v-if="hasAlt"
                class="absolute bottom-2 left-2 rounded bg-foreground/80 px-1.5 py-0.5 text-[10px] font-semibold text-background"
                >ALT</span
            >
            <span
                v-if="usageLabel"
                class="absolute right-2 bottom-2 rounded px-1.5 py-0.5 text-[11px] font-medium"
                :class="usageClass"
                :data-testid="`library-media-usage-${item.id}`"
                >{{ usageLabel }}</span
            >
        </button>
        <div class="flex items-center gap-1 px-2.5 py-2">
            <span class="min-w-0 flex-1 truncate text-sm" :title="item.name">{{
                item.name
            }}</span>
            <Button
                variant="ghost"
                size="icon-sm"
                :aria-label="favoriteLabel"
                :data-testid="`library-media-favorite-${item.id}`"
                @click="favorite"
            >
                <IconStarFilled v-if="item.favorite" class="size-4" />
                <IconStar v-else class="size-4" />
            </Button>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="More"
                        :data-testid="`library-media-menu-${item.id}`"
                    >
                        <IconDots class="size-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem
                        :data-testid="`library-media-use-${item.id}`"
                        @click="use"
                        >Use in a post</DropdownMenuItem
                    >
                    <DropdownMenuItem
                        :data-testid="`library-media-edit-${item.id}`"
                        @click="edit"
                        >Edit details</DropdownMenuItem
                    >
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        class="text-destructive"
                        :data-testid="`library-media-delete-${item.id}`"
                        @click="remove"
                        >Delete</DropdownMenuItem
                    >
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </div>
</template>
