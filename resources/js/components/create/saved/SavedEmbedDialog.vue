<script setup lang="ts">
import { IconExternalLink } from '@tabler/icons-vue';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { SavedItem } from '@/types/saved';

/**
 * "View original": the network's own embed of a saved post, so a reel plays and images show as
 * they are, without PostSensei copying them. The frame exists only while the dialog is open, so
 * the network loads nothing until someone asks for it.
 */
const props = defineProps<{
    item: SavedItem;
    embedUrl: string;
}>();

const open = defineModel<boolean>('open', { required: true });

const title = computed(
    (): string => `Original post on ${props.item.network_label}`,
);

const openOnNetworkLabel = computed(
    (): string => `Open on ${props.item.network_label}`,
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="sm:max-w-xl"
            :data-testid="`saved-embed-dialog-${item.id}`"
        >
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>
                    Loaded from {{ item.network_label }}. A private or deleted
                    post won't show.
                </DialogDescription>
            </DialogHeader>

            <iframe
                :src="embedUrl"
                :title="title"
                class="h-[70dvh] w-full rounded-lg border bg-white"
                sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation"
                allow="
                    autoplay;
                    encrypted-media;
                    fullscreen;
                    picture-in-picture;
                "
                allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin"
                data-testid="saved-embed-frame"
            />

            <DialogFooter>
                <Button as-child variant="outline">
                    <a
                        :href="item.url"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <IconExternalLink class="size-4" />
                        {{ openOnNetworkLabel }}
                    </a>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
