<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { IconCopy, IconExternalLink } from '@tabler/icons-vue';
import { computed } from 'vue';

import ChannelAvatar from '@/components/ChannelAvatar.vue';
import { Button } from '@/components/ui/button';
import date from '@/date';
import { duplicate } from '@/routes/app/posts';
import type { HomeTopPost } from '@/types/home';

const props = defineProps<{ post: HomeTopPost }>();

const name = computed((): string => {
    if (props.post.name === null) {
        return '';
    }

    return props.post.name;
});

const excerpt = computed((): string => {
    if (props.post.excerpt === null) {
        return 'A post without text';
    }

    return props.post.excerpt;
});

const meta = computed((): string => {
    const parts: string[] = [];

    if (props.post.reactions !== null) {
        parts.push(`${props.post.reactions} reactions`);
    }

    if (props.post.comments !== null) {
        parts.push(`${props.post.comments} comments`);
    }

    if (props.post.published_at !== null) {
        parts.push(date.formatDate(props.post.published_at));
    }

    return parts.join(' · ');
});

const postAgain = (): void => {
    if (props.post.post_id === null) {
        return;
    }

    router.post(duplicate.url(props.post.post_id));
};
</script>

<template>
    <div class="flex gap-3" :data-testid="`home-winner-${post.id}`">
        <ChannelAvatar
            :platform="post.platform"
            :name="name"
            :src="post.avatar_url"
            :size="32"
        />
        <div class="min-w-0 flex-1 space-y-1.5">
            <p class="line-clamp-2 text-sm">{{ excerpt }}</p>
            <p class="text-xs text-muted-foreground">{{ meta }}</p>
            <div class="flex flex-wrap gap-2">
                <Button
                    v-if="post.post_id"
                    variant="outline"
                    size="sm"
                    :data-testid="`home-winner-again-${post.id}`"
                    @click="postAgain"
                >
                    <IconCopy class="size-4" />
                    Post it again
                </Button>
                <Button
                    v-if="post.permalink"
                    variant="ghost"
                    size="sm"
                    as-child
                >
                    <a :href="post.permalink" target="_blank" rel="noopener">
                        <IconExternalLink class="size-4" />
                        View the original
                    </a>
                </Button>
            </div>
        </div>
    </div>
</template>
