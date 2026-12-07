<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { IconDownload } from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { httpErrorMessage } from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import { importMethod } from '@/routes/app/create/carousels';
import type { CarouselThreadImportResult } from '@/types/carousel';

/**
 * Imports an X or Threads thread from a link to any of its posts
 * (CarouselImportController): one slide per post and a closing slide
 * crediting the author. English only (DECISIONS.md 017).
 */
const emit = defineEmits<{
    imported: [result: CarouselThreadImportResult];
}>();

const url = ref('');
const error = ref<string | null>(null);

const http = useHttp({ url: '' });

const hasUrl = computed((): boolean => filled(url.value));

/** A failed request's message, else the server's answer about the link. */
const importError = computed((): string | null => {
    if (filled(error.value)) {
        return error.value;
    }

    if (filled(http.errors.url)) {
        return http.errors.url;
    }

    return null;
});

const importThread = async (): Promise<void> => {
    error.value = null;
    http.url = url.value;

    try {
        const result = (await http.post(importMethod.url())) as
            | CarouselThreadImportResult
            | undefined;

        if (result === undefined) {
            return;
        }

        emit('imported', result);
    } catch (failure) {
        error.value = httpErrorMessage(
            failure,
            trans('carousels.thread.failed'),
        );
    }
};
</script>

<template>
    <section
        class="space-y-3 rounded-xl border p-4"
        data-testid="carousel-thread-import"
    >
        <div class="space-y-1">
            <Label for="carousel-thread-url">{{
                $t('carousels.thread.title')
            }}</Label>
            <p class="text-sm text-muted-foreground">
                {{ $t('carousels.thread.description') }}
            </p>
        </div>
        <form class="flex flex-wrap gap-2" @submit.prevent="importThread">
            <Input
                id="carousel-thread-url"
                v-model="url"
                type="text"
                inputmode="url"
                autocomplete="off"
                placeholder="https://x.com/handle/status/…"
                class="min-w-56 flex-1"
                data-testid="carousel-thread-url"
            />
            <Button
                type="submit"
                variant="outline"
                :disabled="!hasUrl"
                :loading="http.processing"
                data-testid="carousel-thread-import-submit"
            >
                <IconDownload class="size-4" />
                {{ $t('carousels.thread.import') }}
            </Button>
        </form>
        <p
            v-if="importError"
            class="text-sm text-destructive"
            data-testid="carousel-thread-import-error"
        >
            {{ importError }}
        </p>
    </section>
</template>
