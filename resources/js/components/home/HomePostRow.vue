<script setup lang="ts">
import { computed } from 'vue';

import ChannelAvatar from '@/components/ChannelAvatar.vue';
import PostStatusBadge from '@/components/publish/PostStatusBadge.vue';
import type { PostDisplayStatus } from '@/composables/usePostStatus';
import date from '@/date';
import type { HomePost } from '@/types/home';

const props = defineProps<{ post: HomePost }>();

const time = computed((): string => date.formatTime(props.post.scheduled_at));
const status = computed(
    (): PostDisplayStatus => props.post.status as PostDisplayStatus,
);

const accountName = computed((): string => {
    if (props.post.account_name === null) {
        return '';
    }

    return props.post.account_name;
});
</script>

<template>
    <div
        class="flex items-center gap-3 rounded-xl border bg-card px-3 py-2.5"
        :data-testid="`home-post-${post.id}`"
    >
        <span
            class="w-16 shrink-0 text-sm text-muted-foreground tabular-nums"
            >{{ time }}</span
        >
        <PostStatusBadge :status="status" compact />
        <span class="min-w-0 flex-1 truncate text-sm">{{ post.excerpt }}</span>
        <ChannelAvatar
            v-if="post.platform"
            :platform="post.platform"
            :name="accountName"
            :src="post.account_avatar"
            :size="28"
        />
    </div>
</template>
