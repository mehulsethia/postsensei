<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { IconBookmarkPlus } from '@tabler/icons-vue';

import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store } from '@/routes/app/create/saved';

/** Saves a post from its link, read like Create > Remix reads one: no extension needed. */
const form = useForm({ url: '' });

const save = (): void => {
    form.post(store.url(), {
        preserveScroll: true,
        reset: ['items'],
        onSuccess: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <form
        class="flex flex-col gap-2 sm:flex-row sm:items-start"
        data-testid="saved-add-link"
        @submit.prevent="save"
    >
        <div class="flex-1 space-y-1">
            <Input
                v-model="form.url"
                type="text"
                placeholder="Paste a link to a post on X, Threads, Bluesky, YouTube…"
                aria-label="Link to a post"
                data-testid="saved-add-link-input"
            />
            <InputError :message="form.errors.url" />
        </div>
        <Button
            type="submit"
            :loading="form.processing"
            data-testid="saved-add-link-submit"
        >
            <IconBookmarkPlus class="size-4" />
            Save post
        </Button>
    </form>
</template>
