<script setup lang="ts">
import { Head, Link, useHttp } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconArrowsShuffle,
    IconPlugConnectedX,
} from '@tabler/icons-vue';
import { computed, onMounted, ref } from 'vue';

import CreateHeader from '@/components/create/CreateHeader.vue';
import CreateTabs from '@/components/create/CreateTabs.vue';
import RemixDraftPanel from '@/components/create/remix/RemixDraftPanel.vue';
import RemixSourceInput from '@/components/create/remix/RemixSourceInput.vue';
import RemixSourcePreview from '@/components/create/remix/RemixSourcePreview.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { httpErrorMessage } from '@/lib/brandBrain';
import { filled } from '@/lib/helpers';
import { index as brandIndex } from '@/routes/app/create/brand';
import { remix as savedRemix } from '@/routes/app/create/saved';
import type { ReadSourceResponse, RemixPageProps } from '@/types/remix';

/**
 * Create > Remix: start from a post someone published, see it with its media, and turn it
 * into your own post in your brand's voice (DECISIONS.md 026).
 */
const props = defineProps<RemixPageProps>();

const read = ref<ReadSourceResponse | null>(null);
const selectedMedia = ref<string[]>([]);
/** Changes with every source read, so the draft panel starts fresh for a new post. */
const readKey = ref(0);

const hasBrands = computed((): boolean => filled(props.brands));

const useSource = (value: ReadSourceResponse): void => {
    read.value = value;
    selectedMedia.value = [];
    readKey.value++;
};

const savedHttp = useHttp({});
const savedError = ref<string | null>(null);

/** Opened from Create > Saved: start from that post, its media imported like a link's. */
const loadSavedItem = async (savedItemId: string): Promise<void> => {
    try {
        const response = (await savedHttp.post(
            savedRemix.url(savedItemId),
        )) as ReadSourceResponse;

        useSource(response);
    } catch (failure) {
        savedError.value = httpErrorMessage(
            failure,
            "Couldn't open that saved post. Try again.",
        );
    }
};

onMounted(() => {
    if (props.savedItemId === null) {
        return;
    }

    if (!hasBrands.value) {
        return;
    }

    void loadSavedItem(props.savedItemId);
});
</script>

<template>
    <Head title="Remix" />

    <AppLayout full-width>
        <template #header>
            <CreateHeader />
        </template>

        <div
            class="flex min-h-0 flex-1 flex-col overflow-hidden"
            data-testid="remix-page"
        >
            <CreateTabs active="remix" />

            <div class="min-h-0 flex-1 overflow-auto px-4 pt-6 pb-12 md:px-8">
                <EmptyState
                    v-if="unavailable"
                    :icon="IconPlugConnectedX"
                    title="The Brand Brain service isn't running"
                    description="Start it with ./dev start, then reload this page."
                    data-testid="remix-unavailable"
                />

                <EmptyState
                    v-else-if="!hasBrands"
                    :icon="IconArrowsShuffle"
                    title="Set up your Brand Brain first"
                    description="Remix writes in your voice, so it needs a brand to learn it from. Add your voice and a few facts, then come back."
                    data-testid="remix-no-brand"
                >
                    <template #action>
                        <Button as-child>
                            <Link :href="brandIndex.url()"
                                >Open Brand Brain</Link
                            >
                        </Button>
                    </template>
                </EmptyState>

                <div v-else class="mx-auto max-w-6xl space-y-6">
                    <p
                        v-if="savedError"
                        class="flex items-start gap-2 text-sm text-destructive-text"
                        data-testid="remix-saved-error"
                    >
                        <IconAlertTriangle class="mt-0.5 size-4 shrink-0" />
                        {{ savedError }}
                    </p>
                    <div class="grid gap-6 lg:grid-cols-2">
                        <RemixSourceInput
                            :networks="options.networks"
                            :disabled="!can.generate"
                            @read="useSource"
                        />
                        <RemixSourcePreview
                            v-if="read"
                            v-model:selected="selectedMedia"
                            :read="read"
                            :networks="options.networks"
                        />
                    </div>

                    <RemixDraftPanel
                        v-if="read"
                        :key="readKey"
                        :read="read"
                        :selected-media-ids="selectedMedia"
                        :brands="brands"
                        :options="options"
                        :can-generate="can.generate"
                    />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
